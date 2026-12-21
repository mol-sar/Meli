<?php
require_once __DIR__. '/config/auth.php';

$_SESSION = [];

session_destroy();

header('Location: login.php?logout=success');
exit;