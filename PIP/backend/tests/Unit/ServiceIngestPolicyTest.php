<?php

namespace Tests\Unit;

use App\Domain\Knowledge\ServiceIngestPolicy;
use App\Domain\Knowledge\SourceType;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class ServiceIngestPolicyTest extends UnitTestCase
{
    #[Test]
    public function hermes_actor_stamps_hermes_evidence_and_cannot_write_property_fields(): void
    {
        $policy = new ServiceIngestPolicy(ServiceIngestPolicy::HERMES_EMAIL);

        $this->assertTrue($policy->isHermes());
        $this->assertSame(SourceType::Hermes, $policy->evidenceSourceType(SourceType::Listing));
        $this->assertSame(SourceType::Hermes, $policy->evidenceSourceType(SourceType::Document));
        $this->assertFalse($policy->mayWritePropertyFields());
    }

    #[Test]
    public function a_human_actor_keeps_the_human_source_type_and_may_write_fields(): void
    {
        $policy = new ServiceIngestPolicy('dave@example.test');

        $this->assertFalse($policy->isHermes());
        $this->assertSame(SourceType::Listing, $policy->evidenceSourceType(SourceType::Listing));
        $this->assertTrue($policy->mayWritePropertyFields());
    }
}
