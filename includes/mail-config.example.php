<?php
/**
 * Cấu hình SMTP gửi email thật (US-01a, US-04, US-18a, US-24b).
 * Copy file này thành includes/mail-config.php rồi điền thông tin.
 * includes/mail-config.php đã được .gitignore, KHÔNG commit mật khẩu.
 *
 * Gmail: bật xác minh 2 bước -> https://myaccount.google.com/apppasswords
 * -> tạo App Password (16 ký tự) và dán vào 'password'.
 */
return [
    'enabled'    => false,               // true để gửi email thật; false = hiện link demo trên màn hình
    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'encryption' => 'tls',               // 'tls' (587) hoặc 'ssl' (465)
    'username'   => 'your.account@gmail.com',
    'password'   => 'xxxx xxxx xxxx xxxx', // Gmail App Password, không phải mật khẩu Gmail thường
    'from_email' => 'your.account@gmail.com',
    'from_name'  => 'ECAR London',
    // URL gốc của app dùng trong link email. Để '' thì tự lấy theo request hiện tại.
    'base_url'   => '',
];
