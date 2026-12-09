<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-23 -> TC-31: Pick-up/return schedule validation and duration label formatting.
 * Functions under test live in includes/DataFunction.php.
 */
final class ScheduleTest extends TestCase
{
    // "D+3" in the test matrix = 3 days from today so tests are independent of run date.
    private string $day;

    protected function setUp(): void
    {
        $this->day = date('Y-m-d', strtotime('+3 days'));
    }

    #[TestDox('TC-23: Future 3-hour rental period is valid')]
    public function testTC23(): void
    {
        $r = parseRentalSchedule($this->day, '10:00', $this->day, '13:00');

        $this->assertTrue($r['valid']);
        $this->assertSame(3.0, $r['hours']);
    }

    #[TestDox('TC-24: Rental shorter than 3 hours is rejected')]
    public function testTC24(): void
    {
        $r = parseRentalSchedule($this->day, '10:00', $this->day, '12:59');

        $this->assertFalse($r['valid']);
        $this->assertSame('Minimum rental duration is 3 hours.', $r['error']);
    }

    #[TestDox('TC-25: Pick-up time in the past is rejected')]
    public function testTC25(): void
    {
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $r = parseRentalSchedule($yesterday, '10:00', $this->day, '10:00');

        $this->assertFalse($r['valid']);
        $this->assertSame('Pick-up time must be at least 30 minutes from now.', $r['error']);
    }

    #[TestDox('TC-26: Pick-up less than 30 minutes ahead is rejected')]
    public function testTC26(): void
    {
        $pickup = time() + 20 * 60;
        $return = $pickup + 3 * 3600;
        $r = parseRentalSchedule(date('Y-m-d', $pickup), date('H:i', $pickup), date('Y-m-d', $return), date('H:i', $return));

        $this->assertFalse($r['valid']);
        $this->assertSame('Pick-up time must be at least 30 minutes from now.', $r['error']);
    }

    #[TestDox('TC-27: Return time before pick-up time is rejected')]
    public function testTC27(): void
    {
        $r = parseRentalSchedule($this->day, '13:00', $this->day, '10:00');

        $this->assertFalse($r['valid']);
        $this->assertSame('Return time must be after pick-up time.', $r['error']);
    }

    #[TestDox('TC-28: Invalid date input is rejected')]
    public function testTC28(): void
    {
        $r = parseRentalSchedule('not-a-date', '10:00', $this->day, '13:00');

        $this->assertFalse($r['valid']);
        $this->assertSame('Invalid pick-up or return date/time.', $r['error']);
    }

    #[TestDox('TC-29: Call Centre booking follows the same 3-hour minimum rule')]
    public function testTC29(): void
    {
        $r = parseRentalSchedule($this->day, '09:00', $this->day, '11:00');

        $this->assertFalse($r['valid']);
        $this->assertSame('Minimum rental duration is 3 hours.', $r['error']);
    }

    #[TestDox('TC-30: Rental duration is rounded up to the next 30 minutes')]
    public function testTC30(): void
    {
        $r = parseRentalSchedule($this->day, '10:00', $this->day, '13:10');

        $this->assertTrue($r['valid']);
        $this->assertSame(3.5, $r['hours']);
    }

    #[TestDox('TC-31: Rental over 24h shows days and hours in the fare breakdown')]
    public function testTC31(): void
    {
        $this->assertSame('1 Day 2h Rental (26h)', formatRentalDurationLabel(26));
    }
}
