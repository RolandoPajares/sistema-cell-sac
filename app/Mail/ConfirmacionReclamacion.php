<?php

namespace App\Mail;

use App\Models\Comercio\Reclamacion;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class ConfirmacionReclamacion extends Mailable
{
    public function __construct(public readonly Reclamacion $reclamacion) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Constancia de reclamación '.$this->reclamacion->codigo);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reclamaciones.confirmacion');
    }
}
