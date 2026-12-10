<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\IntegrationException;
use App\Exceptions\NegocioException;
use App\Http\Controllers\Controller;
use App\Models\LicencaFatura;
use App\Services\LicencaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Minha licença": a empresa vê a situação da licença do sistema e paga a
 * fatura via Pix (Mercado Pago da plataforma). É a única tela liberada
 * quando a licença está bloqueada (ver IdentificaEmpresaAtual).
 */
class LicencaController extends Controller
{
    public function __construct(protected LicencaService $licencas) {}

    public function minha(Request $request): View
    {
        $empresa = $request->user()->empresa;
        abort_unless($empresa, 404);

        $situacao = $this->licencas->situacao($empresa);
        $fatura = null;

        if ($situacao !== 'sem_controle' && (float) $empresa->licenca_valor_mensal > 0) {
            $fatura = $this->licencas->faturaAberta($empresa);
        }

        $historico = LicencaFatura::withoutGlobalScopes()
            ->where('empresa_id', $empresa->id)
            ->where('status', 'pago')
            ->latest('pago_em')
            ->limit(12)
            ->get();

        return view('licenca.minha', [
            'empresa' => $empresa,
            'situacao' => $situacao,
            'fatura' => $fatura,
            'historico' => $historico,
            'bloqueiaEm' => $this->licencas->bloqueiaEm($empresa),
        ]);
    }

    public function gerarPix(Request $request): RedirectResponse
    {
        $empresa = $request->user()->empresa;
        abort_unless($empresa, 404);

        try {
            $this->licencas->gerarPix($this->licencas->faturaAberta($empresa));
        } catch (NegocioException|IntegrationException $e) {
            return back()->with('erro', 'Não foi possível gerar o Pix agora: '.$e->getMessage());
        }

        return back()->with('sucesso', 'Pix gerado. Pague pelo QR Code ou copia e cola abaixo.');
    }

    public function verificar(Request $request): RedirectResponse
    {
        $empresa = $request->user()->empresa;
        abort_unless($empresa, 404);

        $fatura = LicencaFatura::withoutGlobalScopes()
            ->where('empresa_id', $empresa->id)
            ->where('status', 'pendente')
            ->latest('id')
            ->first();

        if (! $fatura) {
            return back()->with('info', 'Nenhuma fatura em aberto.');
        }

        try {
            $pago = $this->licencas->verificarPix($fatura);
        } catch (IntegrationException $e) {
            return back()->with('erro', 'Não foi possível consultar o pagamento agora: '.$e->getMessage());
        }

        return $pago
            ? redirect()->route('licenca.minha')->with('sucesso', 'Pagamento confirmado! Licença renovada por mais '.LicencaService::DIAS_POR_PAGAMENTO.' dias.')
            : back()->with('aviso', 'O pagamento ainda não foi identificado. Se acabou de pagar, aguarde alguns instantes e tente de novo.');
    }
}
