<?php
session_start();
require 'db.php';

if(isset($_SESSION['agent_id'])){
    $aid = intval($_SESSION['agent_id']);
    // set agent offline
    $conn->query("UPDATE delivery_agents SET is_online = 0 WHERE id = $aid");
}

unset($_SESSION['agent_id']);
unset($_SESSION['agent_name']);
session_destroy();
header("Location: delivery_agent_login.php");
exit;
?>