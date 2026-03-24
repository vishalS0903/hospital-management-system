<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// If already logged in, show a dashboard button instead of login
$is_logged_in = isset($_SESSION['user_id']);
$dashboard_url = $is_logged_in ? BASE_URL . '/' . $_SESSION['role'] . '/dashboard.php' : BASE_URL . '/login.php';
$btn_text = $is_logged_in ? 'Go to Dashboard' : 'Book an Appointment';

// Fetch doctors
$conn = getDB();
$doctors_query = "SELECT u.name, d.specialization, d.department FROM users u JOIN doctors d ON u.id = d.user_id WHERE u.role = 'doctor' LIMIT 4";
$doctors_result = $conn->query($doctors_query);

require_once 'includes/header.php'; 
?>

<!-- Hero Section -->
<div class="px-5 py-5 mb-5 text-white shadow-lg hero-banner" style="background: linear-gradient(135deg, #0f2027 0%, #203a43 50%, #2c5364 100%); position: relative; overflow: hidden; border-radius: 0 0 2rem 2rem;">
    <div class="container py-5 position-relative" style="z-index: 2;">
        <div class="row align-items-center">
            <div class="col-lg-7 text-center text-lg-start">
                <span class="badge bg-info text-dark mb-3 px-3 py-2 fw-semibold rounded-pill pulse-badge">We are open 24/7</span>
                <h1 class="display-3 fw-bold mb-3 lh-sm"><i class="fas fa-heartbeat text-danger me-2 heartbeat-icon"></i>Caring For Your <span class="text-info">Health</span></h1>
                <p class="fs-5 mb-4 opacity-75">Providing world-class healthcare with state-of-the-art facilities and a compassionate team of experts dedicated to your well-being. Your health is our top priority.</p>
                <a class="btn btn-info btn-lg text-dark fw-bold px-5 py-3 rounded-pill shadow-lg hover-scale" href="<?php echo $dashboard_url; ?>" role="button">
                    <?php echo $btn_text; ?> <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
            <div class="col-lg-5 d-none d-lg-block text-center text-lg-end relative">
                <!-- Abstract hero image/shape -->
                <div class="position-relative d-inline-block p-4 mt-3">
                    <img src="https://images.unsplash.com/photo-1579684385127-1ef15d508118?ixlib=rb-4.0.3&auto=format&fit=crop&w=600&q=80" alt="Doctors" class="img-fluid rounded-circle shadow-lg hero-img" style="width: 350px; height: 350px; object-fit: cover; border: 8px solid rgba(255,255,255,0.1);">
                </div>
            </div>
        </div>
    </div>
    <!-- Decorative Circle -->
    <div style="position: absolute; top: -100px; right: -50px; width: 400px; height: 400px; background: rgba(255,255,255,0.05); border-radius: 50%;"></div>
    <div style="position: absolute; bottom: -50px; left: -100px; width: 300px; height: 300px; background: rgba(0, 200, 255, 0.05); border-radius: 50%;"></div>
</div>

