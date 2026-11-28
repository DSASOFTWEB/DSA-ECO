<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Support\EmailEmpresa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Gate;

/**
 * Botão "Testar e-mail" (Minha Empresa → Gerencial): envia um e-mail de
 * teste pelo SMTP salvo da empresa e devolve o erro do servidor, se houver.
 */
class EmailTesteController extends Controller
{
    public function testar(Request $request): JsonResponse
    {
        Gate::authorize('empresa.gerenciar');
        $dados = $request->validate(['email' => ['required', 'email:rfc', 'max:255']], [
            'email.required' => 'Informe o e-mail que vai receber o teste.',
            'email.email' => 'E-mail inválido.',
        ]);

        $empresa = Empresa::findOrFail($request->user()->empresa_id);

        if (! $empresa->smtpConfigurado()) {
            return response()->json(['message' => 'Preencha servidor SMTP e e-mail remetente e clique em "Salvar alterações" antes de testar.'], 422);
        }

        try {
            EmailEmpresa::mailer($empresa)->raw(
                "Teste do sistema ({$empresa->nome}): o e-mail da empresa está enviando mensagens.\n\nEnviado em ".now()->format('d/m/Y H:i').'.',
                fn (Message $m) => $m->to($dados['email'])->subject("Teste de e-mail — {$empresa->nome}"),
            );
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Falhou: '.$this->explicar($e->getMessage())], 422);
        }

        return response()->json(['message' => "E-mail de teste enviado para {$dados['email']}. Confira a caixa de entrada (e o spam)."]);
    }

    /** Traduz os erros mais comuns de SMTP. */
    protected function explicar(string $erro): string
    {
        $dica = match (true) {
            str_contains($erro, '535') || str_contains($erro, 'Authentication') || str_contains($erro, 'Username and Password not accepted')
                => ' — usuário ou senha recusados. No Gmail use uma "senha de app", não a senha da conta.',
            str_contains($erro, 'Connection could not be established') || str_contains($erro, 'timed out')
                => ' — não conectou no servidor. Confira o servidor e a porta (587 ou 465).',
            default => '',
        };

        return $erro.$dica;
    }
}
