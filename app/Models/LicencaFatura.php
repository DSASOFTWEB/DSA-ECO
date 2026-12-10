<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fatura da licença do SaaS (mensalidade que a empresa paga à DSA).
 * Paga = soma dias à `empresas.licenca_vence_em` (ver LicencaService).
 */
class LicencaFatura extends Model
{
    use BelongsToTenant;

    protected $table = 'licenca_faturas';

    protected $fillable = [
        'empresa_id', 'valor', 'vencimento', 'status', 'forma_pagamento',
        'gateway_payment_id', 'pix_copia_cola', 'pix_qr_base64', 'pix_expira_em',
        'pago_em', 'dias_creditados', 'licenca_ate', 'registrado_por', 'observacoes',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'vencimento' => 'date',
        'pix_expira_em' => 'datetime',
        'pago_em' => 'datetime',
        'licenca_ate' => 'date',
        'dias_creditados' => 'integer',
    ];

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function estaPaga(): bool
    {
        return $this->status === 'pago';
    }

    public function pixValido(): bool
    {
        return $this->status === 'pendente'
            && filled($this->pix_copia_cola)
            && $this->pix_expira_em?->isFuture();
    }
}
