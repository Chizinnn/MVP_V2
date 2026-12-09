<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-87 -> TC-95: Online self-cancellation ([US-21 AC1/AC2], [US-16 AC3]).
 * Functions under test: canSelfCancelBooking(), isBookingPickupPassed(), cancelBookingRecord().
 * cancelBookingRecord() runs against an in-memory SQLite database (no MySQL required).
 */
final class SelfCancellationTest extends TestCase
{
    private const PICKUP = '2027-01-10 10:00';

    private function now(string $when): int
    {
        return strtotime($when);
    }

    private function makeDb(string $status = 'CONFIRMED', string $pickupAt = self::PICKUP, string $paymentMethod = 'VISA •••• 1111'): PDO
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec("CREATE TABLE bookings (
            id INTEGER PRIMARY KEY, ref TEXT, user_id INT, user_email TEXT, car_id TEXT, type TEXT,
            service_title TEXT, pickup TEXT, dropoff TEXT, pickup_at TEXT, return_at TEXT, schedule TEXT,
            duration_label TEXT, vehicle_type TEXT, driver_name TEXT, driver_vehicle TEXT, payment_method TEXT,
            total_payable REAL, addons_json TEXT, passengers INT, status TEXT, status_label TEXT,
            locked_until TEXT, created_at TEXT)");
        $stmt = $pdo->prepare("INSERT INTO bookings (ref, user_id, user_email, pickup_at, return_at, payment_method, status, status_label)
                               VALUES ('PHC-TEST1', 5, 'c@x.com', ?, '2027-01-10 14:00', ?, ?, 'Confirmed & Allocated')");
        $stmt->execute([$pickupAt, $paymentMethod, $status]);
        return $pdo;
    }

    private function row(PDO $pdo): array
    {
        return $pdo->query("SELECT status, status_label FROM bookings WHERE ref = 'PHC-TEST1'")->fetch();
    }

    #[TestDox('TC-87: Cancel allowed when more than 24h before pick-up')]
    public function testTC87(): void
    {
        $r = canSelfCancelBooking(['status' => 'CONFIRMED', 'pickup_at' => self::PICKUP], $this->now('2027-01-08 10:00'));
        $this->assertTrue($r['allowed']);
    }

    #[TestDox('TC-88: Cancel allowed at exactly pick-up minus 24h (boundary)')]
    public function testTC88(): void
    {
        $r = canSelfCancelBooking(['status' => 'CONFIRMED', 'pickup_at' => self::PICKUP], $this->now('2027-01-09 10:00'));
        $this->assertTrue($r['allowed']);
    }

    #[TestDox('TC-89: Cancel refused within 24h of pick-up')]
    public function testTC89(): void
    {
        $r = canSelfCancelBooking(['status' => 'CONFIRMED', 'pickup_at' => self::PICKUP], $this->now('2027-01-09 10:01'));
        $this->assertFalse($r['allowed']);
        $this->assertSame('within_24h', $r['reason']);
    }

    #[TestDox('TC-90: Cancel refused once pick-up time has passed; booking is no longer upcoming')]
    public function testTC90(): void
    {
        $booking = ['status' => 'CONFIRMED', 'pickup_at' => self::PICKUP];
        $r = canSelfCancelBooking($booking, $this->now('2027-01-10 11:00'));
        $this->assertFalse($r['allowed']);
        $this->assertSame('pickup_passed', $r['reason']);
        $this->assertTrue(isBookingPickupPassed($booking, $this->now('2027-01-10 10:00')));
        $this->assertFalse(isBookingPickupPassed($booking, $this->now('2027-01-10 09:59')));
    }

    #[TestDox('TC-91: Server-side cancel inside the allowed window records "Booking Cancelled (Refunded)"')]
    public function testTC91(): void
    {
        $pdo = $this->makeDb();
        $this->assertTrue(cancelBookingRecord($pdo, 'PHC-TEST1', 5, $this->now('2027-01-08 10:00')));
        $this->assertSame(['status' => 'CANCELLED', 'status_label' => 'Booking Cancelled (Refunded)'], $this->row($pdo));
    }

    #[TestDox('TC-92: Server-side cancel within 24h is rejected and the booking stays confirmed')]
    public function testTC92(): void
    {
        $pdo = $this->makeDb();
        $this->assertFalse(cancelBookingRecord($pdo, 'PHC-TEST1', 5, $this->now('2027-01-09 20:00')));
        $this->assertSame('CONFIRMED', $this->row($pdo)['status']);
    }

    #[TestDox('TC-93: Server-side cancel after pick-up time is rejected')]
    public function testTC93(): void
    {
        $pdo = $this->makeDb();
        $this->assertFalse(cancelBookingRecord($pdo, 'PHC-TEST1', 5, $this->now('2027-01-11 10:00')));
        $this->assertSame('CONFIRMED', $this->row($pdo)['status']);
    }

    #[TestDox('TC-94: Call Centre booking can be cancelled online under the same 24h rule (no reason required)')]
    public function testTC94(): void
    {
        $pdo = $this->makeDb('CONFIRMED', self::PICKUP, 'Pay at Pickup');
        $this->assertTrue(cancelBookingRecord($pdo, 'PHC-TEST1', 5, $this->now('2027-01-08 10:00')));
        $this->assertSame('Booking Cancelled (Refunded)', $this->row($pdo)['status_label']);
    }

    #[TestDox('TC-95: Another customer cannot cancel the booking')]
    public function testTC95(): void
    {
        $pdo = $this->makeDb();
        $this->assertFalse(cancelBookingRecord($pdo, 'PHC-TEST1', 99, $this->now('2027-01-08 10:00')));
        $this->assertSame('CONFIRMED', $this->row($pdo)['status']);
    }
}
