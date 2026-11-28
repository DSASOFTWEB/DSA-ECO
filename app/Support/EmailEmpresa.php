<?php

namespace App\Support;

use App\Models\Empresa;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Mail;

/**
 * Mailer dos e-mails do sistema: usa o SMTP cadastrado pela empresa em
 * Minha Empresa → Gerencial; sem ele, cai no mailer padrão do .env.
 */
class EmailEmpresa
{
    public static function mailer(?Empresa $empresa): Mailer
    {
        if (! $empresa?->smtpConfigurado()) {
            return Mail::mailer();
        }

        $smtp = $empresa->configuracaoSmtp();
        $nome = 'empresa_'.$empresa->id;

        // Porta 465 = SSL direto; as demais (587) usam STARTTLS automático.
        config(["mail.mailers.{$nome}" => [
            'transport' => 'smtp',
            'host' => $smtp['host'],
            'port' => $smtp['port'],
            'username' => $smtp['username'] ?: null,
            'password' => $smtp['password'] ?: null,
            'timeout' => 20,
            'from' => ['address' => $smtp['from_address'], 'name' => $smtp['from_name'] ?: $empresa->nome],
        ]]);
        // Descarta o mailer já montado nesta requisição (config pode ter mudado).
        Mail::purge($nome);

        return Mail::mailer($nome);
    }

    /** Está usando só o mailer "log" (nada sai de verdade)? */
    public static function emModoLog(?Empresa $empresa): bool
    {
        return ! $empresa?->smtpConfigurado() && config('mail.default') === 'log';
    }
}
