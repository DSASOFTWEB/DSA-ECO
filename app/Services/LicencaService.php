<?php

namespace App\Services;

use App\Exceptions\NegocioException;
use App\Models\Empresa;
use App\Models\LicencaFatura;
use App\Models\PlataformaConfiguracao;
use App\Services\Integrations\MercadoPagoService;
use App\Support\PlanosSaas;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Licença do SaaS: a DSA cobra cada empresa que usa o sistema. Cada
 * pagamento (Pix Mercado Pago na conta da plataforma, ou baixa manual do
 * super admin) soma DIAS_POR_PAGAMENTO à data de vencimento da licença.
 *
 * Situações:
 *  - sem_controle: licença não configurada (licenca_vence_em nulo) — nunca bloqueia
 *  - em_dia:       vence daqui a mais de DIAS_AVISO dias
 *  - vencendo:     vence em até DIAS_AVISO dias — mostra aviso
 *  - tolerancia:   venceu, mas ainda dentro dos dias de tolerância — aviso forte
 *  - bloqueada:    venceu e passou da tolerância — login bloqueado até pagar
 */
class LicencaService
{
    public const DIAS_POR_PAGAMENTO = 30;

    public const DIAS_AVISO = 5;

    public const PREFIXO_REFERENCIA = 'licenca';

    public function situacao(Empresa $empresa): string
    {
        if (! $empresa->licenca_vence_em) {
            return 'sem_controle';
        }

        $hoje = now()->startOfDay();
        $vence = $empresa->licenca_vence_em->copy()->startOfDay();

        if ($vence->gte($hoje)) {
            return $hoje->diffInDays($vence) <= self::DIAS_AVISO ? 'vencendo' : 'em_dia';
        }

        $limite = $vence->copy()->addDays((int) $empresa->licenca_dias_tolerancia);

        return $hoje->lte($limite) ? 'tolerancia' : 'bloqueada';
    }

    public function estaBloqueada(Empresa $empresa): bool
    {
        return $this->situacao($empresa) === 'bloqueada';
    }

    /**
     * Padrões aplicados a toda empresa que se cadastra sozinha pelo site
     * (definidos pelo super admin na tela "Mercado Pago da DSA").
     *
     * @return array{valor: ?float, dias_teste: int, tolerancia: int}
     */
    public function padroesNovoCadastro(): array
    {
        $valor = PlataformaConfiguracao::obter('licenca.valor_padrao');

        return [
            'valor' => is_numeric($valor) && (float) $valor > 0 ? (float) $valor : null,
            'dias_teste' => (int) (PlataformaConfiguracao::obter('licenca.dias_teste', '14')),
            'tolerancia' => (int) (PlataformaConfiguracao::obter('licenca.tolerancia_padrao', '5')),
        ];
    }

    /**
     * Empresa recém-cadastrada: já nasce sob controle do super admin, com a
     * licença vencendo no fim do teste grátis e a mensalidade padrão.
     */
    public function iniciarTeste(Empresa $empresa, ?string $plano = null): Empresa
    {
        $padroes = $this->padroesNovoCadastro();
        $fimTeste = now()->startOfDay()->addDays($padroes['dias_teste']);

        $empresa->forceFill([
            // Plano escolhido no site define a mensalidade; sem plano, vale o padrão.
            'plano_saas' => PlanosSaas::existe($plano) ? $plano : $empresa->plano_saas,
            'trial_termina_em' => $fimTeste->toDateString(),
            'licenca_vence_em' => $fimTeste->toDateString(),
            // Plano "a consultar" (valor nulo) fica sem mensalidade até o super admin definir.
            'licenca_valor_mensal' => PlanosSaas::existe($plano) ? PlanosSaas::valor($plano) : $padroes['valor'],
            'licenca_dias_tolerancia' => $padroes['tolerancia'],
        ])->save();

        return $empresa;
    }

    /** Ainda no teste grátis: nunca pagou nenhuma fatura de licença. */
    public function emTeste(Empresa $empresa): bool
    {
        return $empresa->trial_termina_em !== null
            && ! LicencaFatura::withoutGlobalScopes()->where('empresa_id', $empresa->id)->where('status', 'pago')->exists();
    }

    /** Data a partir da qual o acesso será bloqueado (vencimento + tolerância). */
    public function bloqueiaEm(Empresa $empresa): ?Carbon
    {
        return $empresa->licenca_vence_em?->copy()->addDays((int) $empresa->licenca_dias_tolerancia + 1);
    }

    /**
     * Super admin define valor, vencimento e tolerância. Ajusta a fatura em
     * aberto (se houver) para o novo valor/vencimento.
     */
    public function configurar(Empresa $empresa, ?float $valor, ?string $venceEm, int $diasTolerancia): Empresa
    {
        return DB::transaction(function () use ($empresa, $valor, $venceEm, $diasTolerancia) {
            $empresa->forceFill([
                'licenca_valor_mensal' => $valor,
                'licenca_vence_em' => $venceEm,
                'licenca_dias_tolerancia' => $diasTolerancia,
            ])->save();

            $aberta = $this->faturaAbertaExistente($empresa);
            if ($aberta && $valor && $venceEm) {
                $dados = ['valor' => $valor, 'vencimento' => $venceEm];

                // Pix já gerado com outro valor não serve mais.
                if ((float) $aberta->valor !== (float) $valor) {
                    $dados += ['pix_copia_cola' => null, 'pix_qr_base64' => null, 'pix_expira_em' => null, 'gateway_payment_id' => null];
                }

                $aberta->update($dados);
            }

            return $empresa->fresh();
        });
    }

