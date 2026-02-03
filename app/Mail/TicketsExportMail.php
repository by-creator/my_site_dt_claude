<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Queue\SerializesModels;

class TicketsExportMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $date;

    public function __construct(string $date)
    {
        $this->date = $date; // format d-m-Y
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Monitoring de la GFA du {$this->date}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.tickets.export',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
