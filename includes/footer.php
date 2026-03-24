</div> <!-- End main-content container -->
<footer class="text-center py-4 mt-5 border-top" style="font-size:0.85rem;">
    <div class="container">
        <p class="mb-0 text-muted">&copy; <?php echo date("Y"); ?> Hospital Management System. All rights reserved.</p>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo defined('BASE_URL') ? BASE_URL : ''; ?>/assets/js/script.js"></script>
<script>
// Dark Mode Toggle
const toggleBtn = document.getElementById('darkModeToggle');
const icon = document.getElementById('darkModeIcon');
const html = document.getElementById('htmlRoot');

function applyTheme(theme) {
    html.setAttribute('data-bs-theme', theme);
    localStorage.setItem('hms_theme', theme);
    if (icon) {
        icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }
}

// Apply saved theme on load
applyTheme(localStorage.getItem('hms_theme') || 'light');

if (toggleBtn) {
    toggleBtn.addEventListener('click', () => {
        const current = html.getAttribute('data-bs-theme');
        applyTheme(current === 'dark' ? 'light' : 'dark');
    });
}
</script>
</body>
</html>
