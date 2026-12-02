<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-74 -> TC-76: Số lượng ghế trẻ em (US-09b AC2: tối đa 2 ghế, dùng được cho mọi dịch vụ).
 * Hàm được test: calculateRentalPrice() trong includes/DataFunction.php
 *
 * calculateRentalPrice($vehicle, $hours, $childSeat, $extraDriver, $applyDiscount, $extraOptions)
 * $childSeat có thể là số lượng (0, 1, 2)
 */
final class AddonQuantityTest extends TestCase
{
    // Xe mẫu: £20/giờ tự lái, £60/giờ có tài xế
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
        // £60 x 3h = 180 + 2 ghế (£10) = 190 -> giảm 15% = 161.50 -> VAT 20% = 32.30 -> tổng 193.80
        $p = calculateRentalPrice($this->car, 3, 2, false, true, ['service' => 'chauffeur']);

        $this->assertEqualsWithDelta(10.00, $p['addonsTotal'], self::DELTA);
        $this->assertEqualsWithDelta(193.80, $p['totalPayable'], self::DELTA);
    }
}
