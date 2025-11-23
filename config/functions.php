<?php



function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}


function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}


function logActivity($action, $description) {
    
    error_log(date('Y-m-d H:i:s') . " - $action: $description" . PHP_EOL, 3, 'logs/activity.log');
}


function hasPermission($required_role) {
    $user_role = $_SESSION['user_role'] ?? 'viewer';
    
    $roles_hierarchy = [
        'viewer' => 1,
        'user' => 2,
        'admin' => 3
    ];
    
    $user_level = $roles_hierarchy[$user_role] ?? 1;
    $required_level = $roles_hierarchy[$required_role] ?? 1;
    
    return $user_level >= $required_level;
}


function redirectWithError($url, $message) {
    $_SESSION['error_message'] = $message;
    header("Location: $url");
    exit();
}


function redirectWithSuccess($url, $message) {
    $_SESSION['success_message'] = $message;
    header("Location: $url");
    exit();
}


function displayFlashMessages() {
    if (isset($_SESSION['error_message'])) {
        echo '<div class="alert alert-error"><i class="fas fa-exclamation-triangle"></i> ' . $_SESSION['error_message'] . '</div>';
        unset($_SESSION['error_message']);
    }
    
    if (isset($_SESSION['success_message'])) {
        echo '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' . $_SESSION['success_message'] . '</div>';
        unset($_SESSION['success_message']);
    }
}
?>