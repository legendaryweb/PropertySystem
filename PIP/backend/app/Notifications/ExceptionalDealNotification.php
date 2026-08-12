<?php

namespace App\Notifications;

use App\Models\Deal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExceptionalDealNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Deal $deal,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $property = $this->deal->property;

        return (new MailMessage)
            ->subject('Exceptional investment opportunity detected')
            ->line("Property: {$property->address}")
            ->line('Investment score: '.number_format((float) $this->deal->investment_score, 2))
            ->line('Risk score: '.number_format((float) $this->deal->risk_score, 2))
            ->line('Composite rank: '.number_format((float) $this->deal->composite_rank, 2))
            ->action('View deal', url('/deals/'.$this->deal->id));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'deal_id' => $this->deal->id,
            'property_id' => $this->deal->property_id,
            'investment_score' => $this->deal->investment_score,
            'composite_rank' => $this->deal->composite_rank,
        ];
    }
}
