<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Public Site Footer
 */
?>
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <h3><i class="fa-solid fa-calculator" style="color:#22A373;"></i> Cloud-Tally</h3>
                <p>Smart Accounting. Simple Business. Complete commercial-grade accounting SaaS platform designed for modern enterprises and small businesses.</p>
                <div style="font-size: 13px; color: #8CA99C;">
                    <i class="fa-solid fa-graduation-cap" style="color: #22A373;"></i> <strong>Academic Final Year Project</strong> (SaaS Platform)
                </div>
            </div>

            <div class="footer-col">
                <h4>Navigation</h4>
                <ul class="footer-links">
                    <li><a href="<?= BASE_URL ?>index.php">Home</a></li>
                    <li><a href="<?= BASE_URL ?>index.php#features">Platform Features</a></li>
                    <li><a href="<?= BASE_URL ?>index.php#about">About Platform</a></li>
                    <li><a href="<?= BASE_URL ?>index.php#how-it-works">How It Works</a></li>
                    <li><a href="<?= BASE_URL ?>index.php#faq">Frequently Asked Questions</a></li>
                    <li><a href="<?= BASE_URL ?>index.php#contact">Contact Support</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Business Modules</h4>
                <ul class="footer-links">
                    <li><a href="<?= BASE_URL ?>auth/login.php">User Login</a></li>
                    <li><a href="<?= BASE_URL ?>auth/register.php">Create Account</a></li>
                    <li><a href="<?= BASE_URL ?>dashboard/index.php">Financial Dashboard</a></li>
                    <li><a href="<?= BASE_URL ?>database/install.php">Database Installer</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Technology Stack</h4>
                <p style="font-size: 13.5px; margin-bottom: 12px; color: #8CA99C;">Built with PHP 8, MySQL, CSS3, JavaScript, Bootstrap 5, Chart.js, and Font Awesome.</p>
                <span class="status-badge badge-emerald"><i class="fa-solid fa-circle-check"></i> System Operational</span>
            </div>
        </div>

        <div class="footer-bottom">
            <div>
                &copy; <?= date('Y') ?> <strong><?= APP_NAME ?></strong>. All rights reserved. Smart Accounting. Simple Business.
            </div>
            <div>
                <span style="color: #8CA99C;">Version <?= APP_VERSION ?></span>
            </div>
        </div>
    </div>
</footer>

<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
