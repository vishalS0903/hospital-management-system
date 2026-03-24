<?php
session_start();
session_unset();
session_destroy();
include_once 'config/db.php';
header("Location: " . BASE_URL . "/login.php");
exit();
?>
