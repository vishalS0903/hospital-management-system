<!DOCTYPE html>
<html lang="en" data-bs-theme="light" id="htmlRoot">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo defined('BASE_URL') ? BASE_URL : ''; ?>/assets/css/style.css">
    <script>
        // Apply dark mode before paint to avoid flash
        (function() {
            const mode = localStorage.getItem('hms_theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', mode);
        })();
    </script>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark shadow-sm mb-4" style="background: linear-gradient(135deg, #1a237e 0%, #1565c0 100%);">
  <div class="container-fluid px-4">
    <a class="navbar-brand fw-bold fs-5" href="<?php echo defined('BASE_URL') ? BASE_URL : ''; ?>/">
      <i class="fas fa-hospital-alt me-2"></i>HMS Portal
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <?php if (isset($_SESSION['user_id'])): ?>

      <!-- Role-based Nav Links -->
      <ul class="navbar-nav me-auto">
        <?php if ($_SESSION['role'] === 'superadmin'): ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/superadmin/dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/superadmin/users.php"><i class="fas fa-users me-1"></i>Users</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/superadmin/departments.php"><i class="fas fa-building me-1"></i>Departments</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/superadmin/inventory.php"><i class="fas fa-pills me-1"></i>Inventory</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/superadmin/reports.php"><i class="fas fa-chart-bar me-1"></i>Reports</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/superadmin/audit_logs.php"><i class="fas fa-history me-1"></i>Audit Logs</a></li>
        <?php elseif ($_SESSION['role'] === 'doctor'): ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/doctor/dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/doctor/appointments.php"><i class="fas fa-calendar-check me-1"></i>Appointments</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/doctor/prescriptions.php"><i class="fas fa-prescription me-1"></i>Prescriptions</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/doctor/lab_requests.php"><i class="fas fa-flask me-1"></i>Lab Requests</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/doctor/schedule.php"><i class="fas fa-clock me-1"></i>My Schedule</a></li>
        <?php elseif ($_SESSION['role'] === 'patient'): ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/patient/dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/patient/book_appointment.php"><i class="fas fa-calendar-plus me-1"></i>Book Appointment</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/patient/appointments.php"><i class="fas fa-list-alt me-1"></i>My Appointments</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/patient/bills.php"><i class="fas fa-file-invoice-dollar me-1"></i>My Bills</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/patient/documents.php"><i class="fas fa-folder-open me-1"></i>Documents</a></li>
        <?php elseif ($_SESSION['role'] === 'receptionist'): ?>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/receptionist/dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/receptionist/appointments.php"><i class="fas fa-calendar-alt me-1"></i>Appointments</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/receptionist/queue.php"><i class="fas fa-stream me-1"></i>Queue</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/receptionist/beds.php"><i class="fas fa-bed me-1"></i>Beds</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/receptionist/billing.php"><i class="fas fa-receipt me-1"></i>Billing</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/receptionist/visitors.php"><i class="fas fa-user-friends me-1"></i>Visitors</a></li>
          <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>/receptionist/patients.php"><i class="fas fa-users me-1"></i>Patients</a></li>
        <?php endif; ?>
      </ul>

      <!-- Right-side: Notifications + Dark Mode + Logout -->
      <ul class="navbar-nav ms-auto align-items-center gap-2">

        <!-- Notification Bell -->
        <?php
        $conn_notif = getDB();
        $notif_count = get_unread_count($conn_notif, $_SESSION['user_id']);
        $notifications = get_unread_notifications($conn_notif, $_SESSION['user_id']);
        ?>
        <li class="nav-item dropdown">
          <a class="nav-link position-relative" href="#" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fas fa-bell fa-lg"></i>
            <?php if ($notif_count > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">
              <?php echo $notif_count; ?>
            </span>
            <?php endif; ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 p-2" style="min-width:320px; max-height:400px; overflow-y:auto;" aria-labelledby="notifDropdown">
            <li class="px-3 py-2 d-flex justify-content-between align-items-center border-bottom mb-1">
                <span class="fw-bold">Notifications</span>
                <?php if ($notif_count > 0): ?>
                <a href="<?php echo BASE_URL; ?>/mark_notifications_read.php" class="text-decoration-none small text-primary">Mark all read</a>
                <?php endif; ?>
            </li>
            <?php if (empty($notifications)): ?>
              <li class="text-center text-muted py-3 small"><i class="fas fa-check-circle text-success me-2"></i>All caught up!</li>
            <?php else: ?>
              <?php foreach ($notifications as $n): ?>
              <li>
                <a class="dropdown-item py-2 px-3 rounded-3 mb-1" href="<?php echo BASE_URL; ?>/mark_notifications_read.php?id=<?php echo $n['id']; ?>">
                  <div class="fw-bold small"><?php echo htmlspecialchars($n['title']); ?></div>
                  <div class="text-muted" style="font-size:0.78rem;"><?php echo htmlspecialchars($n['message']); ?></div>
                  <div class="text-muted" style="font-size:0.7rem;"><?php echo date('M d, h:i A', strtotime($n['created_at'])); ?></div>
                </a>
              </li>
              <?php endforeach; ?>
            <?php endif; ?>
          </ul>
        </li>

        <!-- Dark Mode Toggle -->
        <li class="nav-item">
          <button class="btn btn-sm btn-outline-light rounded-pill px-3" id="darkModeToggle" title="Toggle Dark Mode">
            <i class="fas fa-moon" id="darkModeIcon"></i>
          </button>
        </li>

        <!-- User info + logout -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
            <div class="rounded-circle bg-white text-primary d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width:34px;height:34px;font-size:0.9rem;">
              <?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?>
            </div>
            <span class="d-none d-lg-inline"><?php echo htmlspecialchars($_SESSION['name']); ?></span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 p-2">
            <li><span class="dropdown-item-text text-muted small"><?php echo ucfirst($_SESSION['role']); ?></span></li>
            <li><hr class="dropdown-divider my-1"></li>
            <li><a class="dropdown-item rounded-3" href="<?php echo BASE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt me-2 text-danger"></i>Logout</a></li>
          </ul>
        </li>
      </ul>

      <?php else: ?>
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link text-white" href="<?php echo defined('BASE_URL') ? BASE_URL : ''; ?>/login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a>
        </li>
      </ul>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container-fluid px-4 main-content">
