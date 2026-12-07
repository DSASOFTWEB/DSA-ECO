<?php

namespace Tests\Feature;

use App\Exceptions\NegocioException;
use App\Models\Cliente;
use App\Models\Plano;
use App\Models\Unidade;
use App\Services\ContratoService;
use App\Services\MensalidadeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Cobre o núcleo financeiro: contratar um plano gera a caução de entrada,
 * a primeira mensalidade e a carteirinha automaticamente; marcar como paga atualiza
 * o status corretamente e cancelar o contrato cancela só as mensalidades
 * futuras — nunca as já vencidas ou já pagas.
 */
class ContratoMensalidadeTest extends TestCase
{
    use RefreshDatabase;

    public function test_contratar_gera_caucao_primeira_mensalidade_e_carteirinha(): void
    {
        Carbon::setTestNow('2026-03-15');

        $cliente = Cliente::factory()->create();
        $plano = Plano::factory()->create(['empresa_id' => $cliente->empresa_id, 'valor' => 150.00]);
        $unidade = Unidade::factory()->create(['empresa_id' => $cliente->empresa_id]);

        $contrato = app(ContratoService::class)->contratar([
            'unidade_id' => $unidade->id,
            'cliente_id' => $cliente->id,
            'plano_id' => $plano->id,
            'data_inicio' => '2026-03-15',
            'dia_vencimento' => 10,
            'valor_caucao' => 80,
            'agendamento_primeiro_vencimento' => '30_dias',
        ]);

        $this->assertSame('ativo', $contrato->status);
        $this->assertSame($cliente->empresa_id, $contrato->empresa_id);
        $this->assertEquals(150.00, (float) $contrato->valor_mensal);
        $this->assertNotNull($contrato->numero_contrato);

        $this->assertEquals(80.00, (float) $contrato->valor_caucao);
        $this->assertSame('2026-04-14', $contrato->primeiro_vencimento->toDateString());
        // Caução + 1ª mensalidade (abril) + parcelas de maio a dezembro.
        $this->assertCount(10, $contrato->mensalidades);

        $caucao = $contrato->mensalidades->firstWhere('tipo', 'caucao');
        $this->assertSame('pendente', $caucao->status);
        $this->assertEquals(80.00, (float) $caucao->valor_total);
        $this->assertSame('2026-03-15', $caucao->data_vencimento->toDateString());

        $mensalidade = $contrato->mensalidades->firstWhere('tipo', 'mensalidade');
        $this->assertSame('pendente', $mensalidade->status);
        $this->assertEquals(150.00, (float) $mensalidade->valor_total);
        $this->assertSame('2026-04-14', $mensalidade->data_vencimento->toDateString());

        $this->assertNotNull($cliente->fresh()->carteirinha, 'A carteirinha deveria ser emitida automaticamente ao contratar.');

        Carbon::setTestNow();
    }

    public function test_contratar_gera_as_parcelas_restantes_do_ano(): void
    {
        Carbon::setTestNow('2026-03-05');

        $contrato = $this->contratarPadrao('2026-03-05', 10, '30_dias');

        $parcelas = $contrato->mensalidades()->where('tipo', 'mensalidade')->orderBy('competencia')->get();

        // 1ª em 04/04 (30 dias) e depois todo dia 10, de maio a dezembro.
        $this->assertCount(9, $parcelas);
        $this->assertSame('2026-04-04', $parcelas->first()->data_vencimento->toDateString());
        $this->assertSame(
            ['2026-05-10', '2026-06-10', '2026-07-10', '2026-08-10', '2026-09-10', '2026-10-10', '2026-11-10', '2026-12-10'],
            $parcelas->slice(1)->map(fn ($m) => $m->data_vencimento->toDateString())->values()->all()
        );
        $this->assertTrue($parcelas->every(fn ($m) => $m->status === 'pendente'));

        Carbon::setTestNow();
    }

    public function test_contrato_assinado_em_dezembro_gera_as_12_parcelas_do_ano_seguinte(): void
    {
        Carbon::setTestNow('2026-12-05');

        $contrato = $this->contratarPadrao('2026-12-05', 5, '30_dias');

        $competencias = $contrato->mensalidades()->where('tipo', 'mensalidade')->orderBy('competencia')
            ->get()->map(fn ($m) => $m->competencia->format('Y-m'))->all();

        $this->assertCount(12, $competencias);
        $this->assertSame('2027-01', $competencias[0]);
        $this->assertSame('2027-12', $competencias[11]);

        Carbon::setTestNow();
    }

