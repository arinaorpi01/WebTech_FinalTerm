<?php
define('AUTH_PAGE', true);
require __DIR__ . '/dashboard.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Use the Log out button to sign out.');
}
csrf_check();
$_SESSION = [];
setcookie(session_name(), '', ['expires' => 1] + $cookieOptions);
session_destroy();
redirect('dashboard.php?page=home');
