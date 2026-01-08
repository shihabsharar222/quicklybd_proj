<?php
session_start();

unset($_SESSION['agent_logged_in']);
unset($_SESSION['agent_id']);
unset($_SESSION['agent_name']);

session_destroy();

header("Location: agent_login.php");
exit;
?>