    public function test_virada_do_ano_gera_as_12_parcelas_do_novo_ano_sem_duplicar(): void
    {
        Carbon::setTestNow('2026-03-05');
        $contrato = $this->contratarPadrao('2026-03-05', 10, '30_dias');

        Carbon::setTestNow('2027-01-01 01:00');
        $this->artisan('mensalidades:gerar')->assertSuccessful();
        $this->artisan('mensalidades:gerar')->assertSuccessful();

        $doNovoAno = $contrato->mensalidades()->where('tipo', 'mensalidade')
            ->whereYear('competencia', 2027)->orderBy('competencia')->get();

        $this->assertCount(12, $doNovoAno);
        $this->assertSame('2027-01-10', $doNovoAno->first()->data_vencimento->toDateString());
        $this->assertSame('2027-02-10', $doNovoAno[1]->data_vencimento->toDateString());

        Carbon::setTestNow();
    }

    public function test_scheduler_nao_gera_parcelas_retroativas_nem_para_contrato_cancelado(): void
    {
        Carbon::setTestNow('2026-03-05');
        $contrato = $this->contratarPadrao('2026-03-05', 10, '30_dias');
        $cancelado = $this->contratarPadrao('2026-03-05', 10, '30_dias');
        app(ContratoService::class)->cancelar($cancelado, 'Teste');

        // Simula uma parcela que sumiu (ex.: em agosto) e o job rodando em outubro.
        $contrato->mensalidades()->where('tipo', 'mensalidade')->whereMonth('competencia', 8)->delete();
        $contrato->mensalidades()->where('tipo', 'mensalidade')->whereMonth('competencia', 11)->delete();

        Carbon::setTestNow('2026-10-02');
        $this->artisan('mensalidades:gerar')->assertSuccessful();

        $meses = $contrato->mensalidades()->where('tipo', 'mensalidade')->get()
            ->map(fn ($m) => (int) $m->competencia->format('n'))->sort()->values()->all();
        $this->assertNotContains(8, $meses, 'Não deve recriar parcela de mês já passado.');
        $this->assertContains(11, $meses, 'Deve recompor parcela futura que estava faltando.');

        $this->assertSame(0, $cancelado->mensalidades()->where('tipo', 'mensalidade')
            ->whereIn('status', ['pendente', 'atrasado'])->count(), 'Contrato cancelado não ganha parcelas novas.');

        Carbon::setTestNow();
    }

    private function contratarPadrao(string $inicio, int $dia, string $agendamento)
    {
        $cliente = Cliente::factory()->create();
        $plano = Plano::factory()->create(['empresa_id' => $cliente->empresa_id, 'valor' => 100.00]);
        $unidade = Unidade::factory()->create(['empresa_id' => $cliente->empresa_id]);

        return app(ContratoService::class)->contratar([
            'unidade_id' => $unidade->id,
            'cliente_id' => $cliente->id,
            'plano_id' => $plano->id,
            'data_inicio' => $inicio,
            'dia_vencimento' => $dia,
            'valor_caucao' => 0,
            'agendamento_primeiro_vencimento' => $agendamento,
        ]);
    }

    public function test_contratar_permite_escolher_a_data_da_primeira_mensalidade(): void
    {
        Carbon::setTestNow('2026-03-05');

        $cliente = Cliente::factory()->create();
        $plano = Plano::factory()->create(['empresa_id' => $cliente->empresa_id, 'valor' => 100.00]);
        $unidade = Unidade::factory()->create(['empresa_id' => $cliente->empresa_id]);

        $contrato = app(ContratoService::class)->contratar([
            'unidade_id' => $unidade->id,
            'cliente_id' => $cliente->id,
            'plano_id' => $plano->id,
            'data_inicio' => '2026-03-05',
            'dia_vencimento' => 10,
            'valor_caucao' => 50,
            'agendamento_primeiro_vencimento' => 'data_escolhida',
            'primeiro_vencimento' => '2026-05-10',
        ]);

        $mensalidade = $contrato->mensalidades->firstWhere('tipo', 'mensalidade');
        $this->assertSame('2026-05-10', $mensalidade->data_vencimento->toDateString());

        Carbon::setTestNow();
    }

