<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cobrança da licença do SaaS (a DSA cobrando cada empresa que usa o
 * sistema). `licenca_vence_em` nulo = empresa sem controle de licença
 * (nunca bloqueia) — assim as empresas já existentes não são afetadas até
 * o super admin configurar valor e vencimento.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->decimal('licenca_valor_mensal', 10, 2)->nullable()->after('trial_termina_em');
            $table->date('licenca_vence_em')->nullable()->after('licenca_valor_mensal');
            $table->unsignedTinyInteger('licenca_dias_tolerancia')->default(5)->after('licenca_vence_em');
        });

        Schema::create('licenca_faturas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->decimal('valor', 10, 2);
            $table->date('vencimento');
            $table->string('status', 20)->default('pendente'); // pendente, pago, cancelado
            $table->string('forma_pagamento', 30)->nullable();
            $table->string('gateway_payment_id')->nullable()->index();
            $table->text('pix_copia_cola')->nullable();
            $table->longText('pix_qr_base64')->nullable();
            $table->timestamp('pix_expira_em')->nullable();
            $table->timestamp('pago_em')->nullable();
            $table->unsignedSmallInteger('dias_creditados')->nullable();
            $table->date('licenca_ate')->nullable(); // vencimento da licença após este pagamento
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->string('observacoes')->nullable();
            $table->timestamps();

            $table->index(['empresa_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licenca_faturas');

        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn(['licenca_valor_mensal', 'licenca_vence_em', 'licenca_dias_tolerancia']);
        });
    }
};
