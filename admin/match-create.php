<?php

date_default_timezone_set('Asia/Kolkata');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "auth-check.php";
require_once "../config/database.php";

// Generate a CSRF token for the create-match form.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// =====================================================
// GET TOURNAMENT ID
// =====================================================

$tournament_id = (int) ($_GET['tournament_id'] ?? 0);

if ($tournament_id <= 0) {
    die("Invalid tournament ID.");
}


// =====================================================
// GET TOURNAMENT
// =====================================================

$tournament_stmt = $conn->prepare("
    SELECT
        tournaments.id,
        tournaments.tournament_name,
        tournaments.status,
        games.game_name,
        games.game_code
    FROM tournaments
    INNER JOIN games
        ON tournaments.game_id = games.id
    WHERE tournaments.id = ?
    LIMIT 1
");

$tournament_stmt->bind_param(
    "i",
    $tournament_id
);

$tournament_stmt->execute();

$tournament_result =
    $tournament_stmt->get_result();

$tournament =
    $tournament_result->fetch_assoc();

$tournament_stmt->close();


if (!$tournament) {
    die("Tournament not found.");
}


// =====================================================
// GET NEXT MATCH NUMBER
// =====================================================

$number_stmt = $conn->prepare("
    SELECT
        COALESCE(MAX(match_number), 0) + 1 AS next_match_number
    FROM matches
    WHERE tournament_id = ?
");

$number_stmt->bind_param(
    "i",
    $tournament_id
);

$number_stmt->execute();

$number_result =
    $number_stmt->get_result();

$number_row =
    $number_result->fetch_assoc();

$number_stmt->close();

$next_match_number =
    (int) $number_row['next_match_number'];


// =====================================================
// FORM VALUES
// =====================================================

$errors = [];

$match_name = '';
$match_number = $next_match_number;
$match_date = '';
$map_name = '';
$room_id = '';
$room_password = '';
$status = 'scheduled';


// =====================================================
// PROCESS FORM
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // =================================================
    // CSRF VALIDATION
    // =================================================

    $session_token = $_SESSION['csrf_token'] ?? '';
    $posted_token = $_POST['csrf_token'] ?? '';

    if (
        empty($session_token) ||
        empty($posted_token) ||
        !hash_equals($session_token, $posted_token)
    ) {
        $errors[] =
            "Invalid security token. Please refresh the page and try again.";
    }

    $match_name =
        trim($_POST['match_name'] ?? '');

    $match_number =
        (int) ($_POST['match_number'] ?? 0);

    $match_date =
        trim($_POST['match_date'] ?? '');

    $map_name =
        trim($_POST['map_name'] ?? '');

    $room_id =
        trim($_POST['room_id'] ?? '');

    $room_password =
        trim($_POST['room_password'] ?? '');

    $status =
        strtolower(
            trim($_POST['status'] ?? 'scheduled')
        );


    // =================================================
    // VALIDATION
    // =================================================

    if ($match_name === '') {

        $errors[] =
            "Match name is required.";

    }


    if ($match_number <= 0) {

        $errors[] =
            "Match number must be greater than 0.";

    }


    $allowed_statuses = [
        'scheduled',
        'live',
        'completed',
        'cancelled'
    ];

    if (!in_array(
        $status,
        $allowed_statuses,
        true
    )) {

        $errors[] =
            "Invalid match status.";

    }

    // =================================================
    // VALIDATE DATE & TIME
    // =================================================

    if ($match_date !== '') {

        $date_object = DateTime::createFromFormat(
            'Y-m-d\\TH:i',
            $match_date
        );

        $date_errors = DateTime::getLastErrors();

        if (
            $date_object === false ||
            (
                is_array($date_errors) &&
                (
                    $date_errors['warning_count'] > 0 ||
                    $date_errors['error_count'] > 0
                )
            )
        ) {
            $errors[] =
                "Invalid match date and time.";
        }

    }


    // =================================================
    // CHECK DUPLICATE MATCH NUMBER
    // =================================================

    if (empty($errors)) {

        $duplicate_stmt = $conn->prepare("
            SELECT id
            FROM matches
            WHERE tournament_id = ?
            AND match_number = ?
            LIMIT 1
        ");

        if (!$duplicate_stmt) {
            $errors[] =
                "Unable to check for duplicate match number.";
        }

        if (!empty($errors)) {
            // Skip duplicate execution when query preparation failed.
        } else {
            $duplicate_stmt->bind_param(
            "ii",
            $tournament_id,
            $match_number
        );

        $duplicate_stmt->execute();

        $duplicate_result =
            $duplicate_stmt->get_result();

        if ($duplicate_result->num_rows > 0) {

            $errors[] =
                "This match number already exists for this tournament.";

        }

            $duplicate_stmt->close();
        }

    }


    // =================================================
    // INSERT MATCH
    // =================================================

    if (empty($errors)) {

        $insert_stmt = $conn->prepare("
            INSERT INTO matches (
                tournament_id,
                match_name,
                match_number,
                match_date,
                map_name,
                room_id,
                room_password,
                status
            )
            VALUES (?, ?, ?, NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), ?)
        ");

        if (!$insert_stmt) {
            $errors[] =
                "Unable to prepare match creation query.";
        }

        if (!empty($errors)) {
            // Do not execute the insert when preparation failed.
        } else {
            $insert_stmt->bind_param(
            "isisssss",
            $tournament_id,
            $match_name,
            $match_number,
            $match_date,
            $map_name,
            $room_id,
            $room_password,
            $status
        );


        if ($insert_stmt->execute()) {

            $new_match_id =
                $insert_stmt->insert_id;

            $insert_stmt->close();

            header(
                "Location: match-view.php?id="
                . $new_match_id
                . "&success=created"
            );

            exit;

        } else {

            $errors[] =
                "Failed to create match: "
                . $insert_stmt->error;

            $insert_stmt->close();
            }

        }

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Create Match | INFERNO LEGEND
    </title>


    <!-- Bootstrap -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- Bootstrap Icons -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <style>

        body {

            background:
                linear-gradient(
                    135deg,
                    #020617,
                    #071a35,
                    #020617
                );

            color: #ffffff;

            min-height: 100vh;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

        }


        .page-wrapper {

            padding: 40px 20px;

        }


        .page-header {

            margin-bottom: 25px;

        }


        .page-header h1 {

            font-weight: 800;

        }


        .page-header p {

            color: #8fa9c7;

        }


        .form-card {

            background: #071426;

            border:
                1px solid #1c3d66;

            border-radius: 16px;

            padding: 30px;

        }


        .tournament-info {

            background: #0b1f3a;

            border:
                1px solid #1c3d66;

            border-radius: 12px;

            padding: 18px;

            margin-bottom: 25px;

        }


        .game-badge {

            display: inline-block;

            padding: 6px 12px;

            border-radius: 50px;

            background: #1677ff;

            color: #ffffff;

            font-size: 12px;

            font-weight: 800;

            margin-bottom: 8px;

        }


        .tournament-name {

            font-size: 21px;

            font-weight: 800;

        }


        .form-label {

            color: #a9c1df;

            font-weight: 600;

            margin-bottom: 7px;

        }


        .form-control,
        .form-select {

            background: #020c1c;

            color: #ffffff;

            border:
                1px solid #24415f;

            min-height: 46px;

        }


        .form-control:focus,
        .form-select:focus {

            background: #020c1c;

            color: #ffffff;

            border-color: #1677ff;

            box-shadow:
                0 0 0 0.2rem
                rgba(22,119,255,0.15);

        }


        .form-control::placeholder {

            color: #64748b;

        }


        .form-text {

            color: #64748b;

        }


        .btn-save {

            background: #1677ff;

            color: #ffffff;

            border: none;

            border-radius: 8px;

            padding: 11px 20px;

            font-weight: 700;

        }


        .btn-save:hover {

            background: #0d63d8;

            color: #ffffff;

        }


        .btn-cancel {

            border:
                1px solid #24415f;

            color: #8fb3d9;

            background: transparent;

            border-radius: 8px;

            padding: 10px 18px;

            text-decoration: none;

            font-weight: 600;

        }


        .btn-cancel:hover {

            background: #0b1f3a;

            color: #ffffff;

        }


        .error-box {

            background:
                rgba(239,68,68,0.10);

            border:
                1px solid rgba(239,68,68,0.35);

            color: #f87171;

            border-radius: 10px;

            padding: 15px 18px;

            margin-bottom: 20px;

        }


        .error-box ul {

            margin: 0;

            padding-left: 20px;

        }

    </style>

</head>


<body>


<div class="page-wrapper">

    <div class="container">


        <!-- HEADER -->

        <div class="page-header">

            <h1>

                <i class="bi bi-plus-circle"></i>

                Create Match

            </h1>

            <p>

                Add a new match to this tournament.

            </p>

        </div>


        <!-- TOURNAMENT -->

        <div class="tournament-info">

            <span class="game-badge">

                <?= htmlspecialchars(
                    $tournament['game_name']
                ) ?>

            </span>

            <div class="tournament-name">

                <?= htmlspecialchars(
                    $tournament['tournament_name']
                ) ?>

            </div>

        </div>


        <!-- ERRORS -->

        <?php if (!empty($errors)) { ?>

            <div class="error-box">

                <strong>

                    Please fix the following:

                </strong>

                <ul>

                    <?php foreach (
                        $errors as $error
                    ) { ?>

                        <li>

                            <?= htmlspecialchars(
                                $error
                            ) ?>

                        </li>

                    <?php } ?>

                </ul>

            </div>

        <?php } ?>


        <!-- FORM -->

        <div class="form-card">

            <form
                method="POST"
                action="match-create.php?tournament_id=<?= (int)$tournament_id ?>"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $_SESSION['csrf_token'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >


                <div class="row g-4">


                    <!-- MATCH NAME -->

                    <div class="col-md-8">

                        <label class="form-label">

                            Match Name *

                        </label>

                        <input
                            type="text"
                            name="match_name"
                            class="form-control"
                            maxlength="150"
                            placeholder="Example: Match 1"
                            value="<?= htmlspecialchars(
                                $match_name
                            ) ?>"
                            required
                        >

                    </div>


                    <!-- MATCH NUMBER -->

                    <div class="col-md-4">

                        <label class="form-label">

                            Match Number *

                        </label>

                        <input
                            type="number"
                            name="match_number"
                            class="form-control"
                            min="1"
                            value="<?= (int)$match_number ?>"
                            required
                        >

                    </div>


                    <!-- DATE -->

                    <div class="col-md-6">

                        <label class="form-label">

                            Match Date & Time

                        </label>

                        <input
                            type="datetime-local"
                            name="match_date"
                            class="form-control"
                            value="<?= htmlspecialchars(
                                $match_date
                            ) ?>"
                        >

                        <div class="form-text">

                            Optional.

                        </div>

                    </div>


                    <!-- MAP -->

                    <div class="col-md-6">

                        <label class="form-label">

                            Map Name

                        </label>

                        <input
                            type="text"
                            name="map_name"
                            class="form-control"
                            placeholder="Example: Erangel"
                            value="<?= htmlspecialchars(
                                $map_name
                            ) ?>"
                        >

                    </div>


                    <!-- ROOM ID -->

                    <div class="col-md-6">

                        <label class="form-label">

                            Room ID

                        </label>

                        <input
                            type="text"
                            name="room_id"
                            class="form-control"
                            maxlength="100"
                            placeholder="Enter room ID"
                            value="<?= htmlspecialchars(
                                $room_id
                            ) ?>"
                        >

                    </div>


                    <!-- ROOM PASSWORD -->

                    <div class="col-md-6">

                        <label class="form-label">

                            Room Password

                        </label>

                        <input
                            type="text"
                            name="room_password"
                            class="form-control"
                            maxlength="100"
                            placeholder="Enter room password"
                            value="<?= htmlspecialchars(
                                $room_password
                            ) ?>"
                        >

                    </div>


                    <!-- STATUS -->

                    <div class="col-md-6">

                        <label class="form-label">

                            Match Status

                        </label>

                        <select
                            name="status"
                            class="form-select"
                        >

                            <option
                                value="scheduled"
                                <?= $status === 'scheduled'
                                    ? 'selected'
                                    : '' ?>
                            >

                                Scheduled

                            </option>

                            <option
                                value="live"
                                <?= $status === 'live'
                                    ? 'selected'
                                    : '' ?>
                            >

                                Live

                            </option>

                            <option
                                value="completed"
                                <?= $status === 'completed'
                                    ? 'selected'
                                    : '' ?>
                            >

                                Completed

                            </option>

                            <option
                                value="cancelled"
                                <?= $status === 'cancelled'
                                    ? 'selected'
                                    : '' ?>
                            >

                                Cancelled

                            </option>

                        </select>

                    </div>


                </div>


                <!-- BUTTONS -->

                <div class="mt-4 d-flex gap-2">

                    <button
                        type="submit"
                        class="btn-save"
                    >

                        <i class="bi bi-check-circle"></i>

                        Create Match

                    </button>


                    <a
                        href="matches.php?tournament_id=<?= (int)$tournament_id ?>"
                        class="btn-cancel"
                    >

                        Cancel

                    </a>

                </div>


            </form>

        </div>


    </div>

</div>


</body>

</html>