    public function test_atualizar_plano_e_vencimento_recalcula_mensalidade_aberta(): void
    {
        Carbon::setTestNow('2026-03-05');

        $cliente = Cliente::factory()->create();
        $planoA = Plano::factory()->create(['empresa_id' => $cliente->empresa_id, 'valor' => 100.00, 'nome' => 'Basico']);
        $planoB = Plano::factory()->create(['empresa_id' => $cliente->empresa_id, 'valor' => 200.00, 'nome' => 'Premium']);
        $unidade = Unidade::factory()->create(['empresa_id' => $cliente->empresa_id]);

        $contrato = app(ContratoService::class)->contratar([
            'unidade_id' => $unidade->id,
            'cliente_id' => $cliente->id,
            'plano_id' => $planoA->id,
            'data_inicio' => '2026-03-05',
            'dia_vencimento' => 10,
            'valor_caucao' => 100,
            'agendamento_primeiro_vencimento' => 'data_escolhida',
            'primeiro_vencimento' => '2026-04-10',
        ]);

        $atualizado = app(ContratoService::class)->atualizar($contrato, [
            'plano_id' => $planoB->id,
            'dia_vencimento' => 20,
            'valor_caucao' => 120,
            'primeiro_vencimento' => '2026-04-20',
            'desconto_percentual' => 0,
        ]);

        $this->assertSame($planoB->id, $atualizado->plano_id);
        $this->assertEquals(200.00, (float) $atualizado->valor_mensal);
        $this->assertSame(20, (int) $atualizado->dia_vencimento);

        $this->assertEquals(120.00, (float) $atualizado->valor_caucao);
        $mensalidade = $atualizado->mensalidades->firstWhere('tipo', 'mensalidade');
        $this->assertEquals(200.00, (float) $mensalidade->valor_total);
        $this->assertSame('2026-04-20', $mensalidade->data_vencimento->toDateString());
        $this->assertSame('pendente', $mensalidade->status);

        $caucao = $atualizado->mensalidades->firstWhere('tipo', 'caucao');
        $this->assertEquals(120.00, (float) $caucao->valor_total);

        Carbon::setTestNow();
    }

    public function test_contratar_respeita_o_limite_de_dependentes_do_plano(): void
    {
        $cliente = Cliente::factory()->create();
        $plano = Plano::factory()->create(['empresa_id' => $cliente->empresa_id, 'max_dependentes' => 1]);
        $unidade = Unidade::factory()->create(['empresa_id' => $cliente->empresa_id]);

        $dependente1 = $cliente->dependentes()->create(['nome' => 'Dep 1', 'data_nascimento' => '2015-01-01']);
        $dependente2 = $cliente->dependentes()->create(['nome' => 'Dep 2', 'data_nascimento' => '2016-01-01']);

        $this->expectException(NegocioException::class);

        app(ContratoService::class)->contratar([
            'unidade_id' => $unidade->id,
            'cliente_id' => $cliente->id,
            'plano_id' => $plano->id,
            'data_inicio' => now()->toDateString(),
            'dia_vencimento' => 10,
            'dependentes' => [$dependente1->id, $dependente2->id],
        ]);
    }

    public function test_marcar_mensalidade_como_paga_registra_o_pagamento(): void
    {
        $cliente = Cliente::factory()->create();
        $plano = Plano::factory()->create(['empresa_id' => $cliente->empresa_id]);
        $unidade = Unidade::factory()->create(['empresa_id' => $cliente->empresa_id]);

        $contrato = app(ContratoService::class)->contratar([
            'unidade_id' => $unidade->id,
            'cliente_id' => $cliente->id,
            'plano_id' => $plano->id,
            'data_inicio' => now()->toDateString(),
            'dia_vencimento' => 10,
        ]);

        $mensalidade = $contrato->mensalidades->firstWhere('tipo', 'mensalidade');

        $mensalidadePaga = app(MensalidadeService::class)->marcarComoPaga(
            $mensalidade,
            gateway: 'mercadopago',
            gatewayPaymentId: 'mp-123456',
            metodoPagamento: 'pix',
        );

        $this->assertSame('pago', $mensalidadePaga->status);
        $this->assertNotNull($mensalidadePaga->data_pagamento);
        $this->assertDatabaseHas('pagamentos', [
            'mensalidade_id' => $mensalidade->id,
            'gateway' => 'mercadopago',
            'gateway_payment_id' => 'mp-123456',
            'status' => 'aprovado',
        ]);

        // Idempotência: chamar de novo não deve duplicar o pagamento.
        app(MensalidadeService::class)->marcarComoPaga($mensalidadePaga, gateway: 'mercadopago');
        $this->assertDatabaseCount('pagamentos', 1);
    }

    public function test_prorrogar_altera_somente_a_proxima_mensalidade_aberta(): void
    {
        Carbon::setTestNow('2026-03-15');

        $cliente = Cliente::factory()->create();
        $plano = Plano::factory()->create(['empresa_id' => $cliente->empresa_id]);
        $unidade = Unidade::factory()->create(['empresa_id' => $cliente->empresa_id]);

        $contrato = app(ContratoService::class)->contratar([
            'unidade_id' => $unidade->id,
            'cliente_id' => $cliente->id,
            'plano_id' => $plano->id,
            'data_inicio' => '2026-03-15',
            'dia_vencimento' => 10,
            'valor_caucao' => 75,
            'agendamento_primeiro_vencimento' => '30_dias',
        ]);

        app(ContratoService::class)->prorrogar($contrato, '2026-05-14');

        $caucao = $contrato->mensalidades()->where('tipo', 'caucao')->first();
        $mensalidade = $contrato->mensalidades()->where('tipo', 'mensalidade')->first();

        $this->assertSame('2026-03-15', $caucao->data_vencimento->toDateString());
        $this->assertSame('2026-05-14', $mensalidade->data_vencimento->toDateString());
        $this->assertSame('2026-05-14', $contrato->fresh()->primeiro_vencimento->toDateString());

        Carbon::setTestNow();
    }