    /** Fatura pendente da empresa; cria uma (valor + vencimento atuais) se não houver. */
    public function faturaAberta(Empresa $empresa): LicencaFatura
    {
        if (! $empresa->licenca_vence_em || ! $empresa->licenca_valor_mensal || (float) $empresa->licenca_valor_mensal <= 0) {
            throw new NegocioException('A licença desta empresa ainda não tem valor e vencimento configurados.');
        }

        return $this->faturaAbertaExistente($empresa) ?? LicencaFatura::create([
            'empresa_id' => $empresa->id,
            'valor' => $empresa->licenca_valor_mensal,
            'vencimento' => $empresa->licenca_vence_em->toDateString(),
            'status' => 'pendente',
        ]);
    }

    /**
     * Gera (ou reaproveita, se ainda válido) o Pix Mercado Pago da fatura,
     * sempre na conta da PLATAFORMA (.env), nunca na conta da empresa.
     */
    public function gerarPix(LicencaFatura $fatura): LicencaFatura
    {
        if ($fatura->estaPaga()) {
            throw new NegocioException('Esta fatura já está paga.');
        }

        if ($fatura->pixValido()) {
            return $fatura;
        }

        $empresa = Empresa::findOrFail($fatura->empresa_id);
        $expiraEm = now()->addDay();

        $cobranca = MercadoPagoService::plataforma()->criarCobrancaPix(
            valor: (float) $fatura->valor,
            descricao: "Licença do sistema - {$empresa->nome} - venc. {$fatura->vencimento->format('d/m/Y')}",
            // Sufixo de tempo: a idempotency key do MP é a referência, e um Pix
            // expirado precisa de uma cobrança NOVA para a mesma fatura.
            referenciaExterna: self::PREFIXO_REFERENCIA.":{$fatura->id}:".now()->format('YmdHis'),
            emailPagador: $empresa->email ?: 'financeiro@dsa-eco.com.br',
            expiraEm: $expiraEm,
        );

        $dados = $cobranca['point_of_interaction']['transaction_data'] ?? [];

        $fatura->update([
            'gateway_payment_id' => isset($cobranca['id']) ? (string) $cobranca['id'] : null,
            'pix_copia_cola' => $dados['qr_code'] ?? null,
            'pix_qr_base64' => $dados['qr_code_base64'] ?? null,
            'pix_expira_em' => $expiraEm,
        ]);

        return $fatura->fresh();
    }

    /**
     * Consulta o Pix no Mercado Pago (botão "Já paguei") — cobre o caso de o
     * webhook atrasar ou não chegar. Retorna true se confirmou o pagamento.
     */
    public function verificarPix(LicencaFatura $fatura): bool
    {
        if ($fatura->estaPaga()) {
            return true;
        }

        if (! $fatura->gateway_payment_id) {
            return false;
        }

        $pagamento = MercadoPagoService::plataforma()->consultarPagamento($fatura->gateway_payment_id);

        if (($pagamento['status'] ?? null) !== 'approved') {
            return false;
        }

        $this->confirmarPagamento($fatura, 'pix_mercadopago', (string) $fatura->gateway_payment_id);

        return true;
    }

    /**
     * Dá baixa na fatura e soma DIAS_POR_PAGAMENTO à licença. Se a licença
     * ainda não venceu, soma a partir do vencimento atual (não perde dias);
     * se já venceu, soma a partir de hoje. Idempotente.
     */
    public function confirmarPagamento(LicencaFatura $fatura, string $formaPagamento, ?string $gatewayPaymentId = null, ?int $usuarioId = null, ?string $observacoes = null): LicencaFatura
    {
        return DB::transaction(function () use ($fatura, $formaPagamento, $gatewayPaymentId, $usuarioId, $observacoes) {
            $fatura = LicencaFatura::withoutGlobalScopes()->whereKey($fatura->id)->lockForUpdate()->firstOrFail();

            if ($fatura->estaPaga()) {
                return $fatura;
            }

            $empresa = Empresa::query()->whereKey($fatura->empresa_id)->lockForUpdate()->firstOrFail();

            $hoje = now()->startOfDay();
            $base = $empresa->licenca_vence_em && $empresa->licenca_vence_em->gte($hoje)
                ? $empresa->licenca_vence_em->copy()
                : $hoje->copy();
            $novoVencimento = $base->addDays(self::DIAS_POR_PAGAMENTO);

            $empresa->forceFill(['licenca_vence_em' => $novoVencimento->toDateString()])->save();

            $fatura->update([
                'status' => 'pago',
                'forma_pagamento' => $formaPagamento,
                'gateway_payment_id' => $gatewayPaymentId ?? $fatura->gateway_payment_id,
                'pago_em' => now(),
                'dias_creditados' => self::DIAS_POR_PAGAMENTO,
                'licenca_ate' => $novoVencimento->toDateString(),
                'registrado_por' => $usuarioId,
                'observacoes' => $observacoes,
                'pix_copia_cola' => null,
                'pix_qr_base64' => null,
            ]);

            return $fatura;
        });
    }

    /** Webhook: referência "licenca:{faturaId}:{timestamp}". */
    public function confirmarPorReferencia(string $id, string $paymentId, string $metodo): void
    {
        $fatura = LicencaFatura::withoutGlobalScopes()->find((int) $id);

        if ($fatura) {
            $this->confirmarPagamento($fatura, $metodo === 'pix' ? 'pix_mercadopago' : $metodo, $paymentId);
        }
    }

    protected function faturaAbertaExistente(Empresa $empresa): ?LicencaFatura
    {
        return LicencaFatura::withoutGlobalScopes()
            ->where('empresa_id', $empresa->id)
            ->where('status', 'pendente')
            ->latest('id')
            ->first();
    }
}
