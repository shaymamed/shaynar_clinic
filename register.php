<?php
// registration page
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
    <title>Create Account &mdash; Shaynar Clinic</title>
    <meta name="keywords" content="inscription clinique Chlef, créer compte patient, shaynar clinic inscription, rendez-vous médical Chlef"/>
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
                <h2>Join Shaynar Clinic today</h2>
                <p>Create your free account and access modern medical care in Chlef.</p>
            </div>
            <div class="auth-features">
                <div class="auth-feature">
                    <div class="auth-feature-icon"><i class="fas fa-check"></i></div>
                    Free account creation
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon"><i class="fas fa-check"></i></div>
                    Book appointments online
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon"><i class="fas fa-check"></i></div>
                    Secure medical records
                </div>
                <div class="auth-feature">
                    <div class="auth-feature-icon"><i class="fas fa-check"></i></div>
                    Prescription management
                </div>
            </div>
            <div class="auth-left-footer">&copy; 2026 Shaynar Clinic. All rights reserved.</div>
        </div>

        <!-- right panel (form) -->
        <div class="auth-right">
            <div class="auth-form-head">
                <h3>Create your account</h3>
                <p>Fill in your details to get started &mdash; it takes less than 2 minutes</p>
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
                    &nbsp;<a href="<?= BASE_URL ?>/pages/auth/login.php" style="font-weight:700;">Sign in now &rarr;</a>
                </div>
            <?php endif; ?>

            <?php if (empty($successMessage)): ?>
            <form method="POST" action="">
                <input type="hidden" name="action" value="register"/>

                <div class="form-row">
                    <div class="form-group">
                        <label for="firstName">First Name</label>
                        <div class="input-wrap">
                            <i class="fas fa-user inp-icon"></i>
                            <input type="text" id="firstName" name="first_name"
                                   placeholder="Amira"
                                   value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>"
                                   required/>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="lastName">Last Name</label>
                        <div class="input-wrap">
                            <i class="fas fa-user inp-icon"></i>
                            <input type="text" id="lastName" name="last_name"
                                   placeholder="Benali"
                                   value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>"
                                   required/>
                        </div>
                    </div>

                    <div class="form-group full">
                        <label for="registerEmail">Email Address</label>
                        <div class="input-wrap">
                            <i class="fas fa-envelope inp-icon"></i>
                            <input type="email" id="registerEmail" name="email"
                                   placeholder="amira@example.com"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                   required/>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="dateOfBirth">Date of Birth</label>
                        <div class="input-wrap">
                            <i class="fas fa-calendar inp-icon"></i>
                            <input type="date" id="dateOfBirth" name="date_of_birth"
                                   value="<?= htmlspecialchars($_POST['date_of_birth'] ?? '') ?>"
                                   required/>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <div class="input-wrap">
                            <i class="fas fa-phone inp-icon"></i>
                            <input type="tel" id="phone" name="phone"
                                   placeholder="0555 000 000"
                                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                                   required/>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <i class="fas fa-lock inp-icon"></i>
                            <input type="password" id="password" name="password"
                                   placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                                   oninput="checkStrength(this.value)"
                                   required/>
                            <button type="button" class="eye-btn" id="eyeBtn2"
                                    onclick="togglePassword('password','eyeBtn2')" title="Show/hide">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="pwd-strength"><div class="pwd-bar" id="pwdBar"></div></div>
                    </div>

                    <div class="form-group">
                        <label for="passwordConfirm">Confirm Password</label>
                        <div class="input-wrap">
                            <i class="fas fa-lock inp-icon"></i>
                            <input type="password" id="passwordConfirm" name="password2"
                                   placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                                   required/>
                            <button type="button" class="eye-btn" id="eyeBtn3"
                                    onclick="togglePassword('passwordConfirm','eyeBtn3')" title="Show/hide">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group full">
                        <label class="terms-label">
                            <input type="checkbox" name="terms" required/>
                            <span>I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></span>
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </form>
            <?php endif; ?>

            <div class="switch-link">
                Already have an account? <a href="<?= BASE_URL ?>/pages/auth/login.php">Sign In</a>
            </div>
        </div>

    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/auth.js"></script>
</body>
</html>
