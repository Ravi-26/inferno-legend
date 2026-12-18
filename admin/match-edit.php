<?php

date_default_timezone_set('Asia/Kolkata');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once "auth-check.php";
require_once "../config/database.php";

// CSRF protection token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];


// =====================================================
// GET MATCH ID
// =====================================================

$match_id = (int) ($_GET['id'] ?? 0);

if ($match_id <= 0) {
    die("Invalid match ID.");
}


// =====================================================
// GET MATCH
// =====================================================

$stmt = $conn->prepare("
    SELECT
        m.*,
        t.tournament_name,
        g.game_name,
        g.game_code
    FROM matches m

    INNER JOIN tournaments t
        ON m.tournament_id = t.id

    INNER JOIN games g
        ON t.game_id = g.id

    WHERE m.id = ?

    LIMIT 1
");

$stmt->bind_param(
    "i",
    $match_id
);

$stmt->execute();

$result = $stmt->get_result();

$match = $result->fetch_assoc();

$stmt->close();


if (!$match) {
    die("Match not found.");
}


// =====================================================
// VARIABLES
// =====================================================

$errors = [];

$match_name =
    $match['match_name'];

$match_number =
    (int) $match['match_number'];

$match_date =
    $match['match_date'];

$map_name =
    $match['map_name'];

$room_id =
    $match['room_id'];

$room_password =
    $match['room_password'];

$status =
    $match['status'];


// =====================================================
// CONVERT DATETIME FOR HTML INPUT
// =====================================================

if (!empty($match_date)) {

    $match_date =
        date(
            'Y-m-d\TH:i',
            strtotime($match_date)
        );

}


// =====================================================
// PROCESS FORM
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submitted_token = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted_token) || !hash_equals($csrf_token, $submitted_token)) {
        $errors[] = "Security token validation failed. Please refresh the page and try again.";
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
            trim(
                $_POST['status'] ?? ''
            )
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


    // Validate and normalize the optional date/time value.
    $database_match_date = '';
    if ($match_date !== '') {
        $date_object = DateTime::createFromFormat('!Y-m-d\\TH:i', $match_date);
        $date_errors = DateTime::getLastErrors();

        if (
            $date_object === false ||
            ($date_errors !== false && ($date_errors['warning_count'] > 0 || $date_errors['error_count'] > 0)) ||
            $date_object->format('Y-m-d\\TH:i') !== $match_date
        ) {
            $errors[] = "Please enter a valid match date and time.";
        } else {
            $database_match_date = $date_object->format('Y-m-d H:i:s');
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

            AND id != ?

            LIMIT 1
        ");

        $duplicate_stmt->bind_param(
            "iii",
            $match['tournament_id'],
            $match_number,
            $match_id
        );

        $duplicate_stmt->execute();

        $duplicate_result =
            $duplicate_stmt->get_result();


        if (
            $duplicate_result->num_rows > 0
        ) {

            $errors[] =
                "This match number already exists for this tournament.";

        }


        $duplicate_stmt->close();

    }


    // =================================================
    // UPDATE MATCH
    // =================================================

    if (empty($errors)) {

        $update_stmt = $conn->prepare("
            UPDATE matches

            SET
                match_name = ?,
                match_number = ?,
                match_date = NULLIF(?, ''),
                map_name = NULLIF(?, ''),
                room_id = NULLIF(?, ''),
                room_password = NULLIF(?, ''),
                status = ?

            WHERE id = ?

            LIMIT 1
        ");


        $update_stmt->bind_param(
            "sisssssi",
            $match_name,
            $match_number,
            $database_match_date,
            $map_name,
            $room_id,
            $room_password,
            $status,
            $match_id
        );


        if ($update_stmt->execute()) {

            $update_stmt->close();

            header(
                "Location: match-view.php?id="
                . $match_id
                . "&success=updated"
            );

            exit;

        } else {

            $errors[] =
                "Failed to update match: "
                . $update_stmt->error;

            $update_stmt->close();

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
        Edit Match | INFERNO LEGEND
    </title>


    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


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


        .page-title {

            font-size: 36px;

            font-weight: 800;

        }


        .subtitle {

            color: #8fa9c7;

            margin-bottom: 25px;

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


        .form-card {

            background: #071426;

            border:
                1px solid #1c3d66;

            border-radius: 16px;

            padding: 30px;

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

    </style>

</head>


<body>


<div class="page-wrapper">

    <div class="container">


        <!-- HEADER -->

        <div class="page-title">

            <i class="bi bi-pencil-square"></i>

            Edit Match

        </div>


        <div class="subtitle">

            Update the details of this tournament match.

        </div>


        <!-- TOURNAMENT -->

        <div class="tournament-info">

            <span class="game-badge">

                <?= htmlspecialchars(
                    $match['game_name']
                ) ?>

            </span>


            <div class="tournament-name">

                <?= htmlspecialchars(
                    $match['tournament_name']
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

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">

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
                            value="<?= (int)
                                $match_number ?>"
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
                            value="<?= htmlspecialchars(
                                $map_name ?? ''
                            ) ?>"
                            placeholder="Example: Erangel"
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
                            value="<?= htmlspecialchars(
                                $room_id ?? ''
                            ) ?>"
                            placeholder="Enter room ID"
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
                            value="<?= htmlspecialchars(
                                $room_password ?? ''
                            ) ?>"
                            placeholder="Enter room password"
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

                        Save Changes

                    </button>


                    <a
                        href="match-view.php?id=<?= (int)$match_id ?>"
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