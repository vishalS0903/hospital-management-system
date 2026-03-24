<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) {
    redirect("/{$_SESSION['role']}/dashboard.php");
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getDB();
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            redirect("/{$user['role']}/dashboard.php");
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "User not found. Check your email.";
    }
}
?>

<?php require_once 'includes/header.php'; ?>

<style>
/* Modern Login UI */
.login-container {
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    min-height: 80vh;
    display: flex;
    align-items: center;
    border-radius: 1.5rem;
    box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    margin: 2rem auto;
    overflow: hidden;
}
.login-image {
    background: url('https://images.unsplash.com/photo-1551076805-e1869033e561?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80') center center / cover no-repeat;
    height: 100%;
    min-height: 600px;
    position: relative;
}
.login-overlay {
    background: linear-gradient(135deg, rgba(13,110,253,0.85) 0%, rgba(13,202,240,0.85) 100%);
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 3rem;
    color: white;
}
.login-form-wrapper {
    padding: 4rem 3rem;
    background: white;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.form-control:focus {
    box-shadow: none;
    border-color: #0dcaf0;
}
.form-floating > label {
    color: #6c757d;
}
</style>

<div class="container">
    <div class="row login-container g-0">
        <!-- Image Side -->
        <div class="col-lg-6 d-none d-lg-block login-image">
            <div class="login-overlay">
                <h2 class="display-5 fw-bold mb-4">Welcome Back</h2>
                <p class="fs-5 mb-0">Sign in to your account to securely access your dashboard, manage appointments, and stay connected with Hope Hospital.</p>
                <div class="mt-5">
                    <ul class="list-unstyled">
                        <li class="mb-3"><i class="fas fa-check-circle me-2 text-info"></i> Secure & Encrypted</li>
                        <li class="mb-3"><i class="fas fa-check-circle me-2 text-info"></i> Fast Access</li>
                        <li class="mb-3"><i class="fas fa-check-circle me-2 text-info"></i> 24/7 Availability</li>
                    </ul>
                </div>
            </div>
        </div>
        <!-- Form Side -->
        <div class="col-lg-6">
            <div class="login-form-wrapper">
                <div class="text-center mb-5">
                    <div class="rounded-circle bg-primary bg-gradient text-white d-inline-flex align-items-center justify-content-center mb-3 shadow" style="width: 70px; height: 70px; font-size: 30px;">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <h3 class="fw-bold text-dark">Account Login</h3>
                    <p class="text-muted">Enter your details to proceed.</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger shadow-sm border-0 border-start border-danger border-4 alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST">
                    <div class="form-floating mb-4 shadow-sm">
                        <input class="form-control rounded-3" id="inputEmail" type="email" name="email" placeholder="name@example.com" required />
                        <label for="inputEmail"><i class="fas fa-envelope me-2"></i>Email address</label>
                    </div>
                    <div class="form-floating mb-4 shadow-sm">
                        <input class="form-control rounded-3" id="inputPassword" type="password" name="password" placeholder="Password" required />
                        <label for="inputPassword"><i class="fas fa-lock me-2"></i>Password</label>
                    </div>
                    
                    <div class="d-grid gap-2 mt-5">
                        <button class="btn btn-primary btn-lg rounded-pill shadow-sm fw-bold" type="submit">
                            Secure Login <i class="fas fa-sign-in-alt ms-2"></i>
                        </button>
                    </div>
                    
                    <!-- Demo credentials -->
                    <div class="mt-5 p-4 rounded-4 bg-light border-start border-info border-4" style="font-size: 0.9rem;">
                        <p class="mb-2 fw-bold text-dark"><i class="fas fa-info-circle text-info me-2"></i>Demo Credentials (password: password)</p>
                        <div class="row g-2 text-muted">
                            <div class="col-6"><strong>Superadmin:</strong><br>admin@hospital.com</div>
                            <div class="col-6"><strong>Doctor:</strong><br>doctor@hospital.com</div>
                            <div class="col-6"><strong>Patient:</strong><br>patient@hospital.com</div>
                            <div class="col-6"><strong>Receptionist:</strong><br>receptionist@hospital.com</div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
