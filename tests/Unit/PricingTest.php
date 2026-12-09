<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-48 -> TC-56: Rental pricing, 15% online discount, 20% VAT, and add-on surcharges.
 * Function under test: calculateRentalPrice() in includes/DataFunction.php.
 *
 * calculateRentalPrice($vehicle, $hours, $childSeat, $extraDriver, $applyDiscount, $extraOptions)
 */
final class PricingTest extends TestCase
{
    // Sample vehicle: £20/h Self-Drive, £60/h Chauffeur.
    private array $car = ['id' => 'toyota-camry', 'grossPrice' => 20.00, 'chauffeurPrice' => 60.00];

    // Monetary values use floating-point comparison within 0.001 tolerance.
    private const DELTA = 0.001;

    #[TestDox('TC-48: Online fare: net, 15% discount, VAT 20%, final amount')]
    public function testTC48(): void
    {
        $p = calculateRentalPrice($this->car, 3);

        $this->assertEqualsWithDelta(60.00, $p['subtotal'], self::DELTA);
        $this->assertEqualsWithDelta(9.00, $p['discount'], self::DELTA);
        $this->assertEqualsWithDelta(10.20, $p['vat'], self::DELTA);
        $this->assertEqualsWithDelta(61.20, $p['totalPayable'], self::DELTA);
    }

    #[TestDox('TC-49: Rental under 3 hours is charged as the 3-hour minimum')]
    public function testTC49(): void
    {
        $p = calculateRentalPrice($this->car, 1.5);

        $this->assertSame(3.0, $p['hours']);
        $this->assertEqualsWithDelta(60.00, $p['baseFare'], self::DELTA);
    }

    #[TestDox('TC-50: VAT is calculated on the discounted amount')]
    public function testTC50(): void
    {
        $p = calculateRentalPrice($this->car, 5, true);

        $expectedVat = round(($p['subtotal'] - $p['discount']) * 0.20, 2);
        $this->assertEqualsWithDelta($expectedVat, $p['vat'], self::DELTA);
    }

    #[TestDox('TC-51: Fare breakdown contains every item shown to the customer')]
    public function testTC51(): void
    {
        $p = calculateRentalPrice($this->car, 3);

        foreach (['hourlyRate', 'hours', 'addonsTotal', 'discount', 'vat', 'totalPayable'] as $key) {
            $this->assertArrayHasKey($key, $p);
        }
    }

    #[TestDox('TC-52: Final amount equals discounted amount plus VAT')]
    public function testTC52(): void
    {
        $p = calculateRentalPrice($this->car, 7.5, true);

        $this->assertEqualsWithDelta($p['subtotal'] - $p['discount'] + $p['vat'], $p['totalPayable'], self::DELTA);
    }

    #[TestDox('TC-53: Child seat add-on adds £5 to the fare')]
    public function testTC53(): void
    {
        $p = calculateRentalPrice($this->car, 3, true);

        $this->assertEqualsWithDelta(5.00, $p['addonsTotal'], self::DELTA);
        $this->assertEqualsWithDelta(65.00, $p['subtotal'], self::DELTA);
    }

    #[TestDox('TC-54: Removing an add-on removes its charge')]
    public function testTC54(): void
    {
        $withSeat    = calculateRentalPrice($this->car, 3, true);
        $withoutSeat = calculateRentalPrice($this->car, 3, false);

        $this->assertEqualsWithDelta(5.00, $withSeat['subtotal'] - $withoutSeat['subtotal'], self::DELTA);
    }

    #[TestDox('TC-55: Meet & Greet adds £15 for Hire with Driver')]
    public function testTC55(): void
    {
        $p = calculateRentalPrice($this->car, 3, false, false, true, ['service' => 'chauffeur', 'meet_greet' => true]);

        $this->assertEqualsWithDelta(15.00, $p['addonsTotal'], self::DELTA);
        $this->assertEqualsWithDelta(198.90, $p['totalPayable'], self::DELTA);
    }

    #[TestDox('TC-56: Call Centre booking gets no 15% online discount')]
    public function testTC56(): void
    {
        $p = calculateRentalPrice($this->car, 3, false, false, false);

        $this->assertEqualsWithDelta(0.00, $p['discount'], self::DELTA);
        $this->assertEqualsWithDelta(12.00, $p['vat'], self::DELTA);
        $this->assertEqualsWithDelta(72.00, $p['totalPayable'], self::DELTA);
    }
}
