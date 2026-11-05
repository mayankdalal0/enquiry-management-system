<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check whether admin is logged in
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}