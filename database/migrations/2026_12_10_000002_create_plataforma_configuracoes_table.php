<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configurações da PLATAFORMA (DSA), não de uma empresa — ex.: conta
 * Mercado Pago que recebe a licença do SaaS. Valores criptografados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plataforma_configuracoes', function (Blueprint $table) {
            $table->id();
            $table->string('chave', 100)->unique();
            $table->text('valor')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plataforma_configuracoes');
    }
};