    public function test_alterar_vencimento_da_mensalidade_em_aberto(): void
    {
        Carbon::setTestNow('2026-03-15');

        $cliente = Cliente::factory()->create();
        $plano = Plano::factory()->create(['empresa_id' => $cliente->empresa_id]);
        $unidade = Unidade::factory()->create(['empresa_id' => $cliente->empresa_id]);

        $contrato = app(ContratoService::class)->contratar([
            'unidade_id' => $unidade->id,
            'cliente_id' => $cliente->id,
            'plano_id' => $plano->id,
            'data_inicio' => '2026-03-15',
            'dia_vencimento' => 10,
            'valor_caucao' => 0,
            'agendamento_primeiro_vencimento' => 'data_escolhida',
            'primeiro_vencimento' => '2026-04-10',
        ]);

        $mensalidade = $contrato->mensalidades()->where('tipo', 'mensalidade')->firstOrFail();

        app(MensalidadeService::class)->alterarVencimento($mensalidade, Carbon::parse('2026-04-25'));

        $mensalidade->refresh();
        $this->assertSame('2026-04-25', $mensalidade->data_vencimento->toDateString());
        $this->assertSame('pendente', $mensalidade->status);
        $this->assertSame('2026-04-25', $contrato->fresh()->primeiro_vencimento->toDateString());

        Carbon::setTestNow();
    }

    public function test_alterar_vencimento_em_lote(): void
    {
        Carbon::setTestNow('2026-03-15');

        $cliente = Cliente::factory()->create();
        $plano = Plano::factory()->create(['empresa_id' => $cliente->empresa_id]);
        $unidade = Unidade::factory()->create(['empresa_id' => $cliente->empresa_id]);

        $contrato = app(ContratoService::class)->contratar([
            'unidade_id' => $unidade->id,
            'cliente_id' => $cliente->id,
            'plano_id' => $plano->id,
            'data_inicio' => '2026-03-15',
            'dia_vencimento' => 10,
            'valor_caucao' => 50,
            'agendamento_primeiro_vencimento' => 'data_escolhida',
            'primeiro_vencimento' => '2026-04-10',
        ]);

        $ids = $contrato->mensalidades()->whereIn('status', ['pendente', 'atrasado'])->pluck('id')->all();
        $resultado = app(MensalidadeService::class)->alterarVencimentoEmLote($ids, Carbon::parse('2026-05-01'));

        $this->assertSame(count($ids), $resultado['alteradas']);
        $this->assertTrue(
            $contrato->mensalidades()->whereIn('id', $ids)->get()->every(
                fn ($m) => $m->data_vencimento->toDateString() === '2026-05-01'
            )
        );

        Carbon::setTestNow();
    }

    public function test_cancelar_contrato_cancela_apenas_mensalidades_futuras_pendentes(): void
    {
        $cliente = Cliente::factory()->create();
        $plano = Plano::factory()->create(['empresa_id' => $cliente->empresa_id]);
        $unidade = Unidade::factory()->create(['empresa_id' => $cliente->empresa_id]);

        $contrato = app(ContratoService::class)->contratar([
            'unidade_id' => $unidade->id,
            'cliente_id' => $cliente->id,
            'plano_id' => $plano->id,
            'data_inicio' => now()->subMonths(2)->toDateString(),
            'dia_vencimento' => 10,
        ]);

        // A primeira mensalidade já vencida permanece intocada pelo cancelamento.
        $mensalidadeAtrasada = $contrato->mensalidades()
            ->where('tipo', 'mensalidade')
            ->firstOrFail();
        $mensalidadeAtrasada->update([
            'data_vencimento' => now()->subMonth(),
            'status' => 'atrasado',
        ]);

        // Mensalidade futura pendente deve ser cancelada junto com o contrato.
        $mensalidadeFutura = $contrato->mensalidades()->create([
            'empresa_id' => $contrato->empresa_id,
            'competencia' => now()->addMonth()->startOfMonth(),
            'valor_original' => 150,
            'valor_total' => 150,
            'data_vencimento' => now()->addMonth(),
            'status' => 'pendente',
        ]);

        app(ContratoService::class)->cancelar($contrato, 'Solicitação do cliente');

        $this->assertSame('cancelado', $contrato->fresh()->status);
        $this->assertSame('atrasado', $mensalidadeAtrasada->fresh()->status);
        $this->assertSame('cancelado', $mensalidadeFutura->fresh()->status);
    }
}
