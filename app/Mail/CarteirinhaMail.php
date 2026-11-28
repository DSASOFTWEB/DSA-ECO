<?php

namespace App\Mail;

use App\Models\Empresa;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Carteirinha (ou as da família) em PDF anexo, para o cliente apresentar
 * o QR Code na entrada.
 */
class CarteirinhaMail extends Mailable
{
    use Queueable;

    public function __construct(
        public string $primeiroNome,
        public int $quantidade,
        public ?Empresa $empresa,
        public string $pdf,
        public string $arquivo,
    ) {}

    public function envelope(): Envelope
    {
        $assunto = $this->quantidade > 1 ? 'Carteirinhas da sua família' : 'Sua carteirinha';

        return new Envelope(subject: $assunto.($this->empresa ? " — {$this->empresa->nome}" : ''));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.carteirinha');
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->pdf, $this->arquivo)->withMime('application/pdf')];
    }
}
