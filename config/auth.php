<?php
declare(strict_types=1);

if(session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() : bool
{
    return isset($_SESSION['user_id']);
}

function requiredLogin() : void 
{
    if(!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() : void 
{
    requiredLogin();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Access denied. Admin permission required.');
    }
}

function e(string $value) : string 
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string 
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool 
{
    return is_string($token)
    && isset($_SESSION['csrf_token'])
    && hash_equals($_SESSION['csrf_token'], $token);
}