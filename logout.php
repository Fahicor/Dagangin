<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

require_auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
}

// Hapus data session dan cookie session.
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]
    );
}

session_destroy();

redirect('login.php?logout=1');
