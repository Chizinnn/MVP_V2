<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-61 -> TC-70: Kiểm tra thông tin thẻ trước khi thanh toán (US-17a AC2).
 * Hàm được test nằm trong includes/DataFunction.php
 */
final class CardPaymentTest extends TestCase
{
    // Ngày hết hạn luôn ở tương lai để test không phụ thuộc ngày chạy
    private string $futureExpiry;

    protected function setUp(): void
    {
        $this->futureExpiry = date('m/y', strtotime('+2 years'));
    }

    #[TestDox('TC-61: Valid VISA card is accepted')]
    public function testTC61(): void
    {
        $r = validateCardPayment('4242 4242 4242 4242', $this->futureExpiry, '123');

        $this->assertTrue($r['valid']);
        $this->assertSame('visa', $r['brand']);
        $this->assertSame('4242', $r['last4']);
    }

    #[TestDox('TC-62: Valid Mastercard is accepted')]
    public function testTC62(): void
    {
        $r = validateCardPayment('5555555555554444', $this->futureExpiry, '123');

        $this->assertTrue($r['valid']);
        $this->assertSame('Mastercard', $r['brandLabel']);
    }

    #[TestDox('TC-63: Valid American Express card needs a 4-digit CVV')]
    public function testTC63(): void
    {
        $this->assertTrue(validateCardPayment('3782 822463 10005', $this->futureExpiry, '1234')['valid']);

        $r = validateCardPayment('378282246310005', $this->futureExpiry, '123');
        $this->assertFalse($r['valid']);
        $this->assertArrayHasKey('card_cvv', $r['errors']);
    }

    #[TestDox('TC-64: Card brand other than VISA, Mastercard or Amex is rejected')]
    public function testTC64(): void
    {
        // Discover card (hợp lệ theo Luhn nhưng không được chấp nhận)
        $r = validateCardPayment('6011111111111117', $this->futureExpiry, '123');

        $this->assertFalse($r['valid']);
        $this->assertSame('We only accept VISA, Mastercard and American Express.', $r['errors']['card_number']);
    }

    #[TestDox('TC-65: Card number failing the Luhn check is rejected')]
    public function testTC65(): void
    {
        $r = validateCardPayment('4242424242424241', $this->futureExpiry, '123');

        $this->assertFalse($r['valid']);
        $this->assertSame('Card number is not valid.', $r['errors']['card_number']);
    }

    #[TestDox('TC-66: Empty card number is rejected')]
    public function testTC66(): void
    {
        $r = validateCardPayment('', $this->futureExpiry, '123');

        $this->assertFalse($r['valid']);
        $this->assertArrayHasKey('card_number', $r['errors']);
    }

    #[TestDox('TC-67: Expired card is rejected')]
    public function testTC67(): void
    {
        $r = validateCardPayment('4242424242424242', '01/20', '123');

        $this->assertFalse($r['valid']);
        $this->assertSame('This card has expired.', $r['errors']['card_expiry']);
    }

    #[TestDox('TC-68: Card expiring this month is still valid')]
    public function testTC68(): void
    {
        $r = validateCardPayment('4242424242424242', date('m/y'), '123');

        $this->assertTrue($r['valid']);
    }

    #[TestDox('TC-69: Invalid expiry format or month is rejected')]
    public function testTC69(): void
    {
        $this->assertArrayHasKey('card_expiry', validateCardPayment('4242424242424242', '13/30', '123')['errors']);
        $this->assertArrayHasKey('card_expiry', validateCardPayment('4242424242424242', '1230', '123')['errors']);
    }

    #[TestDox('TC-70: Demo decline card passes validation but is flagged for decline')]
    public function testTC70(): void
    {
        $r = validateCardPayment('4000 0000 0000 0002', $this->futureExpiry, '123');

        $this->assertTrue($r['valid']);
        $this->assertTrue($r['testDecline']);
        $this->assertFalse(validateCardPayment('4242424242424242', $this->futureExpiry, '123')['testDecline']);
    }
}
