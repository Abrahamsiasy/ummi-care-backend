<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    public function test_south_sudan_local_number_normalises_to_e164(): void
    {
        $this->assertSame('+211912345678', Phone::normalise('0912345678'));
        $this->assertNull(Phone::normalise('not-a-phone'));
    }
}
