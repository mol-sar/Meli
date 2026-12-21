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
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}