<?php

namespace Tests\Feature;

use App\Mail\CarteirinhaMail;
use App\Models\Carteirinha;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Unidade;
use App\Models\User;
use App\Support\EmailEmpresa;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Tests\TestCase;

/** SMTP próprio da empresa (Minha Empresa → Gerencial) em vez do .env. */
class SmtpEmpresaTest extends TestCase
{
    use RefreshDatabase;

    protected Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->empresa = Empresa::factory()->create(['nome' => 'Parque Teste']);
        Gate::before(fn () => true);
        $this->actingAs(User::factory()->create(['empresa_id' => $this->empresa->id]));
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    public function test_salva_smtp_na_aba_gerencial_com_senha_criptografada(): void
    {
        $this->get(route('empresa.edit', ['aba' => 'gerencial']))->assertOk()
            ->assertSee('E-mail (SMTP)')->assertSee('name="smtp_host"', false)->assertSee('Testar e-mail');

        $this->put(route('empresa.update'), $this->dadosEmpresa([
            'smtp_host' => 'smtp.gmail.com', 'smtp_port' => 587, 'smtp_username' => 'parque@gmail.com',
            'smtp_password' => 'abcd efgh ijkl mnop', 'smtp_from_address' => 'parque@gmail.com', 'smtp_from_name' => 'Parque',
        ]))->assertSessionHasNoErrors();

        $empresa = $this->empresa->fresh();
        $this->assertTrue($empresa->smtpConfigurado());
        $this->assertSame('abcd efgh ijkl mnop', $empresa->configuracaoSmtp()['password']);
        $this->assertStringNotContainsString('abcd efgh', json_encode($empresa->configuracoes), 'senha não fica em texto puro');

        // Senha em branco mantém a salva; a tela não mostra a senha.
        $this->put(route('empresa.update'), $this->dadosEmpresa([
            'smtp_host' => 'smtp.gmail.com', 'smtp_port' => 465, 'smtp_username' => 'parque@gmail.com',
            'smtp_password' => '', 'smtp_from_address' => 'parque@gmail.com',
        ]))->assertSessionHasNoErrors();
        $this->assertSame('abcd efgh ijkl mnop', $this->empresa->fresh()->configuracaoSmtp()['password']);
        $this->assertSame(465, $this->empresa->fresh()->configuracaoSmtp()['port']);
        $this->get(route('empresa.edit', ['aba' => 'gerencial']))->assertDontSee('abcd efgh')->assertSee('já configurada');

        // Servidor sem remetente não passa.
        $this->put(route('empresa.update'), $this->dadosEmpresa(['smtp_host' => 'smtp.gmail.com', 'smtp_from_address' => '']))
            ->assertSessionHasErrors('smtp_from_address');

        // Apagar o servidor desliga (volta pro .env).
        $this->put(route('empresa.update'), $this->dadosEmpresa(['smtp_host' => '', 'smtp_from_address' => '']))->assertSessionHasNoErrors();
        $this->assertFalse($this->empresa->fresh()->smtpConfigurado());
    }

    public function test_mailer_usa_o_smtp_da_empresa(): void
    {
        $this->configurarSmtp();

        $mailer = EmailEmpresa::mailer($this->empresa->fresh());
        $transport = $mailer->getSymfonyTransport();

        $this->assertInstanceOf(EsmtpTransport::class, $transport);
        $this->assertSame('smtp.exemplo.com.br', $transport->getStream()->getHost());
        $this->assertSame(587, $transport->getStream()->getPort());
        $this->assertSame('contato@parque.com.br', config("mail.mailers.empresa_{$this->empresa->id}.from.address"));
        $this->assertFalse(EmailEmpresa::emModoLog($this->empresa->fresh()));

        // Sem SMTP próprio: mailer padrão do .env.
        $outra = Empresa::factory()->create();
        $this->assertSame(Mail::mailer(), EmailEmpresa::mailer($outra));
    }

    public function test_carteirinha_sai_pelo_smtp_da_empresa(): void
    {
        Mail::fake();
        $this->configurarSmtp();
        $unidade = Unidade::factory()->create(['empresa_id' => $this->empresa->id]);
        $cliente = Cliente::factory()->create(['empresa_id' => $this->empresa->id, 'unidade_id' => $unidade->id, 'nome' => 'ANA LIMA']);
        $carteirinha = Carteirinha::create(['cliente_id' => $cliente->id, 'codigo' => 'CART-SMTP-1', 'status' => 'ativa', 'emitida_em' => now()]);

        $this->post(route('carteirinhas.email', $carteirinha), ['email' => 'ana@exemplo.com.br'])
            ->assertSessionHas('sucesso', fn ($m) => ! str_contains($m, 'log'));

        Mail::assertSent(CarteirinhaMail::class, fn ($mail) => $mail->hasTo('ana@exemplo.com.br') && $mail->mailer === "empresa_{$this->empresa->id}");
    }

    public function test_botao_testar_email(): void
    {
        Mail::fake();

        $this->postJson(route('empresa.email.testar'), ['email' => 'eu@exemplo.com.br'])
            ->assertStatus(422)->assertJsonFragment(['message' => 'Preencha servidor SMTP e e-mail remetente e clique em "Salvar alterações" antes de testar.']);

        $this->configurarSmtp();
        $this->postJson(route('empresa.email.testar'), ['email' => 'nao-e-email'])->assertStatus(422);
        $this->postJson(route('empresa.email.testar'), ['email' => 'eu@exemplo.com.br'])
            ->assertOk()->assertJsonFragment(['message' => 'E-mail de teste enviado para eu@exemplo.com.br. Confira a caixa de entrada (e o spam).']);
    }

    protected function configurarSmtp(): void
    {
        $this->put(route('empresa.update'), $this->dadosEmpresa([
            'smtp_host' => 'smtp.exemplo.com.br', 'smtp_port' => 587, 'smtp_username' => 'contato@parque.com.br',
            'smtp_password' => 'segredo', 'smtp_from_address' => 'contato@parque.com.br', 'smtp_from_name' => 'Parque',
        ]))->assertSessionHasNoErrors();
    }

    protected function dadosEmpresa(array $extra = []): array
    {
        return array_merge([
            'nome' => 'Parque Teste', 'regime_tributario' => 'simples', 'impressao_modo' => 'dom', 'impressao_colunas' => 48,
            'ambiente_nfe' => 2, 'numero_serie_nfe' => 1, 'numero_serie_nfce' => 1, 'numero_serie_nfse' => 1,
            'numero_ultima_nfe_producao' => 0, 'numero_ultima_nfe_homologacao' => 0, 'numero_ultima_nfce_producao' => 0,
            'numero_ultima_nfce_homologacao' => 0, 'numero_ultima_nfse' => 0, 'nfse_provider' => 'nacional_gov', 'nfse_auth_mode' => 'certificado',
        ], $extra);
    }
}
