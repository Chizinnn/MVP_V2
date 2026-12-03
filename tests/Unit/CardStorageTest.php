<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-96: US-01c AC4 "Raw card number and CVV are not persisted".
 * Số thẻ được lưu ở các controller (login.php, my-profile.php), không qua hàm riêng,
 * nên test quét mã nguồn: câu lệnh ghi vào users.card_number không được nhận số thẻ thô từ form.
 *
 * LƯU Ý: Test này CỐ Ý FAIL ở bản MVP - số thẻ đang lưu dạng plaintext (rủi ro đã chấp nhận).
 * Giữ test fail để ghi nhận AC4 chưa đạt.
 */
final class CardStorageTest extends TestCase
{
    #[TestDox('TC-96: Raw card number is not written to the database (US-01c AC4)')]
    public function testTC96(): void
    {
        $root = dirname(__DIR__, 2);
        // Các biến chứa số thẻ thô lấy từ form
        $rawCardVar = '\$(cardNumberValue|cardNumberClean|formData\[\'card_number\'\]|_POST\[\'card_number\'\])';
        $offenders = [];

        foreach (['login.php', 'my-profile.php'] as $file) {
            $src = (string)file_get_contents($root . '/' . $file);
            // Câu INSERT/UPDATE có cột card_number, rồi ->execute([...]) truyền biến số thẻ thô
            // (không vượt qua prepare( kế tiếp, để mỗi câu SQL ghép đúng với execute của nó)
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
