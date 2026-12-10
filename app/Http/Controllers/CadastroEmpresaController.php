<?php

namespace App\Http\Controllers;

use App\Exceptions\IntegrationException;
use App\Http\Requests\CadastroEmpresaRequest;
use App\Models\Empresa;
use App\Models\Unidade;
use App\Models\User;
use App\Services\Integrations\CnpjConsultaService;
use App\Services\LicencaService;
use App\Support\PlanosSaas;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Autocadastro de uma nova empresa (tenant) do SaaS: o próprio dono do
 * parque cria a empresa, a primeira unidade e o usuário administrador, sem
 * depender de um super_admin cadastrar manualmente. Roles/permissões já
 * existem globalmente (seed de instalação), então basta atribuir 'admin'.
 */
class CadastroEmpresaController extends Controller
{
    public function create(Request $request, LicencaService $licencas): View
    {
        $plano = $request->query('plano');

        return view('publico.cadastro', [
            'planos' => PlanosSaas::todos(),
            'planoEscolhido' => PlanosSaas::existe($plano) ? $plano : 'bronze',
            'diasTeste' => $licencas->padroesNovoCadastro()['dias_teste'],
        ]);
    }

    public function consultarCnpj(Request $request, CnpjConsultaService $cnpj): JsonResponse
    {
        $request->validate([
            'cnpj' => ['required', 'string', 'max:18'],
        ]);

        try {
            return response()->json($cnpj->consultar((string) $request->query('cnpj')));
        } catch (IntegrationException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function store(CadastroEmpresaRequest $request): RedirectResponse
    {
        $dados = $request->validated();

        $user = DB::transaction(function () use ($dados) {
            $empresa = Empresa::create([
                'nome' => $dados['empresa_nome'],
                'cnpj' => $dados['empresa_cnpj'] ?? null,
                'telefone' => $dados['empresa_telefone'] ?? null,
                'email' => $dados['admin_email'],
                'plano_saas' => 'padrao',
                'status' => 'ativo',
            ]);

            // Já nasce sob controle do super admin: teste grátis + licença.
            app(LicencaService::class)->iniciarTeste($empresa, $dados['plano'] ?? null);

            $unidade = Unidade::create([
                'empresa_id' => $empresa->id,
                'nome' => $dados['unidade_nome'],
                'status' => 'ativo',
            ]);

            $user = User::create([
                'empresa_id' => $empresa->id,
                'unidade_id' => $unidade->id,
                'name' => $dados['admin_nome'],
                'email' => $dados['admin_email'],
                'password' => Hash::make($dados['admin_password']),
                'status' => 'ativo',
            ]);
            $user->syncRoles(['admin']);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        $fimTeste = $user->empresa->fresh()->licenca_vence_em->format('d/m/Y');

        return redirect()->route('dashboard')
            ->with('sucesso', "Conta criada com sucesso! Bem-vindo(a), {$user->name}. Seu teste grátis vai até {$fimTeste}.");
    }
}
