<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\TestCase;

class PhoneNormalizeTest extends TestCase
{
    public function test_formats_collapse_to_plus_seven_digits(): void
    {
        $this->assertSame('+77074054407', Phone::normalize('+7 (707) 405-44-07'));
        $this->assertSame('+77074054407', Phone::normalize('8 707 405 44 07'));
        $this->assertSame('+77074054407', Phone::normalize('7074054407'));
        $this->assertSame('+77074054407', Phone::normalize('+77074054407'));
        $this->assertSame('+380501234567', Phone::normalize('+380 (50) 123-45-67'));
    }

    public function test_empty_or_stub_is_null(): void
    {
        $this->assertNull(Phone::normalize(null));
        $this->assertNull(Phone::normalize(''));
        $this->assertNull(Phone::normalize('+7'));
        $this->assertNull(Phone::normalize('+7 (___) ___-__-__'));
    }
}
