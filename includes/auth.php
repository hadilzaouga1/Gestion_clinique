<?php
session_start();

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /mon_projet/gestion_clinique1/auth/login.php');
        exit();
    }
}

function require_medecin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'medecin') {
        header('Location: /mon_projet/gestion_clinique1/auth/login.php');
        exit();
    }
}

function require_patient() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'user') {
        header('Location: /mon_projet/gestion_clinique1/auth/login.php');
        exit();
    }
}

function require_admin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        header('Location: /mon_projet/gestion_clinique1/auth/login.php');
        exit();
    }
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function get_user_role() {
    return $_SESSION['user_role'] ?? null;
}

function get_user_name() {
    return $_SESSION['user_name'] ?? 'Utilisateur';
}

function is_medecin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'medecin';
}

function is_patient() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'user';
}

function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function get_medecin_id() {
    return $_SESSION['medecin_id'] ?? null;
}

function get_patient_id() {
    return $_SESSION['patient_id'] ?? null;
}

function logout() {
    session_destroy();
    header('Location: /mon_projet/gestion_clinique1/auth/login.php');
    exit();
}

function update_last_login($user_id, $pdo) {
    $stmt = $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
    $stmt->execute([$user_id]);
}
?>