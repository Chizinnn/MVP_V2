<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-01 -> TC-22: Password strength, Date of Birth, customer profile, and age eligibility.
 * Functions under test live in includes/DataFunction.php.
 */
final class AccountValidationTest extends TestCase
{
    // Complete sample customer profile (used by TC-12 -> TC-15, TC-20, TC-21).
    private function user(array $override = []): array
    {
        return array_merge([
            'full_name' => 'Oliver Bennett',
            'email'     => 'demo@ecar.co.uk',
            'phone'     => '+44 7700 900123',
            'address'   => '221B Baker Street, London',
            'dob'       => '1995-05-15',
        ], $override);
    }

    // ---------- Password: getPasswordValidationError() ----------

    #[TestDox('TC-01: Password shorter than 8 characters is rejected')]
    public function testTC01(): void
    {
        $this->assertSame('Password must be at least 8 characters long.', getPasswordValidationError('Abc12!x'));
    }

    #[TestDox('TC-02: Password of exactly 8 characters meeting all rules is accepted')]
    public function testTC02(): void
    {
        $this->assertSame('', getPasswordValidationError('Abcd123!'));
    }

    #[TestDox('TC-03: Password without an uppercase letter is rejected')]
    public function testTC03(): void
    {
        $this->assertSame('Password must contain at least one uppercase letter.', getPasswordValidationError('password1!'));
    }

    #[TestDox('TC-04: Password without a number is rejected')]
    public function testTC04(): void
    {
        $this->assertSame('Password must contain at least one number.', getPasswordValidationError('Password!'));
    }

    #[TestDox('TC-05: Password without a special character is rejected')]
    public function testTC05(): void
    {
        $this->assertSame('Password must contain at least one special character.', getPasswordValidationError('Password1'));
    }

    #[TestDox('TC-06: Strong password is accepted')]
    public function testTC06(): void
    {
        $this->assertSame('', getPasswordValidationError('Password123!'));
    }

    // ---------- Date of Birth: normalizeDobToIso() ----------

    #[TestDox('TC-07: UK date format DD/MM/YYYY is converted to ISO')]
    public function testTC07(): void
    {
        $this->assertSame('1995-05-15', normalizeDobToIso('15/05/1995'));
    }

    #[TestDox('TC-08: ISO date format YYYY-MM-DD is accepted')]
    public function testTC08(): void
    {
        $this->assertSame('1995-05-15', normalizeDobToIso('1995-05-15'));
    }

    #[TestDox('TC-09: Impossible calendar date is rejected')]
    public function testTC09(): void
    {
        $this->assertSame('', normalizeDobToIso('31/02/2000'));
    }

    #[TestDox('TC-10: Date of birth in the future is rejected')]
    public function testTC10(): void
    {
        $nextYear = date('Y-m-d', strtotime('+1 year'));
        $this->assertSame('', normalizeDobToIso($nextYear));
    }

    #[TestDox('TC-11: Non-date text is rejected')]
    public function testTC11(): void
    {
        $this->assertSame('', normalizeDobToIso('abc'));
    }

    // ---------- Profile: isUserProfileComplete() ----------

    #[TestDox('TC-12: Profile with name, email, phone, address and DoB is complete')]
    public function testTC12(): void
    {
        $this->assertTrue(isUserProfileComplete($this->user()));
    }

    #[TestDox('TC-13: Phone containing only spaces counts as missing')]
    public function testTC13(): void
    {
        $this->assertFalse(isUserProfileComplete($this->user(['phone' => '   '])));
    }

    #[TestDox('TC-14: Missing address makes profile incomplete')]
    public function testTC14(): void
    {
        $this->assertFalse(isUserProfileComplete($this->user(['address' => ''])));
    }

    #[TestDox('TC-15: No signed-in user (null) is not a complete profile')]
    public function testTC15(): void
    {
        $this->assertFalse(isUserProfileComplete(null));
    }

    // ---------- Password policy reused for reset / temporary password change ----------

    #[TestDox('TC-16: New reset password must follow the registration rules')]
    public function testTC16(): void
    {
        $this->assertSame('Password must contain at least one uppercase letter.', getPasswordValidationError('newpass1!'));
    }

    #[TestDox('TC-17: Changed default password must follow the password rules')]
    public function testTC17(): void
    {
        $this->assertSame('Password must contain at least one special character.', getPasswordValidationError('Temp1234'));
    }

    // ---------- Age eligibility: isAtLeast17() / canProceedToSelfDrivePayment() ----------

    #[TestDox('TC-18: Customer turning 17 today is allowed')]
    public function testTC18(): void
    {
        $this->assertTrue(isAtLeast17(date('Y-m-d', strtotime('-17 years'))));
    }

    #[TestDox('TC-19: Customer one day short of 17 is not allowed')]
    public function testTC19(): void
    {
        $this->assertFalse(isAtLeast17(date('Y-m-d', strtotime('-17 years +1 day'))));
    }

    #[TestDox('TC-20: Customer under 17 cannot book Hire without Driver')]
    public function testTC20(): void
    {
        $under17 = $this->user(['dob' => date('Y-m-d', strtotime('-16 years'))]);
        $this->assertFalse(canProceedToSelfDrivePayment($under17, 'self_drive'));
    }

    #[TestDox('TC-21: Customer under 17 can still book Hire with Driver')]
    public function testTC21(): void
    {
        $under17 = $this->user(['dob' => date('Y-m-d', strtotime('-16 years'))]);
        $this->assertTrue(canProceedToSelfDrivePayment($under17, 'chauffeur'));
    }

    #[TestDox('TC-22: Empty date of birth fails the age check')]
    public function testTC22(): void
    {
        $this->assertFalse(isAtLeast17(''));
    }
}
