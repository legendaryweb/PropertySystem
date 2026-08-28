<?php

namespace Tests\Unit\Tax;

use App\Domain\Tax\SlipText;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\UnitTestCase;

final class SlipTextTest extends UnitTestCase
{
    #[Test]
    public function a_jpeg_is_filename_only_until_ocr_text_is_merged(): void
    {
        $jpeg = "\xFF\xD8\xFF".'not-text';
        $fromFile = SlipText::fromUpload('till-photo.jpg', $jpeg);

        $this->assertSame('till-photo', $fromFile);
        $this->assertSame(
            "till-photo\nClicks\nPanado 45.99",
            SlipText::merge($fromFile, "Clicks\nPanado 45.99"),
        );
    }

    #[Test]
    public function empty_ocr_leaves_the_upload_text_unchanged(): void
    {
        $this->assertSame('Clicks-Centurion', SlipText::merge('Clicks-Centurion', "  \n"));
    }
}
