<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-81 -> TC-86: Receipt breakdown ([US-19 AC3/AC5]) recomputed from booking data without assuming discount.
 * Function under test: buildReceiptBreakdown() in includes/DataFunction.php.
 */
final class ReceiptBreakdownTest extends TestCase
{
    private const DELTA = 0.001;
    private array $car = ['id' => 'test-car', 'grossPrice' => 10.00, 'chauffeurPrice' => 30.00];

    private function booking(array $overrides = []): array
    {
        return array_merge([
            'type' => 'Self-Drive Car Rental',
            'serviceTitle' => 'Self-Drive Rental (Test Car)',
            'channel' => '',
            'paymentMethod' => 'VISA •••• 1111',
            'pickup_at' => '2027-01-10 10:00',
            'return_at' => '2027-01-10 14:00',
            'addons' => [],
            'totalPayable' => 0,
        ], $overrides);
    }

    #[TestDox('TC-81: Non-discounted booking (£10/h x 4h): Net £40, Discount £0, VAT £8, Total £48')]
    public function testTC81(): void
    {
        $r = buildReceiptBreakdown($this->booking(['channel' => 'CALL_CENTRE', 'paymentMethod' => 'Pay at Pickup', 'totalPayable' => 48.00]), $this->car);

        $this->assertEqualsWithDelta(40.00, $r['baseFare'], self::DELTA);
        $this->assertEqualsWithDelta(40.00, $r['subtotal'], self::DELTA);
        $this->assertEqualsWithDelta(0.00, $r['discount'], self::DELTA);
        $this->assertEqualsWithDelta(8.00, $r['vat'], self::DELTA);
        $this->assertEqualsWithDelta(48.00, $r['totalPaid'], self::DELTA);
    }

    #[TestDox('TC-82: Discounted online booking (£10/h x 4h): Net £40, Discount £6, VAT £6.80, Total £40.80')]
    public function testTC82(): void
    {
        $r = buildReceiptBreakdown($this->booking(['channel' => 'ONLINE', 'totalPayable' => 40.80]), $this->car);

        $this->assertEqualsWithDelta(40.00, $r['subtotal'], self::DELTA);
        $this->assertEqualsWithDelta(6.00, $r['discount'], self::DELTA);
        $this->assertEqualsWithDelta(6.80, $r['vat'], self::DELTA);
        $this->assertEqualsWithDelta(40.80, $r['totalPaid'], self::DELTA);
        $this->assertSame('recomputed', $r['source']);
    }

    #[TestDox('TC-83: Older online booking charged without discount shows Discount £0 (not a back-calculated discount)')]
    public function testTC83(): void
    {
        $r = buildReceiptBreakdown($this->booking(['totalPayable' => 48.00]), $this->car);

        $this->assertEqualsWithDelta(40.00, $r['subtotal'], self::DELTA);
        $this->assertEqualsWithDelta(0.00, $r['discount'], self::DELTA);
        $this->assertEqualsWithDelta(8.00, $r['vat'], self::DELTA);
    }

    #[TestDox('TC-84: Add-ons are separated from the base fare on the receipt')]
    public function testTC84(): void
    {
        $addons = [
            ['code' => 'child_seat', 'qty' => 2, 'unit_price' => 5.00, 'total_price' => 10.00],
            ['code' => 'extra_driver', 'qty' => 1, 'unit_price' => 10.00, 'total_price' => 10.00],
        ];
        // Net = 40 + 20 = 60; -15% = 51; VAT 10.20; Total 61.20
        $r = buildReceiptBreakdown($this->booking(['addons' => $addons, 'totalPayable' => 61.20]), $this->car);

        $this->assertEqualsWithDelta(40.00, $r['baseFare'], self::DELTA);
        $this->assertEqualsWithDelta(20.00, $r['addonsTotal'], self::DELTA);
        $this->assertEqualsWithDelta(60.00, $r['subtotal'], self::DELTA);
        $this->assertEqualsWithDelta(9.00, $r['discount'], self::DELTA);
        $this->assertEqualsWithDelta(10.20, $r['vat'], self::DELTA);
    }

    #[TestDox('TC-85: Chauffeur booking uses the chauffeur hourly rate')]
    public function testTC85(): void
    {
        // £30/h x 4h = 120; -15% = 102; VAT 20.40; Total 122.40
        $r = buildReceiptBreakdown($this->booking([
            'type' => 'Executive Chauffeur Drive',
            'serviceTitle' => 'Chauffeur · Hotel & City (Test Car)',
            'totalPayable' => 122.40,
        ]), $this->car);

        $this->assertEqualsWithDelta(120.00, $r['baseFare'], self::DELTA);
        $this->assertEqualsWithDelta(18.00, $r['discount'], self::DELTA);
        $this->assertEqualsWithDelta(20.40, $r['vat'], self::DELTA);
    }

    #[TestDox('TC-86: Without vehicle data, a Call Centre receipt is split from the total with no discount')]
    public function testTC86(): void
    {
        $r = buildReceiptBreakdown($this->booking(['paymentMethod' => 'Pay at Pickup', 'totalPayable' => 48.00]), null);

        $this->assertEqualsWithDelta(40.00, $r['subtotal'], self::DELTA);
        $this->assertEqualsWithDelta(0.00, $r['discount'], self::DELTA);
        $this->assertEqualsWithDelta(8.00, $r['vat'], self::DELTA);
        $this->assertEqualsWithDelta(48.00, $r['subtotal'] - $r['discount'] + $r['vat'], self::DELTA);
    }
}