<!-- About Section -->
<div class="container my-5 pt-3">
    <div class="row align-items-center mb-5 gx-5">
        <div class="col-lg-6 mb-4 mb-lg-0">
            <div class="position-relative">
                <img src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Hospital Building" class="img-fluid rounded-4 shadow-lg w-100" style="object-fit: cover; height: 400px;">
                <div class="position-absolute bottom-0 end-0 bg-white p-4 m-3 rounded-3 shadow text-center">
                    <h3 class="fw-bold text-primary mb-0">20+</h3>
                    <p class="text-muted mb-0 small fw-bold">Years of Excellence</p>
                </div>
            </div>
        </div>
        <div class="col-lg-6 ps-lg-5">
            <h6 class="text-info fw-bold text-uppercase tracking-wider mb-2">About Our Hospital</h6>
            <h2 class="fw-bold text-dark mb-4 display-6">Compassionate Care, Advanced Medicine</h2>
            <p class="text-secondary fs-6 lh-lg mb-4">At Hope Hospital, we believe in patient-first healthcare. Equipped with modern medical technology and a dedicated staff, we've been proudly serving the community for over two decades. Our mission is to provide affordable, accessible, and high-quality medical services to everyone in a welcoming environment.</p>
            <div class="row g-3">
                <div class="col-sm-6">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white p-2 rounded-circle me-3">
                            <i class="fas fa-check"></i>
                        </div>
                        <span class="fw-semibold text-dark">24/7 Emergency</span>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white p-2 rounded-circle me-3">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <span class="fw-semibold text-dark">Expert Doctors</span>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white p-2 rounded-circle me-3">
                            <i class="fas fa-flask"></i>
                        </div>
                        <span class="fw-semibold text-dark">Modern Labs</span>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white p-2 rounded-circle me-3">
                            <i class="fas fa-bed"></i>
                        </div>
                        <span class="fw-semibold text-dark">Top Amenities</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Services Section -->
    <div class="py-5 text-center mt-4">
        <h6 class="text-info fw-bold text-uppercase tracking-wider mb-2">Departments</h6>
        <h2 class="fw-bold text-dark mb-5 display-6">Our Medical Services</h2>
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="card h-100 border-0 shadow-sm service-card p-4 rounded-4 position-relative overflow-hidden bg-white">
                    <div class="service-icon-bg"><i class="fas fa-heartbeat"></i></div>
                    <div class="card-body p-0 position-relative" style="z-index: 1;">
                        <div class="rounded-circle bg-primary bg-gradient text-white d-inline-flex align-items-center justify-content-center mb-4 shadow" style="width: 70px; height: 70px; font-size: 28px;">
                            <i class="fas fa-stethoscope"></i>
                        </div>
                        <h4 class="card-title fw-bold text-dark mb-3">General Checkup</h4>
                        <p class="card-text text-secondary mb-0">Comprehensive medical exams and preventive care tailored to maintain your overall health and wellness.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="card h-100 border-0 shadow-sm service-card p-4 rounded-4 position-relative overflow-hidden bg-white">
                    <div class="service-icon-bg"><i class="fas fa-ambulance"></i></div>
                    <div class="card-body p-0 position-relative" style="z-index: 1;">
                        <div class="rounded-circle bg-danger bg-gradient text-white d-inline-flex align-items-center justify-content-center mb-4 shadow" style="width: 70px; height: 70px; font-size: 28px;">
                            <i class="fas fa-ambulance"></i>
                        </div>
                        <h4 class="card-title fw-bold text-dark mb-3">Emergency Service</h4>
                        <p class="card-text text-secondary mb-0">Round-the-clock emergency medical assistance with dedicated trauma and intensive care units ready 24/7.</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mx-auto">
                <div class="card h-100 border-0 shadow-sm service-card p-4 rounded-4 position-relative overflow-hidden bg-white">
                    <div class="service-icon-bg"><i class="fas fa-microscope"></i></div>
                    <div class="card-body p-0 position-relative" style="z-index: 1;">
                        <div class="rounded-circle bg-success bg-gradient text-white d-inline-flex align-items-center justify-content-center mb-4 shadow" style="width: 70px; height: 70px; font-size: 28px;">
                            <i class="fas fa-vials"></i>
                        </div>
                        <h4 class="card-title fw-bold text-dark mb-3">Laboratory & Tests</h4>
                        <p class="card-text text-secondary mb-0">State-of-the-art diagnostic testing, including blood tests, pathology, and rapid results ensuring accuracy.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Doctors Section -->
    <div class="py-5 bg-light rounded-4 px-4 my-5 shadow-sm text-center">
        <h6 class="text-info fw-bold text-uppercase tracking-wider mb-2">Our Team</h6>
        <h2 class="fw-bold text-dark mb-5 display-6">Meet Our Top Doctors</h2>
        <?php if ($doctors_result && $doctors_result->num_rows > 0): ?>
            <div class="row g-4 justify-content-center">
                <?php while ($doctor = $doctors_result->fetch_assoc()): ?>
                    <div class="col-xl-3 col-md-6">
                        <div class="card border-0 shadow-sm text-center p-4 h-100 doc-card rounded-4 bg-white">
                            <div class="mb-4 mt-2 position-relative d-inline-block mx-auto">
                                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($doctor['name']); ?>&background=random&size=120&bold=true" class="rounded-circle shadow" alt="Doctor profile" style="border: 4px solid #fff;">
                                <div class="position-absolute bottom-0 end-0 bg-success rounded-circle border border-2 border-white" style="width: 20px; height: 20px;"></div>
                            </div>
                            <h5 class="fw-bold mb-1 text-dark"><?php echo htmlspecialchars($doctor['name']); ?></h5>
                            <p class="text-primary mb-2 fw-semibold fs-6"><i class="fas fa-user-md me-2"></i><?php echo htmlspecialchars($doctor['specialization']); ?></p>
                            <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill"><?php echo htmlspecialchars($doctor['department']); ?></span>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="row g-4 justify-content-center">
                <!-- Fallback dummy doctors -->
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm text-center p-4 h-100 doc-card rounded-4 bg-white">
                        <div class="mb-4 mt-2 position-relative d-inline-block mx-auto">
                            <img src="https://ui-avatars.com/api/?name=Dr+John+Doe&background=0D8ABC&color=fff&size=120&bold=true" class="rounded-circle shadow shadow-sm" alt="Doctor profile" style="border: 4px solid #fff;">
                            <div class="position-absolute bottom-0 end-0 bg-success rounded-circle border border-2 border-white" style="width: 20px; height: 20px;"></div>
                        </div>
                        <h5 class="fw-bold mb-1 text-dark">Dr. John Doe</h5>
                        <p class="text-primary mb-2 fw-semibold"><i class="fas fa-user-md me-1"></i> Cardiologist</p>
                        <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill">Heart Center</span>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm text-center p-4 h-100 doc-card rounded-4 bg-white">
                        <div class="mb-4 mt-2 position-relative d-inline-block mx-auto">
                            <img src="https://ui-avatars.com/api/?name=Dr+Jane+Smith&background=198754&color=fff&size=120&bold=true" class="rounded-circle shadow shadow-sm" alt="Doctor profile" style="border: 4px solid #fff;">
                            <div class="position-absolute bottom-0 end-0 bg-success rounded-circle border border-2 border-white" style="width: 20px; height: 20px;"></div>
                        </div>
                        <h5 class="fw-bold mb-1 text-dark">Dr. Jane Smith</h5>
                        <p class="text-primary mb-2 fw-semibold"><i class="fas fa-user-md me-1"></i> Pediatrician</p>
                        <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill">Children's Ward</span>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm text-center p-4 h-100 doc-card rounded-4 bg-white">
                        <div class="mb-4 mt-2 position-relative d-inline-block mx-auto">
                            <img src="https://ui-avatars.com/api/?name=Dr+Emily+Chen&background=dc3545&color=fff&size=120&bold=true" class="rounded-circle shadow shadow-sm" alt="Doctor profile" style="border: 4px solid #fff;">
                            <div class="position-absolute bottom-0 end-0 bg-success rounded-circle border border-2 border-white" style="width: 20px; height: 20px;"></div>
                        </div>
                        <h5 class="fw-bold mb-1 text-dark">Dr. Emily Chen</h5>
                        <p class="text-primary mb-2 fw-semibold"><i class="fas fa-user-md me-1"></i> Neurologist</p>
                        <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill">Neurology Center</span>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm text-center p-4 h-100 doc-card rounded-4 bg-white">
                        <div class="mb-4 mt-2 position-relative d-inline-block mx-auto">
                            <img src="https://ui-avatars.com/api/?name=Dr+Michael+Lee&background=fd7e14&color=fff&size=120&bold=true" class="rounded-circle shadow shadow-sm" alt="Doctor profile" style="border: 4px solid #fff;">
                            <div class="position-absolute bottom-0 end-0 bg-success rounded-circle border border-2 border-white" style="width: 20px; height: 20px;"></div>
                        </div>
                        <h5 class="fw-bold mb-1 text-dark">Dr. Michael Lee</h5>
                        <p class="text-primary mb-2 fw-semibold"><i class="fas fa-user-md me-1"></i> Orthopedic</p>
                        <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill">Bone & Joint</span>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* Custom Aesthetic Styles */
