<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-77 -> TC-80: Giảm 15% cho MỌI đơn đặt online (US-11b AC2), không giảm cho Call Centre.
 * Hàm được test: isEligibleForFirstOnlineBookingDiscount() trong includes/DataFunction.php
 */
final class OnlineDiscountTest extends TestCase
{
    private array $car = ['id' => 'test-car', 'grossPrice' => 10.00];

    #[TestDox('TC-77: Online booking by a customer with previous online bookings still gets 15% off')]
    public function testTC77(): void
    {
        // Khách đã có đơn online CONFIRMED trước đó -> vẫn được giảm (không còn luật "lần đầu")
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec("CREATE TABLE bookings (user_id INT, user_email TEXT, status TEXT)");
        $pdo->exec("INSERT INTO bookings VALUES (7, 'a@b.com', 'CONFIRMED'), (7, 'a@b.com', 'COMPLETED')");

        $this->assertTrue(isEligibleForFirstOnlineBookingDiscount($pdo, ['id' => 7, 'email' => 'a@b.com'], false));
    }

    #[TestDox('TC-78: Online booking by a guest / first-time customer gets 15% off')]
    public function testTC78(): void
    {
        $this->assertTrue(isEligibleForFirstOnlineBookingDiscount(null, null, false));
        $this->assertTrue(isEligibleForFirstOnlineBookingDiscount(null, ['id' => 1, 'email' => 'x@y.com'], false));
    }

    #[TestDox('TC-79: Call Centre booking gets no online discount')]
    public function testTC79(): void
    {
        $this->assertFalse(isEligibleForFirstOnlineBookingDiscount(null, ['id' => 7, 'email' => 'a@b.com'], true));
    }

    #[TestDox('TC-80: Repeat online booking is priced with 15% off the Net amount')]
    public function testTC80(): void
    {
        $apply = isEligibleForFirstOnlineBookingDiscount(null, ['id' => 7], false);
        $p = calculateRentalPrice($this->car, 4, false, false, $apply);

        $this->assertEqualsWithDelta(40.00, $p['subtotal'], 0.001);
        $this->assertEqualsWithDelta(6.00, $p['discount'], 0.001);
        $this->assertEqualsWithDelta(40.80, $p['totalPayable'], 0.001);
    }
}
