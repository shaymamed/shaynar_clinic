<?php
// session.php - gestion des sessions et protection des pages

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// check login + role avant d'afficher la page
function require_role($allowedRoles): void
{
    require_once __DIR__ . '/db.php';

    // si pas connecté -> redirect vers login
    if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
        header('Location: ' . BASE_URL . '/pages/auth/login.php');
        exit();
    }

    $allowedRoles = (array) $allowedRoles;

    // si le role ne correspond pas -> redirect vers son propre dashboard
    if (!in_array($_SESSION['role'], $allowedRoles, true)) {
        $currentRole = $_SESSION['role'];
        header('Location: ' . BASE_URL . '/pages/' . $currentRole . '/dashboard.php');
        exit();
    }
}

// retourne true si l'utilisateur est connecté
function is_logged_in(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

// get le role de l'utilisateur connecté
function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

// get l'id de l'utilisateur connecté
function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}
