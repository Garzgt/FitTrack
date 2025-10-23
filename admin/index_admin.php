<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // Not logged in as admin, redirect to login page
    header('Location: ../index.php');
    exit;
}
?>