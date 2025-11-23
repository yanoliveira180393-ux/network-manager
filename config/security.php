<?php

function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function checkPermission($required_role = 'user') {
    if (!isset($_SESSION['user_role'])) {
        header("Location: login.php");
        exit();
    }
    
    $roles = ['viewer' => 1, 'user' => 2, 'admin' => 3];
    $user_role = $_SESSION['user_role'];
    $required_level = $roles[$required_role] ?? 1;
    $user_level = $roles[$user_role] ?? 1;
    
    if ($user_level < $required_level) {
        $_SESSION['error'] = "Você não tem permissão para acessar esta funcionalidade.";
        header("Location: dashboard.php");
        exit();
    }
    
    return true;
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function logActivity($action, $details = '') {
    
}
?>