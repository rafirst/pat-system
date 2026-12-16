<?php

namespace Tests\Unit\Domain\Pat;

use App\Domain\Pat\QuotaCalculator;
use PHPUnit\Framework\TestCase;

class QuotaCalculatorTest extends TestCase
{
    public function test_nearest_mode_rounds_half_up(): void
    {
        $this->assertSame(0, QuotaCalculator::maxTop(10, 4.9, QuotaCalculator::NEAREST));
        $this->assertSame(1, QuotaCalculator::maxTop(10, 5, QuotaCalculator::NEAREST));
        $this->assertSame(1, QuotaCalculator::maxTop(10, 5.1, QuotaCalculator::NEAREST));
    }

    public function test_existing_rounding_modes_keep_their_behavior(): void
    {
        $this->assertSame(1, QuotaCalculator::maxTop(10, 4.9, QuotaCalculator::MIN1));
        $this->assertSame(1, QuotaCalculator::maxTop(10, 4.9, QuotaCalculator::FLOOR_MIN1));
        $this->assertSame(0, QuotaCalculator::maxTop(10, 4.9, QuotaCalculator::FLOOR));
        $this->assertSame(1, QuotaCalculator::maxTop(10, 4.9, QuotaCalculator::CEIL));
        $this->assertSame(2, QuotaCalculator::maxTop(10, 15, QuotaCalculator::CEIL));
    }
}
