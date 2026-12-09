<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-32 -> TC-47: Vehicle search, filtering, sorting, availability checks, 10-minute holds, and alternative slots.
 * Functions under test live in includes/DataFunction.php.
 */
final class AvailabilityTest extends TestCase
{
    // Requested rental window: D+3 from 10:00 to 13:00.
    private int $start;
    private int $end;

    protected function setUp(): void
    {
        $this->start = strtotime(date('Y-m-d', strtotime('+3 days')) . ' 10:00');
        $this->end   = $this->start + 3 * 3600;
    }

    // Sample 3-vehicle fleet.
    private function fleet(): array
    {
        return [
            ['id' => 'camry',  'name' => 'Camry',   'category' => 'saloon', 'serviceType' => 'self_drive',
             'seats' => 4, 'grossPrice' => 20, 'chauffeurPrice' => 60],
            ['id' => 'sclass', 'name' => 'S-Class', 'category' => 'vip',    'serviceType' => 'chauffeur',
             'seats' => 4, 'grossPrice' => 50, 'chauffeurPrice' => 90, 'driver' => ['status' => 'Available']],
            ['id' => 'vclass', 'name' => 'V-Class', 'category' => 'mpv',    'serviceType' => 'both',
             'seats' => 7, 'grossPrice' => 35, 'chauffeurPrice' => 70, 'driver' => ['status' => 'Busy']],
        ];
    }

    // Build a synthetic booking fixture.
    private function booking(string $carId, int $from, int $to, string $status = 'CONFIRMED', array $extra = []): array
    {
        return array_merge([
            'ref'       => 'REF-' . $carId,
            'car_id'    => $carId,
            'pickup_at' => date('Y-m-d H:i', $from),
            'return_at' => date('Y-m-d H:i', $to),
            'status'    => $status,
        ], $extra);
    }

    private function ids(array $vehicles): array
    {
        return array_column($vehicles, 'id');
    }

    // ---------- Search & filter vehicles ----------

    #[TestDox('TC-32: Hire without Driver only lists self-drive or dual-service cars')]
    public function testTC32(): void
    {
        $result = getAvailableVehicles($this->fleet(), $this->start, $this->end, [], 'all', 'self_drive');
        $this->assertSame(['camry', 'vclass'], $this->ids($result));
    }

    #[TestDox('TC-33: Car size filter only returns the selected category')]
    public function testTC33(): void
    {
        $result = getAvailableVehicles($this->fleet(), $this->start, $this->end, [], 'mpv');
        $this->assertSame(['vclass'], $this->ids($result));
    }

    #[TestDox('TC-34: Cars can be sorted by price, lowest first')]
    public function testTC34(): void
    {
        $this->assertSame(['camry', 'vclass', 'sclass'], $this->ids(sortVehicles($this->fleet(), 'price_asc')));
    }

    #[TestDox('TC-35: Cars can be sorted by seating capacity, highest first')]
    public function testTC35(): void
    {
        $this->assertSame(['vclass', 'camry', 'sclass'], $this->ids(sortVehicles($this->fleet(), 'seats_desc')));
    }

    #[TestDox('TC-36: Car details from the database are mapped for the detail page')]
    public function testTC36(): void
    {
        $car = mapVehicleRow([
            'id'               => 'bmw-5-series',
            'seats'            => '5',
            'gross_price'      => '40.00',
            'driver_full_name' => 'Harrison Cole',
        ]);

        $this->assertSame(5, $car['seats']);
        $this->assertSame(40.0, $car['grossPrice']);
        $this->assertSame('Harrison Cole', $car['driver']['fullName']);
    }

    // ---------- Vehicle availability checks ----------

    #[TestDox('TC-37: Hire with Driver needs a driver who is Available')]
    public function testTC37(): void
    {
        $vclass = $this->fleet()[2]; // tài xế đang Busy
        $this->assertFalse(vehicleSupportsService($vclass, 'chauffeur'));
    }

