<?php

date_default_timezone_set('Asia/Kolkata');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once "auth-check.php";
require_once "../config/database.php";

// Accept POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: tournaments.php");
    exit;
}

// Validate tournament ID.
$raw_id = $_POST['tournament_id'] ?? '';

if (!is_scalar($raw_id) || !ctype_digit((string) $raw_id) || (int) $raw_id <= 0) {
    header("Location: tournaments.php?error=invalid_tournament");
    exit;
}

$tournament_id = (int) $raw_id;

// Validate requested action.
$action = isset($_POST['action']) && is_string($_POST['action'])
    ? strtolower(trim($_POST['action']))
    : '';

if (!in_array($action, ['open_registration', 'close_registration'], true)) {
    header("Location: tournament-view.php?id=" . $tournament_id . "&error=invalid_action");
    exit;
}

// Determine the requested status.
$new_status = ($action === 'open_registration')
    ? 'registration_open'
    : 'registration_closed';

try {
    // Read current status before applying a permitted transition.
    $stmt = $conn->prepare("
        SELECT status
        FROM tournaments
        WHERE id = ?
        LIMIT 1
    ");

    if (!$stmt) {
        throw new RuntimeException('Could not prepare tournament lookup.');
    }

    $stmt->bind_param("i", $tournament_id);

    if (!$stmt->execute()) {
        throw new RuntimeException('Could not execute tournament lookup.');
    }

    $result = $stmt->get_result();
    $tournament = $result->fetch_assoc();
    $stmt->close();

    if (!$tournament) {
        header("Location: tournaments.php?error=tournament_not_found");
        exit;
    }

    $current_status = (string) $tournament['status'];

    // Only allow switching between the two registration states.
    if (!in_array($current_status, ['registration_open', 'registration_closed'], true)) {
        header("Location: tournament-view.php?id=" . $tournament_id . "&error=registration_unavailable");
        exit;
    }

    if ($current_status === $new_status) {
        header("Location: tournament-view.php?id=" . $tournament_id . "&success=already_" . $action);
        exit;
    }

    $update_stmt = $conn->prepare("
        UPDATE tournaments
        SET status = ?
        WHERE id = ? AND status = ?
        LIMIT 1
    ");

    if (!$update_stmt) {
        throw new RuntimeException('Could not prepare tournament update.');
    }

    $update_stmt->bind_param("sis", $new_status, $tournament_id, $current_status);

    if (!$update_stmt->execute()) {
        throw new RuntimeException('Could not execute tournament update.');
    }

    $updated = $update_stmt->affected_rows;
    $update_stmt->close();

    if ($updated !== 1) {
        header("Location: tournament-view.php?id=" . $tournament_id . "&error=status_update_failed");
        exit;
    }

    header("Location: tournament-view.php?id=" . $tournament_id . "&success=" . $action);
    exit;

} catch (Throwable $e) {
    error_log("Tournament status update failed: " . $e->getMessage());
    http_response_code(500);
    exit("Something went wrong while updating the tournament status. Please try again.");
}
