<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-96: US-01c AC4 "Raw card number and CVV are not persisted".
 * Card numbers are persisted in controllers (login.php, my-profile.php) without a dedicated helper,
 * so this test scans source code to verify INSERT/UPDATE on users.card_number does not accept raw card numbers.
 *
 * NOTE: Intentionally FAILS in the MVP — card numbers are currently stored in plaintext (accepted risk).
 * Kept failing to document that AC4 is not yet satisfied.
 */
final class CardStorageTest extends TestCase
{
    #[TestDox('TC-96: Raw card number is not written to the database (US-01c AC4)')]
    public function testTC96(): void
    {
        $root = dirname(__DIR__, 2);
        // Variables holding raw card numbers from form input.
        $rawCardVar = '\$(cardNumberValue|cardNumberClean|formData\[\'card_number\'\]|_POST\[\'card_number\'\])';
        $offenders = [];

        foreach (['login.php', 'my-profile.php'] as $file) {
            $src = (string)file_get_contents($root . '/' . $file);
            // Match INSERT/UPDATE touching card_number followed by ->execute([...]) passing a raw card variable
            // without crossing into the next prepare( call.
            preg_match_all('/(INSERT INTO users|UPDATE users SET)[^\'"]*?card_number(?:(?!prepare\().)*?->execute\(\[(.*?)\]\);/s', $src, $m);
            foreach ($m[2] as $args) {
                if (preg_match('/' . $rawCardVar . '/', $args, $hit)) {
                    $offenders[] = $file . ' passes ' . $hit[0];
                }
            }
        }

        $this->assertSame([], $offenders, 'Raw card number is persisted: ' . implode('; ', $offenders));
    }
}
