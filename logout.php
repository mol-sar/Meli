<?php
// File: logout.php
// Author: Sharifah Nur Farahin Binti Wan Bujang (106292)
declare(strict_types=1);

require_once __DIR__. '/config/auth.php';

if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if(!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid logout request.');
}

$_SESSION = [];

if(ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: login.php?logout=success');
exit;