<?php
/**
 * SMTP Mailer Configuration Template.
 *
 * [US-01a] [US-04] [US-18a] [US-24b] Transactional email configuration.
 * Copy this file to includes/mail-config.php and fill in your credentials.
 * includes/mail-config.php is gitignored; NEVER commit real passwords.
 *
 * Gmail: enable 2-Step Verification -> https://myaccount.google.com/apppasswords
 * -> generate a 16-character App Password and paste it into 'password'.
 */
return [
    'enabled'    => false,                 // true to send real SMTP email; false shows demo links in UI
    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'encryption' => 'tls',                 // 'tls' (587) or 'ssl' (465)
    'username'   => 'your.account@gmail.com',
    'password'   => 'xxxx xxxx xxxx xxxx', // Gmail App Password (not your regular Gmail password)
    'from_email' => 'your.account@gmail.com',
    'from_name'  => 'ECAR London',
    // Base application URL used in email links; leave '' to auto-detect from the current request.
    'base_url'   => '',
];
