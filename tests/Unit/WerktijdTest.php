<?php

namespace Tests\Unit;

use App\Gripp\Werktijd;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class WerktijdTest extends TestCase
{
    private function op(string $moment): bool
    {
        return Werktijd::is(Carbon::parse($moment, 'Europe/Amsterdam'));
    }

    public function test_werktijden(): void
    {
        // 21-12-2026 is een maandag, 25-12-2026 een vrijdag.
        $this->assertFalse($this->op('2026-12-21 07:29'));
        $this->assertTrue($this->op('2026-12-21 07:30'));
        $this->assertTrue($this->op('2026-12-21 15:59'));
        $this->assertFalse($this->op('2026-12-21 16:00'));
        $this->assertTrue($this->op('2026-12-24 12:00'));   // donderdag
        $this->assertTrue($this->op('2026-12-25 13:29'));   // vrijdag
        $this->assertFalse($this->op('2026-12-25 13:30'));
        $this->assertFalse($this->op('2026-12-26 10:00'));  // zaterdag
        $this->assertFalse($this->op('2026-12-27 10:00'));  // zondag
    }

    public function test_tijdzone_wordt_omgerekend(): void
    {
        // 06:45 UTC is 07:45 in Nederland (wintertijd).
        $this->assertTrue(Werktijd::is(Carbon::parse('2026-12-21 06:45', 'UTC')));
    }
}