    #[TestDox('TC-38: Car with an overlapping Confirmed booking is unavailable')]
    public function testTC38(): void
    {
        $bookings = [$this->booking('camry', $this->start + 3600, $this->end + 3600)]; // 11:00 - 14:00
        $this->assertFalse(isVehicleAvailable('camry', $this->start, $this->end, $bookings));
    }

    #[TestDox('TC-39: Back-to-back booking does not block the car')]
    public function testTC39(): void
    {
        $bookings = [$this->booking('camry', $this->start - 3 * 3600, $this->start)]; // 07:00 - 10:00
        $this->assertTrue(isVehicleAvailable('camry', $this->start, $this->end, $bookings));
    }

    #[TestDox('TC-40: Cancelled booking does not block the car')]
    public function testTC40(): void
    {
        $bookings = [$this->booking('camry', $this->start, $this->end, 'CANCELLED')];
        $this->assertTrue(isVehicleAvailable('camry', $this->start, $this->end, $bookings));
    }

    #[TestDox('TC-41: Booking of a different car does not block this car')]
    public function testTC41(): void
    {
        $bookings = [$this->booking('sclass', $this->start, $this->end)];
        $this->assertTrue(isVehicleAvailable('camry', $this->start, $this->end, $bookings));
    }

    // ---------- 10-minute PENDING_PAYMENT hold ----------

    #[TestDox('TC-42: Car held by Pending Payment (within 10 minutes) is unavailable')]
    public function testTC42(): void
    {
        $bookings = [$this->booking('camry', $this->start, $this->end, 'PENDING_PAYMENT', [
            'locked_until' => date('Y-m-d H:i:s', time() + 5 * 60),
        ])];
        $this->assertFalse(isVehicleAvailable('camry', $this->start, $this->end, $bookings));
    }

    #[TestDox('TC-43: Car is released when the 10-minute hold has passed')]
    public function testTC43(): void
    {
        $bookings = [$this->booking('camry', $this->start, $this->end, 'PENDING_PAYMENT', [
            'locked_until' => date('Y-m-d H:i:s', time() - 60),
        ])];
        $this->assertTrue(isVehicleAvailable('camry', $this->start, $this->end, $bookings));
    }

    #[TestDox('TC-44: Expired booking does not block the car')]
    public function testTC44(): void
    {
        $bookings = [$this->booking('camry', $this->start, $this->end, 'EXPIRED')];
        $this->assertTrue(isVehicleAvailable('camry', $this->start, $this->end, $bookings));
    }

    #[TestDox('TC-45: Customer retrying payment is not blocked by their own hold')]
    public function testTC45(): void
    {
        $bookings = [$this->booking('camry', $this->start, $this->end, 'PENDING_PAYMENT', [
            'locked_until' => date('Y-m-d H:i:s', time() + 5 * 60),
        ])];
        $this->assertTrue(isVehicleAvailable('camry', $this->start, $this->end, $bookings, 'REF-camry'));
    }

    // ---------- Alternative time-slot suggestions ----------

    #[TestDox('TC-46: Fully booked slot suggests alternative nearby times')]
    public function testTC46(): void
    {
        $onlyCar  = [$this->fleet()[0]];
        $bookings = [$this->booking('camry', $this->start, $this->end)];

        $alternatives = findAlternativeSchedules($onlyCar, $this->start, $this->end, $bookings);

        $this->assertNotEmpty($alternatives);
        $this->assertSame('14:00', $alternatives[0]['pickup_time']);
        $this->assertSame('17:00', $alternatives[0]['return_time']);
    }

    #[TestDox('TC-47: Number of suggestions respects the limit')]
    public function testTC47(): void
    {
        $alternatives = findAlternativeSchedules($this->fleet(), $this->start, $this->end, [], 'all', 2);
        $this->assertCount(2, $alternatives);
    }
}
