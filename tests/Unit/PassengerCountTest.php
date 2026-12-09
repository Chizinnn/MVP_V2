<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-71 -> TC-73: Passenger count validation for Call Centre bookings ([US-12b AC2/AC3]).
 * Functions under test live in includes/DataFunction.php.
 */
final class PassengerCountTest extends TestCase
{
    #[TestDox('TC-71: Passenger count within the vehicle seats is accepted')]
    public function testTC71(): void
    {
        $car = ['seats' => 4];

        $this->assertSame('', getPassengerCountError(1, $car));
        $this->assertSame('', getPassengerCountError(4, $car));
    }

    #[TestDox('TC-72: Missing or zero passenger count is rejected')]
    public function testTC72(): void
    {
        $this->assertSame('Please enter the number of passengers (at least 1).', getPassengerCountError(0, ['seats' => 4]));
    }

    #[TestDox('TC-73: Passenger count above the vehicle seats is rejected')]
    public function testTC73(): void
    {
        $error = getPassengerCountError(5, ['seats' => 4]);

        $this->assertStringContainsString('seats up to 4 passengers', $error);
    }
}
