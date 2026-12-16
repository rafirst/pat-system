<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PatMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $kind,
        public string $nama,
        public string $periode,
        public int $sisa,
        public ?string $deadline,
        public string $url,
        public bool $isDirector = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->kind === 'dibuka'
                ? "[TAG] {$this->periode} dibuka - mohon isi penilaian ".($this->isDirector ? 'Head' : 'bawahan')
                : "[TAG] Pengingat: penilaian {$this->periode} belum selesai",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.pat');
    }
}