body {
    background-color: #f8f9fa;
    font-family: 'Inter', 'Segoe UI', Roboto, sans-serif;
}
.tracking-wider {
    letter-spacing: 2px;
}
.hero-banner {
    margin-top: -24px; /* Counteract headers mb-4 if any */
}
.hover-scale {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.hover-scale:hover {
    transform: translateY(-3px);
    box-shadow: 0 1rem 3rem rgba(0,0,0,.175)!important;
}
.service-card {
    transition: all 0.4s ease;
    border-bottom: 4px solid transparent !important;
}
.service-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 1rem 3rem rgba(0,0,0,.1)!important;
    border-bottom: 4px solid #0d6efd !important;
}
.service-icon-bg {
    position: absolute;
    right: -20px;
    bottom: -30px;
    font-size: 150px;
    color: rgba(0,0,0,0.03);
    z-index: 0;
    transform: rotate(-15deg);
    transition: all 0.4s ease;
}
.service-card:hover .service-icon-bg {
    transform: rotate(0deg) scale(1.1);
    color: rgba(13, 110, 253, 0.05);
}
.doc-card {
    transition: all 0.4s ease;
}
.doc-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 1rem 3rem rgba(0,0,0,.1)!important;
}
.heartbeat-icon {
    animation: ping 2s cubic-bezier(0, 0, 0.2, 1) infinite;
}
@keyframes ping {
    0% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.2); opacity: 0.8; }
    100% { transform: scale(1); opacity: 1; }
}
.pulse-badge {
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(13, 202, 240, 0.7); }
    70% { box-shadow: 0 0 0 10px rgba(13, 202, 240, 0); }
    100% { box-shadow: 0 0 0 0 rgba(13, 202, 240, 0); }
}
.hero-img {
    animation: float 6s ease-in-out infinite;
}
@keyframes float {
    0% { transform: translateY(0px); }
    50% { transform: translateY(-20px); }
    100% { transform: translateY(0px); }
}
</style>

<?php require_once 'includes/footer.php'; ?>
