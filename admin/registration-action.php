<?php

date_default_timezone_set('Asia/Kolkata');

// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "auth-check.php";
require_once "../config/database.php";

// =====================================================
// ONLY POST REQUEST ALLOWED
// =====================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: tournament-registrations.php");
    exit;
}

// =====================================================
// CSRF VALIDATION
// =====================================================

$session_token = $_SESSION['csrf_token'] ?? '';
$posted_token = $_POST['csrf_token'] ?? '';

if (
    empty($session_token) ||
    empty($posted_token) ||
    !hash_equals($session_token, $posted_token)
) {
    die("Invalid security token. Please refresh and try again.");
}

// =====================================================
// GET INPUT
// =====================================================

$registration_id = (int) ($_POST['registration_id'] ?? 0);

$action = strtolower(
    trim($_POST['action'] ?? '')
);

// =====================================================
// BASIC VALIDATION
// =====================================================

if ($registration_id <= 0) {
    die("Invalid registration ID.");
}

if (!in_array($action, ['approve', 'reject'], true)) {
    die("Invalid action.");
}

// =====================================================
// DETERMINE NEW STATUS
// =====================================================

$registration_status = ($action === 'approve')
    ? 'approved'
    : 'rejected';

// =====================================================
// START TRANSACTION
// =====================================================

try {

    $conn->begin_transaction();

    // Lock registration row to prevent duplicate processing
    $stmt = $conn->prepare("
        SELECT id, registration_status
        FROM tournament_registrations
        WHERE id = ?
        FOR UPDATE
    ");

    if (!$stmt) {
        throw new Exception("Unable to prepare registration query.");
    }

    $stmt->bind_param("i", $registration_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows !== 1) {
        $stmt->close();
        throw new Exception("Registration not found.");
    }

    $registration = $result->fetch_assoc();
    $stmt->close();

    // Only pending registrations can be processed
    if ($registration['registration_status'] !== 'pending') {
        throw new Exception(
            "This registration has already been processed."
        );
    }

    // =================================================
    // UPDATE REGISTRATION STATUS
    // =================================================

    $update_stmt = $conn->prepare("
        UPDATE tournament_registrations
        SET registration_status = ?
        WHERE id = ?
          AND registration_status = 'pending'
        LIMIT 1
    ");

    if (!$update_stmt) {
        throw new Exception("Unable to prepare status update.");
    }

    $update_stmt->bind_param(
        "si",
        $registration_status,
        $registration_id
    );

    if (!$update_stmt->execute()) {
        $update_stmt->close();
        throw new Exception("Failed to update registration.");
    }

    if ($update_stmt->affected_rows !== 1) {
        $update_stmt->close();
        throw new Exception("Registration status could not be updated.");
    }

    $update_stmt->close();

    // =================================================
    // COMMIT TRANSACTION
    // =================================================

    $conn->commit();

    // =================================================
    // REDIRECT AFTER SUCCESS
    // =================================================

    header(
        "Location: registration-view.php?id=" .
        $registration_id .
        "&success=" .
        $action
    );

    exit;

} catch (Throwable $e) {

    // Roll back if transaction is active
    try {
        $conn->rollback();
    } catch (Throwable $rollback_error) {
        // Ignore rollback errors
    }

    error_log("Registration action error: " . $e->getMessage());

    http_response_code(400);

    die(
        htmlspecialchars(
            $e->getMessage(),
            ENT_QUOTES,
            'UTF-8'
        )
    );
}

?>