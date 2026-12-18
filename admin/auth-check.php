<?php

// =====================================================
// START SESSION SAFELY
// =====================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================================
// CHECK LOGIN
// =====================================================

if (
    !isset($_SESSION['user_id']) ||
    (int) $_SESSION['user_id'] <= 0
) {
    header("Location: ../auth/login.php");
    exit;
}

// =====================================================
// CHECK ADMIN ROLE
// =====================================================

if (
    !isset($_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../index.php");
    exit;
}

?>
