<?php
session_start();

$timeout = 1800; // 30 minutes

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit;
}

// handle session timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
    session_unset();
    session_destroy();
    header("Location: admin_login.php?timeout=1");
    exit;
}
$_SESSION['last_activity'] = time(); // update last activity

function require_superadmin() {
    if ($_SESSION['admin_role'] !== 'superadmin') {
        header("Location: admin_panel.php?error=unauthorized");
        exit;
    }
}
?>

<?php require 'admin_auth.php'; ?>

<?php 
require 'admin_auth.php';
require_superadmin();
?>
