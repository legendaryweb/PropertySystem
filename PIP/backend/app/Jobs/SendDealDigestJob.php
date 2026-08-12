<?php

namespace App\Jobs;

use App\Domain\Deal\DealStage;
use App\Mail\DealDigestMail;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendDealDigestJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        User::query()->each(function (User $user) {
            $deals = Deal::query()
                ->where('user_id', $user->id)
                ->where('stage', DealStage::Notified)
                ->where('notified', true)
                ->whereDate('notified_at', today())
                ->with('property')
                ->get();

            if ($deals->isEmpty()) {
                return;
            }

            Mail::to($user->email)->send(new DealDigestMail($user, $deals));
        });
    }
}
