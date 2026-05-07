<?php
// auth.php - login, inscription et déconnexion
// ce fichier est inclus dans login.php et register.php

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';

$errorMessage   = '';
$successMessage = '';

// déconnexion
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $cookieParams = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $cookieParams['path'], $cookieParams['domain'],
            $cookieParams['secure'], $cookieParams['httponly']);
    }
    session_destroy();
    header('Location: ' . BASE_URL . '/pages/auth/login.php');
    exit();
}

// traitement des formulaires POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['action'] ?? '';

    // ---- LOGIN ----
    if ($formAction === 'login') {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password']   ?? '';

        if (empty($email) || empty($password)) {
            $errorMessage = 'Please fill in all fields.';
        } else {
            // chercher l'utilisateur par email
            $stmt = $mysqli->prepare('SELECT id, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            // vérifier le mot de passe avec le hash stocké
            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['email']   = $user['email'];

                // redirect selon le role
                $redirectUrl = match ($user['role']) {
                    'admin'  => BASE_URL . '/pages/admin/dashboard.php',
                    'doctor' => BASE_URL . '/pages/doctor/dashboard.php',
                    default  => BASE_URL . '/pages/patient/dashboard.php',
                };
                header('Location: ' . $redirectUrl);
                exit();
            } else {
                $errorMessage = 'Invalid email address or password.';
            }
        }
    }

    // ---- INSCRIPTION ----
    elseif ($formAction === 'register') {
        $firstName       = trim($_POST['first_name']    ?? '');
        $lastName        = trim($_POST['last_name']     ?? '');
        $email           = trim($_POST['email']         ?? '');
        $password        =      $_POST['password']      ?? '';
        $passwordConfirm =      $_POST['password2']     ?? '';
        $dateOfBirth     =      $_POST['date_of_birth'] ?? '';
        $phone           = trim($_POST['phone']         ?? '');

        // validation des champs
        if (empty($firstName) || empty($lastName) || empty($email) || empty($password) || empty($dateOfBirth) || empty($phone)) {
            $errorMessage = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $errorMessage = 'Password must be at least 6 characters.';
        } elseif ($password !== $passwordConfirm) {
            $errorMessage = 'Passwords do not match.';
        } else {
            // vérifier si l'email existe déjà
            $checkEmail = $mysqli->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $checkEmail->bind_param('s', $email);
            $checkEmail->execute();
            if ($checkEmail->get_result()->fetch_assoc()) {
                $errorMessage = 'An account with this email already exists.';
            } else {
                try {
                    // on utilise une transaction pour insérer dans users ET patient en même temps
                    $mysqli->begin_transaction();

                    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                    $role = 'patient';
                    $stmt = $mysqli->prepare('INSERT INTO users (email, password_hash, role) VALUES (?, ?, ?)');
                    $stmt->bind_param('sss', $email, $hashedPassword, $role);
                    $stmt->execute();

                    // on utilise le même id pour la table patient
                    $newUserId = $mysqli->insert_id;

                    $stmt2 = $mysqli->prepare(
                        'INSERT INTO patient (id, first_name, last_name, date_of_birth, phone)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $stmt2->bind_param('issss', $newUserId, $firstName, $lastName, $dateOfBirth, $phone);
                    $stmt2->execute();

                    $mysqli->commit();
                    $successMessage = 'Account created successfully! You can now sign in.';

                } catch (Exception $e) {
                    $mysqli->rollback();
                    $errorMessage = 'Registration failed. Please try again.';
                }
            }
        }
    }
}
