<?php

namespace App\Domain\Knowledge;

enum VerificationStatus: string
{
    case Unverified = 'unverified';
    case Pending = 'pending';
    case Verified = 'verified';
    case Disputed = 'disputed';
    case Superseded = 'superseded';
}
