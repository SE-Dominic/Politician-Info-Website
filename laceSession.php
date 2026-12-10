<?php

function startLaceSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    foreach ([
        'session.use_cookies' => '1',
        'session.use_only_cookies' => '1',
        'session.use_strict_mode' => '1',
    ] as $setting => $value) {
        if (ini_set($setting, $value) === false) {
            throw new RuntimeException('Unable to configure secure session settings.');
        }
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => filter_var($_SERVER['HTTPS'] ?? false, FILTER_VALIDATE_BOOLEAN),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        throw new RuntimeException('Unable to start the session.');
    }
}
