<?php

date_default_timezone_set('Asia/Kolkata');

// Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../config/database.php";

// ======================================================
// CHECK ADMIN LOGIN
// ======================================================

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// ======================================================
// ONLY POST REQUEST ALLOWED
// ======================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: teams.php");
    exit;
}

// ======================================================
// GET INPUT
// ======================================================

$team_id = (int) ($_POST['team_id'] ?? 0);

$action = strtolower(
    trim($_POST['action'] ?? '')
);

// ======================================================
// VALIDATE TEAM ID
// ======================================================

if ($team_id <= 0) {
    header("Location: teams.php?error=invalid_team");
    exit;
}

// ======================================================
// VALIDATE ACTION
// ======================================================

if (!in_array($action, ['approve', 'reject'], true)) {
    header("Location: teams.php?error=invalid_action");
    exit;
}

// ======================================================
// DETERMINE NEW STATUS
// ======================================================

$new_status = ($action === 'approve')
    ? 'approved'
    : 'rejected';

// ======================================================
// START TRANSACTION
// ======================================================

try {

    $conn->begin_transaction();

    // --------------------------------------------------
    // Lock and verify the team
    // --------------------------------------------------

    $check_stmt = $conn->prepare("
        SELECT id, status
        FROM teams
        WHERE id = ?
        LIMIT 1
        FOR UPDATE
    ");

    if (!$check_stmt) {
        throw new Exception("Unable to prepare team verification query.");
    }

    $check_stmt->bind_param("i", $team_id);

    if (!$check_stmt->execute()) {
        $check_stmt->close();
        throw new Exception("Unable to verify team.");
    }

    $result = $check_stmt->get_result();

    if ($result->num_rows !== 1) {
        $check_stmt->close();
        throw new Exception("Team not found.");
    }

    $team = $result->fetch_assoc();

    $check_stmt->close();

    // --------------------------------------------------
    // Only pending teams can be processed
    // --------------------------------------------------

    if (strtolower((string) $team['status']) !== 'pending') {
        throw new Exception(
            "This team has already been processed."
        );
    }

    // --------------------------------------------------
    // Update team status
    // --------------------------------------------------

    $update_stmt = $conn->prepare("
        UPDATE teams
        SET status = ?
        WHERE id = ?
          AND status = 'pending'
        LIMIT 1
    ");

    if (!$update_stmt) {
        throw new Exception("Unable to prepare team status update.");
    }

    $update_stmt->bind_param(
        "si",
        $new_status,
        $team_id
    );

    if (!$update_stmt->execute()) {
        $update_stmt->close();
        throw new Exception("Failed to update team status.");
    }

    if ($update_stmt->affected_rows !== 1) {
        $update_stmt->close();
        throw new Exception("Team status could not be updated.");
    }

    $update_stmt->close();

    // --------------------------------------------------
    // Commit
    // --------------------------------------------------

    $conn->commit();

    // --------------------------------------------------
    // Redirect
    // --------------------------------------------------

    header(
        "Location: teams.php?success=" .
        urlencode($action)
    );

    exit;

} catch (Throwable $e) {

    // Roll back safely
    try {
        $conn->rollback();
    } catch (Throwable $rollback_error) {
        // Ignore rollback errors
    }

    error_log("Team action error: " . $e->getMessage());

    header(
        "Location: teams.php?error=" .
        urlencode($e->getMessage())
    );

    exit;
}

?>
