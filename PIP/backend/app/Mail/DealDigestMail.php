<?php

namespace App\Mail;

use App\Models\Deal;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class DealDigestMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, Deal>  $deals
     */
    public function __construct(
        public User $user,
        public Collection $deals,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Daily exceptional deals digest',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.deal-digest',
            with: [
                'user' => $this->user,
                'deals' => $this->deals,
            ],
        );
    }
}
