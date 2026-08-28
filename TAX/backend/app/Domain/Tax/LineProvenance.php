<?php

namespace App\Domain\Tax;

enum LineProvenance: string
{
    case Human = 'human';
    case OcrStub = 'ocr_stub';
    case SlipReview = 'slip_review';
    case PmdReference = 'pmd_reference';
}
