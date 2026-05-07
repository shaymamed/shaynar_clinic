<?php
// login page
require_once __DIR__ . '/../../includes/auth.php';

// redirect if already logged in
if (is_logged_in()) {
    $role = current_role();
    header('Location: ' . BASE_URL . '/pages/' . $role . '/dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Sign In &mdash; Shaynar Clinic</title>
    <meta name="keywords" content="shaynar clinic login, connexion cabinet médical, espace patient Chlef, portail médecin Chlef"/>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
</head>
<body>

<div class="top-bar">
    <a class="back-link" href="<?= BASE_URL ?>/index.php">
        <i class="fas fa-arrow-left"></i> Back to home
    </a>
</div>

<div class="auth-page">
    <div class="auth-card">

        <!-- left panel -->
        <div class="auth-left">
            <div class="auth-brand">
                <div class="auth-brand-icon"><i class="fas fa-heart-pulse"></i></div>
                <div class="auth-brand-text">
                    <strong>ShaynarClinic</strong>
                    <span>Chlef, Algeria</span>
                </div>
            </div>
            <div class="auth-panel-img">
                <img src="<?= BASE_URL ?>/assets/images/auth-bg.webp" alt="Clinic"/>
            </div>
            <div class="auth-panel-title">
                <h2>Welcome to your health space</h2>
                <p>Manage appointments, consultations and medical records securely in one place.</p>
            </div>
            <div class="auth-features">
                <div class="auth-feature">
                    <div class="auth-feature-icon"><i class="fas fa-calendar-check"></i></div>
                    Online appointment booking
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon"><i class="fas fa-file-medical"></i></div>
                    Access to your medical records
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon"><i class="fas fa-lock"></i></div>
                    Secure &amp; confidential data
                </div>
            </div>
            <div class="auth-left-footer">&copy; 2026 Shaynar Clinic. All rights reserved.</div>
        </div>

        <!-- right panel (form) -->
        <div class="auth-right">
            <div class="auth-form-head">
                <h3>Sign in to your account</h3>
                <p>Choose your role and enter your credentials</p>
            </div>

            <!-- role selector buttons (visual only) -->
            <div class="role-selector">
                <button type="button" class="role-btn active" data-role="patient">
                    <i class="fas fa-user"></i> Patient
                </button>
                <button type="button" class="role-btn" data-role="doctor">
                    <i class="fas fa-user-doctor"></i> Doctor
                </button>
                <button type="button" class="role-btn" data-role="admin">
                    <i class="fas fa-shield-halved"></i> Admin
                </button>
            </div>

            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-circle-exclamation"></i>
                    <?= htmlspecialchars($errorMessage) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-circle-check"></i>
                    <?= htmlspecialchars($successMessage) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="action" value="login"/>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-wrap">
                        <i class="fas fa-at inp-icon"></i>
                        <input type="email" id="email" name="email"
                               placeholder="user@example.com"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               autocomplete="email" required/>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <i class="fas fa-lock inp-icon"></i>
                        <input type="password" id="password" name="password"
                               placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                               autocomplete="current-password" required/>
                        <button type="button" class="eye-btn" id="eyeBtn1"
                                onclick="togglePassword('password','eyeBtn1')" title="Show/hide password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-extras">
                    <label class="remember-label">
                        <input type="checkbox" name="remember"/> Remember me
                    </label>
                    <a href="#" class="forgot-link">Forgot password?</a>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-right-to-bracket"></i> Sign In
                </button>
            </form>

            <div class="divider">or</div>

            <div class="switch-link">
                Don't have an account? <a href="<?= BASE_URL ?>/pages/auth/register.php">Create Account</a>
            </div>

            <!-- demo credentials for testing -->
            <div class="demo-hint">
                <strong><i class="fas fa-circle-info"></i> Demo credentials (password: <code>1234</code>)</strong>
                Admin: <code>admin@shaynar.dz</code><br/>
                Doctor: <code>dr.belkadi@shaynar.dz</code><br/>
                Patient: <code>amira@mail.com</code>
            </div>
        </div>

    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/auth.js"></script>
</body>
</html>
