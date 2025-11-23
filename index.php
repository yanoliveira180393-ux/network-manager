<?php

session_start();

$installed = file_exists('config/installed');

if (!$installed && file_exists('install.php')) {

    header("Location: install.php");
    exit();
}

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
} else {
    header("Location: login.php");
    exit();
}
?>