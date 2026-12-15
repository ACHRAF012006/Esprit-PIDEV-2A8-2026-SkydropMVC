<?php
// Copy this file to config/config.php (never committed) and change the values if your MySQL differs.
// XAMPP default: user root, empty password. The SKYDROP_DB_* environment variables override the values (used by GitHub).
return [
    'gemini_api_key' => getenv('GEMINI_API_KEY') ?: '',
    'host' => getenv('SKYDROP_DB_HOST') ?: '127.0.0.1',
    'name' => getenv('SKYDROP_DB_NAME') ?: 'skydrop_mvc',
    'user' => getenv('SKYDROP_DB_USER') ?: 'root',
    'pass' => getenv('SKYDROP_DB_PASS') ?: '',
    // Coupon email reminders (SMTP). Left empty, the emails are simulated: saved in coupon_reminders, not sent.
    // Gmail: host smtp.gmail.com, port 587, encryption tls, user = the Gmail address, pass = an "app password"
    // (Google account -> Security -> 2-Step Verification -> App passwords), never the normal password.
    'mail' => [
        'host'       => getenv('SKYDROP_SMTP_HOST') ?: '',
        'port'       => (int) (getenv('SKYDROP_SMTP_PORT') ?: 587),
        'encryption' => getenv('SKYDROP_SMTP_ENCRYPTION') ?: 'tls', // tls (port 587), ssl (port 465) or none
        'user'       => getenv('SKYDROP_SMTP_USER') ?: '',
        'pass'       => getenv('SKYDROP_SMTP_PASS') ?: '',
        'from'       => getenv('SKYDROP_SMTP_FROM') ?: '',          // sender address, usually the same as user
    ],
];
