<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-74 -> TC-76: Child seat add-on quantity ([US-09b AC2]: max 2 seats, available for all services).
 * Function under test: calculateRentalPrice() in includes/DataFunction.php.
 *
 * calculateRentalPrice($vehicle, $hours, $childSeat, $extraDriver, $applyDiscount, $extraOptions)
 * $childSeat accepts a quantity (0, 1, 2).
 */
final class AddonQuantityTest extends TestCase
{
    // Sample vehicle: £20/h Self-Drive, £60/h Chauffeur.
    private array $car = ['id' => 'toyota-camry', 'grossPrice' => 20.00, 'chauffeurPrice' => 60.00];

    private const DELTA = 0.001;

    #[TestDox('TC-74: Two child seats add £10 (£5 each)')]
    public function testTC74(): void
    {
        $p = calculateRentalPrice($this->car, 3, 2);

        $this->assertEqualsWithDelta(10.00, $p['addonsTotal'], self::DELTA);
        $this->assertSame(2, $p['addonItems'][0]['qty']);
    }

    #[TestDox('TC-75: More than two child seats is capped at the maximum of two')]
    public function testTC75(): void
    {
        $p = calculateRentalPrice($this->car, 3, 5);

        $this->assertSame(2, $p['addonItems'][0]['qty']);
        $this->assertEqualsWithDelta(10.00, $p['addonsTotal'], self::DELTA);
    }

    #[TestDox('TC-76: Child seats are also available for Hire with Driver')]
    public function testTC76(): void
    {
        // £60 x 3h = 180 + 2 seats (£10) = 190 -> 15% discount = 161.50 -> 20% VAT = 32.30 -> total 193.80.
        $p = calculateRentalPrice($this->car, 3, 2, false, true, ['service' => 'chauffeur']);

        $this->assertEqualsWithDelta(10.00, $p['addonsTotal'], self::DELTA);
        $this->assertEqualsWithDelta(193.80, $p['totalPayable'], self::DELTA);
    }
}
