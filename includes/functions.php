<?php
session_start();

function check_login() {
    if (!isset($_SESSION['user_id'])) {
        redirect("/login.php");
    }
}

function check_role($allowed_roles) {
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowed_roles)) {
        http_response_code(403);
        echo "<!DOCTYPE html><html><head><title>Access Denied</title><link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'></head><body class='bg-light d-flex align-items-center justify-content-center' style='min-height:100vh'><div class='text-center'><div class='display-1 text-danger'><i class='fas fa-shield-alt'></i></div><h2 class='mt-3 fw-bold'>Access Denied</h2><p class='text-muted'>You do not have permission to view this page.</p><a href='javascript:history.back()' class='btn btn-primary rounded-pill px-4'>Go Back</a></div><link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'></body></html>";
        exit();
    }
}

function sanitize_input($data) {
    if ($data === null) return '';
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function redirect($url) {
    if (strpos($url, '/') === 0) {
        $url = BASE_URL . $url;
    }
    header("Location: $url");
    exit();
}

function log_audit($conn, $action, $details = '') {
    $user_id = $_SESSION['user_id'] ?? null;
    $user_name = $_SESSION['name'] ?? 'System';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    if ($user_id !== null) {
        $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, user_name, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $user_id, $user_name, $action, $details, $ip);
        $stmt->execute();
    }
}

function add_notification($conn, $user_id, $title, $message) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $title, $message);
    $stmt->execute();
}

function get_unread_notifications($conn, $user_id) {
    $result = $conn->query("SELECT * FROM notifications WHERE user_id = $user_id AND is_read = 0 ORDER BY created_at DESC LIMIT 10");
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function get_unread_count($conn, $user_id) {
    $result = $conn->query("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = $user_id AND is_read = 0");
    $row = $result->fetch_assoc();
    return $row['cnt'] ?? 0;
}

function format_currency($amount) {
    return '₹' . number_format($amount, 2);
}

function get_status_badge($status) {
    $badges = [
        'pending'    => 'bg-warning text-dark',
        'confirmed'  => 'bg-success',
        'completed'  => 'bg-info text-dark',
        'cancelled'  => 'bg-danger',
        'paid'       => 'bg-success',
        'approved'   => 'bg-success',
        'rejected'   => 'bg-danger',
        'available'  => 'bg-success',
        'occupied'   => 'bg-danger',
        'maintenance'=> 'bg-warning text-dark',
        'waiting'    => 'bg-warning text-dark',
        'serving'    => 'bg-primary',
        'done'       => 'bg-secondary',
        'processing' => 'bg-info text-dark',
    ];
    $class = $badges[$status] ?? 'bg-secondary';
    return "<span class='badge rounded-pill $class px-3 py-2'>" . ucfirst($status) . "</span>";
}
?>
