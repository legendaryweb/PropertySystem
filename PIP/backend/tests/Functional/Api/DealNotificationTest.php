<?php

namespace Tests\Feature;

use App\Jobs\SendDealDigestJob;
use App\Models\Property;
use App\Models\User;
use App\Notifications\ExceptionalDealNotification;
use App\Services\Deal\DealEngineService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DealNotificationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Property}
     */
    private function makeExceptionalProperty(): array
    {
        // Permissive thresholds make any non-dismissed deal "exceptional".
        config()->set('deal.thresholds.investment_score', -1e9);
        config()->set('deal.thresholds.max_risk_score', 1e9);
        config()->set('deal.thresholds.composite_rank', -1e9);

        $user = User::factory()->create();

        $property = Property::query()->create([
            'user_id' => $user->id,
            'address' => '1 Deals Street',
            'listing_price' => 1_000_000,
        ]);

        return [$user, $property];
    }

    #[Test]
    public function it_does_not_notify_when_notifications_are_disabled(): void
    {
        config()->set('deal.notify_enabled', false);
        Notification::fake();

        [$user, $property] = $this->makeExceptionalProperty();

        app(DealEngineService::class)->runPipelineForProperty($property, $user->id);

        Notification::assertNothingSent();
    }

    #[Test]
    public function it_notifies_when_notifications_are_enabled(): void
    {
        config()->set('deal.notify_enabled', true);
        Notification::fake();

        [$user, $property] = $this->makeExceptionalProperty();

        app(DealEngineService::class)->runPipelineForProperty($property, $user->id);

        Notification::assertSentTo($user, ExceptionalDealNotification::class);
    }

    #[Test]
    public function it_skips_digest_dispatch_when_notifications_are_disabled(): void
    {
        config()->set('deal.notify_enabled', false);
        Bus::fake();

        app(DealEngineService::class)->runDailyScan();

        Bus::assertNotDispatched(SendDealDigestJob::class);
    }

    #[Test]
    public function it_dispatches_digest_when_notifications_are_enabled(): void
    {
        config()->set('deal.notify_enabled', true);
        Bus::fake();

        app(DealEngineService::class)->runDailyScan();

        Bus::assertDispatched(SendDealDigestJob::class);
    }
}
