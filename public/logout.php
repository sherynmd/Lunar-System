<?php
session_start();

// Remove client session
unset($_SESSION['user_id']);
unset($_SESSION['username']);
unset($_SESSION['role']);

// Destroy remaining session data
$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;
?>