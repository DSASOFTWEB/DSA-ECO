<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Chave/valor da plataforma (DSA), editado pelo super admin. O valor é
 * sempre criptografado (guarda tokens de gateway).
 */
class PlataformaConfiguracao extends Model
{
    protected $table = 'plataforma_configuracoes';

    protected $fillable = ['chave', 'valor'];

    protected $casts = ['valor' => 'encrypted'];

    public static function obter(string $chave, string $padrao = ''): string
    {
        try {
            $valor = static::query()->where('chave', $chave)->first()?->valor;

            return filled($valor) ? (string) $valor : $padrao;
        } catch (\Throwable) {
            // Tabela ainda não migrada / APP_KEY trocada: cai no padrão.
            return $padrao;
        }
    }

    public static function definir(string $chave, ?string $valor): void
    {
        static::query()->updateOrCreate(['chave' => $chave], ['valor' => $valor]);
    }
}
