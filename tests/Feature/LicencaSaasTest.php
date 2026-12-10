<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\LicencaFatura;
use App\Models\User;
use App\Services\LicencaService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Licença do SaaS: super admin define valor/vencimento, pagamento soma 30
 * dias, e a empresa é bloqueada depois do vencimento + tolerância.
 */
class LicencaSaasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Carbon::setTestNow('2026-12-10 10:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function empresaComLicenca(?string $venceEm, float $valor = 199.90, int $tolerancia = 5): Empresa
    {
        $empresa = Empresa::factory()->create();
        $empresa->forceFill([
            'licenca_valor_mensal' => $valor,
            'licenca_vence_em' => $venceEm,
            'licenca_dias_tolerancia' => $tolerancia,
        ])->save();

        return $empresa->fresh();
    }

    private function superAdmin(): User
    {
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $user = User::factory()->create(['empresa_id' => null]);
        $user->assignRole('super_admin');

        return $user;
    }

    public function test_situacao_da_licenca_ao_longo_do_tempo(): void
    {
        $servico = app(LicencaService::class);

        $this->assertSame('sem_controle', $servico->situacao($this->empresaComLicenca(null)));
        $this->assertSame('em_dia', $servico->situacao($this->empresaComLicenca('2026-12-31')));
        $this->assertSame('vencendo', $servico->situacao($this->empresaComLicenca('2026-12-15')));
        $this->assertSame('vencendo', $servico->situacao($this->empresaComLicenca('2026-12-10')));
        $this->assertSame('tolerancia', $servico->situacao($this->empresaComLicenca('2026-12-05')));
        $this->assertSame('bloqueada', $servico->situacao($this->empresaComLicenca('2026-12-04')));
    }

    public function test_pagamento_antes_do_vencimento_soma_30_dias_ao_vencimento_atual(): void
    {
        $empresa = $this->empresaComLicenca('2026-12-15');
        $servico = app(LicencaService::class);

        $fatura = $servico->confirmarPagamento($servico->faturaAberta($empresa), 'pix_mercadopago', 'mp-1');

        $this->assertSame('pago', $fatura->status);
        $this->assertSame('2027-01-14', $empresa->fresh()->licenca_vence_em->toDateString());
        $this->assertSame('2027-01-14', $fatura->licenca_ate->toDateString());

        // Idempotente: confirmar de novo não soma mais 30 dias.
        $servico->confirmarPagamento($fatura, 'pix_mercadopago', 'mp-1');
        $this->assertSame('2027-01-14', $empresa->fresh()->licenca_vence_em->toDateString());
    }

    public function test_pagamento_com_licenca_vencida_soma_30_dias_a_partir_de_hoje(): void
    {
        $empresa = $this->empresaComLicenca('2026-11-20');
        $servico = app(LicencaService::class);

        $servico->confirmarPagamento($servico->faturaAberta($empresa), 'pix_manual');

        $this->assertSame('2027-01-09', $empresa->fresh()->licenca_vence_em->toDateString());
        $this->assertSame('em_dia', $servico->situacao($empresa->fresh()));
    }

    public function test_webhook_por_referencia_confirma_a_fatura(): void
    {
        $empresa = $this->empresaComLicenca('2026-12-12');
        $fatura = app(LicencaService::class)->faturaAberta($empresa);

        app(LicencaService::class)->confirmarPorReferencia("{$fatura->id}:20261210100000", 'mp-999', 'pix');

        $this->assertSame('pago', $fatura->fresh()->status);
        $this->assertSame('pix_mercadopago', $fatura->fresh()->forma_pagamento);
        $this->assertSame('2027-01-11', $empresa->fresh()->licenca_vence_em->toDateString());
    }

    public function test_empresa_bloqueada_so_acessa_a_tela_da_licenca(): void
    {
        $empresa = $this->empresaComLicenca('2026-11-01');
        $user = User::factory()->create(['empresa_id' => $empresa->id]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('licenca.minha'));
        $this->actingAs($user)->get(route('licenca.minha'))->assertOk()->assertSee('Acesso ao sistema bloqueado');
    }

    public function test_empresa_na_tolerancia_ve_aviso_mas_nao_e_bloqueada(): void
    {
        $empresa = $this->empresaComLicenca('2026-12-07');
        $user = User::factory()->create(['empresa_id' => $empresa->id]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('Licença do sistema vencida em 07/12/2026');
    }

    public function test_empresa_sem_licenca_configurada_nunca_e_bloqueada(): void
    {
        $empresa = $this->empresaComLicenca(null);
        $user = User::factory()->create(['empresa_id' => $empresa->id]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_super_admin_configura_e_da_baixa_manual(): void
    {
        $empresa = $this->empresaComLicenca(null);
        $super = $this->superAdmin();

        $this->actingAs($super)->get(route('licencas.index'))->assertOk()->assertSee($empresa->nome);

        $this->actingAs($super)->put(route('licencas.update', $empresa), [
            'licenca_valor_mensal' => '250.00',
            'licenca_vence_em' => '2026-12-20',
            'licenca_dias_tolerancia' => 3,
        ])->assertRedirect(route('licencas.edit', $empresa));

        $empresa->refresh();
        $this->assertEquals(250.00, (float) $empresa->licenca_valor_mensal);
        $this->assertSame('2026-12-20', $empresa->licenca_vence_em->toDateString());
        $this->assertSame(3, $empresa->licenca_dias_tolerancia);

        $this->actingAs($super)->post(route('licencas.baixa', $empresa), ['forma_pagamento' => 'transferencia'])
            ->assertSessionHas('sucesso');

        $this->assertSame('2027-01-19', $empresa->fresh()->licenca_vence_em->toDateString());
        $fatura = LicencaFatura::withoutGlobalScopes()->where('empresa_id', $empresa->id)->firstOrFail();
        $this->assertSame('pago', $fatura->status);
        $this->assertSame($super->id, $fatura->registrado_por);
        $this->actingAs($super)->get(route('licencas.edit', $empresa))->assertOk()->assertSee('19/01/2027');
    }

    public function test_usuario_de_empresa_nao_acessa_painel_de_licencas(): void
    {
        $empresa = $this->empresaComLicenca('2026-12-31');
        $user = User::factory()->create(['empresa_id' => $empresa->id]);

        $this->actingAs($user)->get(route('licencas.index'))->assertForbidden();
        $this->actingAs($user)->post(route('licencas.baixa', $empresa), ['forma_pagamento' => 'pix_manual'])->assertForbidden();
        $this->assertSame('2026-12-31', $empresa->fresh()->licenca_vence_em->toDateString());
    }

    public function test_super_admin_salva_token_mercado_pago_da_plataforma_criptografado(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)->get(route('licencas.configuracoes'))->assertOk()->assertSee('Nenhum token');

        $this->actingAs($super)->put(route('licencas.configuracoes.salvar'), [
            'mercadopago_access_token' => 'APP_USR-123-abcdef',
            'mercadopago_webhook_secret' => 'segredo-xyz',
        ])->assertSessionHas('sucesso');

        $this->assertSame('APP_USR-123-abcdef', \App\Models\PlataformaConfiguracao::obter('mercadopago.access_token'));
        $this->assertDatabaseMissing('plataforma_configuracoes', ['valor' => 'APP_USR-123-abcdef']);

        // Em branco = mantém o que já estava salvo.
        $this->actingAs($super)->put(route('licencas.configuracoes.salvar'), ['mercadopago_access_token' => ''])->assertSessionHas('sucesso');
        $this->assertSame('segredo-xyz', \App\Models\PlataformaConfiguracao::obter('mercadopago.webhook_secret'));

        $this->actingAs($super)->get(route('licencas.configuracoes'))->assertSee('abcdef');

        $empresaUser = User::factory()->create(['empresa_id' => $this->empresaComLicenca(null)->id]);
        $this->actingAs($empresaUser)->get(route('licencas.configuracoes'))->assertForbidden();
    }

    public function test_super_admin_sem_empresa_vai_do_dashboard_para_as_licencas(): void
    {
        $this->actingAs($this->superAdmin())->get(route('dashboard'))->assertRedirect(route('licencas.index'));
    }

    public function test_autocadastro_ja_nasce_sob_controle_do_super_admin(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        \App\Models\PlataformaConfiguracao::definir('licenca.valor_padrao', '149.90');
        \App\Models\PlataformaConfiguracao::definir('licenca.dias_teste', '10');
        \App\Models\PlataformaConfiguracao::definir('licenca.tolerancia_padrao', '3');

        $this->post(route('cadastro.store'), [
            'empresa_nome' => 'Parque Novo Teste',
            'unidade_nome' => 'Matriz',
            'admin_nome' => 'Dono',
            'admin_email' => 'dono@parquenovo.com.br',
            'admin_password' => 'SenhaForte#2026',
            'admin_password_confirmation' => 'SenhaForte#2026',
        ])->assertRedirect(route('dashboard'))->assertSessionHas('sucesso', fn ($m) => str_contains($m, '20/12/2026'));

        $empresa = Empresa::where('nome', 'Parque Novo Teste')->firstOrFail();
        $this->assertSame('2026-12-20', $empresa->licenca_vence_em->toDateString());
        $this->assertEquals(149.90, (float) $empresa->licenca_valor_mensal);
        $this->assertSame(3, $empresa->licenca_dias_tolerancia);
        $this->assertSame('em_dia', app(LicencaService::class)->situacao($empresa));

        // Aparece para o super admin como novo e em teste.
        auth()->logout();
        $this->actingAs($this->superAdmin())->get(route('licencas.index', ['situacao' => 'novas']))
            ->assertOk()->assertSee('Parque Novo Teste')->assertSee('Em teste');

        // Fim do teste + tolerância sem pagar: bloqueia.
        Carbon::setTestNow('2026-12-24 10:00');
        $this->assertSame('bloqueada', app(LicencaService::class)->situacao($empresa->fresh()));
    }

    public function test_site_mostra_planos_e_cadastro_pelo_plano_define_a_mensalidade(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        $this->get(route('home'))->assertOk()
            ->assertSee('Teste grátis')
            ->assertSee('Plano Prata')->assertSee('49,99')
            ->assertSee('Plano Bronze')->assertSee('64,99')
            ->assertSee('Plano Ouro')->assertSee('Preço a consultar')->assertDontSee('109,99');

        $this->get(route('cadastro.create', ['plano' => 'ouro']))->assertOk()->assertSee('value="ouro"', false);
        \App\Models\PlataformaConfiguracao::definir('licenca.valor_padrao', '79.90');

        $this->post(route('cadastro.store'), [
            'plano' => 'ouro',
            'empresa_nome' => 'Parque Ouro',
            'unidade_nome' => 'Matriz',
            'admin_nome' => 'Dona',
            'admin_email' => 'dona@parqueouro.com.br',
            'admin_password' => 'SenhaForte#2026',
            'admin_password_confirmation' => 'SenhaForte#2026',
        ])->assertRedirect(route('dashboard'));

        $empresa = Empresa::where('nome', 'Parque Ouro')->firstOrFail();
        // Ouro é "a consultar": entra no teste sem mensalidade, mesmo com padrão configurado.
        $this->assertSame('ouro', $empresa->plano_saas);
        $this->assertNull($empresa->licenca_valor_mensal);
        $this->assertSame('2026-12-24', $empresa->licenca_vence_em->toDateString());
    }

    public function test_super_admin_salva_padroes_de_novos_cadastros(): void
    {
        $this->actingAs($this->superAdmin())->put(route('licencas.padroes.salvar'), [
            'valor_padrao' => '99.90', 'dias_teste' => 7, 'tolerancia_padrao' => 2,
        ])->assertSessionHas('sucesso');

        $this->assertSame(['valor' => 99.9, 'dias_teste' => 7, 'tolerancia' => 2], app(LicencaService::class)->padroesNovoCadastro());
    }

    public function test_form_da_empresa_nao_altera_a_licenca(): void
    {
        $empresa = $this->empresaComLicenca('2026-12-31');
        $empresa->update(['licenca_vence_em' => '2030-01-01', 'licenca_valor_mensal' => 0]);

        $this->assertSame('2026-12-31', $empresa->fresh()->licenca_vence_em->toDateString());
    }
}
