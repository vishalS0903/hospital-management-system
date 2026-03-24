<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
check_login();

$conn = getDB();
$user_id = $_SESSION['user_id'];

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $id AND user_id = $user_id");
} else {
    // Mark all as read
    $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $user_id");
}

header("Location: " . ($_SERVER['HTTP_REFERER'] ?? BASE_URL . '/'));
exit();
?>
