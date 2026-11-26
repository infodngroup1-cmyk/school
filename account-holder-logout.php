<?php
session_start();

$holderKeys = [
    'holder_id',
    'holder_verified',
    'holder_school_id',
    'holder_school',
    'holder_logo',
    'holder_name',
    'holder_role',
    'holder_dashboard',
    'holder_code',
    'holder_phone',
    'holder_email',
    'holder_work_email',
    'holder_self_email',
    'holder_photo',
];

foreach ($holderKeys as $k) {
    unset($_SESSION[$k]);
}

if (empty($_SESSION)) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool)($params['secure'] ?? false),
            (bool)($params['httponly'] ?? true)
        );
    }
    session_destroy();
} else {
    session_regenerate_id(true);
}

header("Location: account-holder-login.php");
exit;