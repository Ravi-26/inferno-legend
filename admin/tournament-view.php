<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once "auth-check.php";
require_once "../config/database.php";

$page_title = "Tournament Details";


// =====================================================
// GET TOURNAMENT ID
// =====================================================

if (!isset($_GET['id']) || !is_scalar($_GET['id']) || !ctype_digit((string) $_GET['id']) || (int) $_GET['id'] <= 0) {
    die("Invalid tournament ID.");
}

$tournament_id = (int) $_GET['id'];


// =====================================================
// FETCH TOURNAMENT
// =====================================================

$sql = "
    SELECT
        tournaments.*,
        games.game_name,
        games.game_code
    FROM tournaments
    INNER JOIN games
        ON tournaments.game_id = games.id
    WHERE tournaments.id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    error_log("Tournament details query prepare failed: " . $conn->error);
    http_response_code(500);
    die("Unable to load tournament details. Please try again later.");
}

$stmt->bind_param("i", $tournament_id);

$stmt->execute();

$result = $stmt->get_result();

$tournament = $result->fetch_assoc();

$stmt->close();


// =====================================================
// CHECK TOURNAMENT EXISTS
// =====================================================

if (!$tournament) {
    die("Tournament not found.");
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
        <?= htmlspecialchars((string) $tournament['tournament_name'], ENT_QUOTES, 'UTF-8') ?>
        | INFERNO LEGEND
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #050b18;
            color: #ffffff;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 1100px;
        }

        .page-title {
            font-size: 42px;
            font-weight: 700;
        }

        .subtitle {
            color: #8da4c7;
        }

        .tournament-card {
            background: #0b1529;
            border: 1px solid #1c3d66;
            border-radius: 16px;
            overflow: hidden;
        }

        .card-header-custom {
            background: #102746;
            padding: 25px;
            border-bottom: 1px solid #1c3d66;
        }

        .game-badge {
            display: inline-block;
            background: #1677ff;
            color: #ffffff;
            padding: 7px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .tournament-name {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .info-box {
            background: #081326;
            border: 1px solid #1c3d66;
            border-radius: 12px;
            padding: 20px;
            height: 100%;
        }

        .info-label {
            color: #8da4c7;
            font-size: 14px;
            margin-bottom: 7px;
        }

        .info-value {
            color: #ffffff;
            font-size: 18px;
            font-weight: 600;
        }

.status {
    display: inline-block;
    padding: 7px 14px;
    border-radius: 20px;
    font-weight: 700;
    font-size: 13px;
}


/* REGISTRATION OPEN */

.status-open {
    background: #073b25;
    color: #20e090;
}


/* REGISTRATION CLOSED */

.status-closed {
    background: rgba(239, 68, 68, 0.15);
    color: #ff5c5c;
    border: 1px solid rgba(239, 68, 68, 0.35);
}

        .btn-back {
            background: transparent;
            border: 1px solid #1677ff;
            color: #66b3ff;
        }

        .btn-back:hover {
            background: #1677ff;
            color: #ffffff;
        }

/* =====================================================
   TOURNAMENT CONTROL BUTTONS
   ===================================================== */

.tournament-controls {

    margin-top: 25px;

    padding: 20px;

    background: #081326;

    border: 1px solid #1c3d66;

    border-radius: 12px;

}


.control-title {

    color: #8da4c7;

    font-size: 14px;

    margin-bottom: 12px;

}


.btn-control {

    border-radius: 8px;

    padding: 10px 18px;

    font-weight: 700;

    text-decoration: none;

    display: inline-block;

    transition: 0.2s;

}


/* CLOSE REGISTRATION */

.btn-close-registration {

    background: rgba(239, 68, 68, 0.12);

    border: 1px solid #ef4444;

    color: #f87171;

}


.btn-close-registration:hover {

    background: #ef4444;

    color: #ffffff;

}


/* OPEN REGISTRATION */

.btn-open-registration {

    background: rgba(34, 197, 94, 0.12);

    border: 1px solid #22c55e;

    color: #4ade80;

}


.btn-open-registration:hover {

    background: #22c55e;

    color: #ffffff;

}


/* SUCCESS MESSAGE */

.action-success {

    margin-bottom: 20px;

    padding: 12px 16px;

    border-radius: 8px;

    background: rgba(34, 197, 94, 0.12);

    border: 1px solid rgba(34, 197, 94, 0.35);

    color: #4ade80;

}

    </style>

</head>


<body>


<div class="container py-5">

<?php

if (isset($_GET['success'])) {

    $success = $_GET['success'];

    if ($success === 'open_registration') {

        $message = "Registration has been opened successfully.";

    } elseif ($success === 'close_registration') {

        $message = "Registration has been closed successfully.";

    } else {

        $message = "";

    }


    if ($message !== "") {

?>

        <div class="action-success">

            <i class="bi bi-check-circle-fill"></i>

            <?= htmlspecialchars($message) ?>

        </div>

<?php

    }

}

?>

    <!-- PAGE HEADER -->

    <div class="mb-4">

        <div class="page-title">
            Tournament Details
        </div>

        <div class="subtitle">
            View information about this tournament.
        </div>

    </div>


    <!-- TOURNAMENT CARD -->

    <div class="tournament-card">


        <div class="card-header-custom">

            <div class="game-badge">

                <?= htmlspecialchars((string) $tournament['game_name'], ENT_QUOTES, 'UTF-8') ?>

            </div>


            <div class="tournament-name">

                <?= htmlspecialchars(
                    $tournament['tournament_name']
                ) ?>

            </div>


            <div class="subtitle">

                Tournament ID:
                #<?= (int)$tournament['id'] ?>

            </div>

        </div>


        <div class="p-4">


            <div class="row g-4">


                <!-- GAME -->

                <div class="col-md-4">

                    <div class="info-box">

                        <div class="info-label">
                            Game
                        </div>

                        <div class="info-value">

                            <?= htmlspecialchars(
                                (string) $tournament['game_name'], ENT_QUOTES, 'UTF-8'
                            ) ?>

                        </div>

                    </div>

                </div>


                <!-- TYPE -->

                <div class="col-md-4">

                    <div class="info-box">

                        <div class="info-label">
                            Tournament Type
                        </div>

                        <div class="info-value">

                            <?= htmlspecialchars(
                                (string) $tournament['tournament_type'], ENT_QUOTES, 'UTF-8'
                            ) ?>

                        </div>

                    </div>

                </div>


                <!-- STATUS -->

                <div class="col-md-4">

                    <div class="info-box">

                        <div class="info-label">
                            Status
                        </div>

                        <div class="info-value">

                           <span class="status <?= 
                             $tournament['status'] === 'registration_open'
                               ? 'status-open'
                               : 'status-closed'
                            ?>">

                                <?= htmlspecialchars(
                                    str_replace(
                                        '_',
                                        ' ',
                                        strtoupper(
                                            (string) $tournament['status']
                                        )
                                    ),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>

                            </span>

                        </div>

                    </div>

                </div>


                <!-- MAX TEAMS -->

                <div class="col-md-4">

                    <div class="info-box">

                        <div class="info-label">
                            Maximum Teams
                        </div>

                        <div class="info-value">

                            <?= (int)$tournament['max_teams'] ?>

                        </div>

                    </div>

                </div>


                <!-- MAX PLAYERS -->

                <div class="col-md-4">

                    <div class="info-box">

                        <div class="info-label">
                            Maximum Players
                        </div>

                        <div class="info-value">

                            <?= (int)$tournament['max_players'] ?>

                        </div>

                    </div>

                </div>


                <!-- GAME CODE -->

                <div class="col-md-4">

                    <div class="info-box">

                        <div class="info-label">
                            Game Code
                        </div>

                        <div class="info-value">

                            <?= htmlspecialchars(
                                (string) $tournament['game_code'], ENT_QUOTES, 'UTF-8'
                            ) ?>

                        </div>

                    </div>

                </div>


            </div>


<!-- =================================================
     TOURNAMENT CONTROLS
     ================================================= -->

<div class="tournament-controls">

    <div class="control-title">

        <i class="bi bi-sliders"></i>

        Tournament Registration Control

    </div>


    <?php if ($tournament['status'] === 'registration_open') { ?>


        <!-- CLOSE REGISTRATION -->

        <form
            action="tournament-action.php"
            method="POST"
            style="display:inline;"
        >

            <input
                type="hidden"
                name="tournament_id"
                value="<?= (int)$tournament['id'] ?>"
            >

            <input
                type="hidden"
                name="action"
                value="close_registration"
            >

            <button
                type="submit"
                class="btn-control btn-close-registration"
                onclick="
                    return confirm(
                        'Are you sure you want to close registration for this tournament?'
                    );
                "
            >

                <i class="bi bi-lock-fill"></i>

                Close Registration

            </button>

        </form>


    <?php } elseif ($tournament['status'] === 'registration_closed') { ?>


        <!-- OPEN REGISTRATION -->

        <form
            action="tournament-action.php"
            method="POST"
            style="display:inline;"
        >

            <input
                type="hidden"
                name="tournament_id"
                value="<?= (int)$tournament['id'] ?>"
            >

            <input
                type="hidden"
                name="action"
                value="open_registration"
            >

            <button
                type="submit"
                class="btn-control btn-open-registration"
                onclick="
                    return confirm(
                        'Are you sure you want to open registration for this tournament?'
                    );
                "
            >

                <i class="bi bi-unlock-fill"></i>

                Open Registration

            </button>

        </form>


    <?php } else { ?>
        <p class="mb-0">Registration controls are unavailable for this tournament status.</p>
    <?php } ?>


</div>


<!-- BACK BUTTON -->

<div class="mt-4">

    <a
        href="tournaments.php"
        class="btn btn-back"
    >

        ← Back to Tournaments

    </a>
<a
    href="leaderboard.php?id=<?= (int)$tournament['id'] ?>"
    style="
        display:inline-block;
        padding:10px 16px;
        background:#1677ff;
        color:#ffffff;
        border-radius:8px;
        text-decoration:none;
        font-weight:700;
        margin-left:8px;
    "
>
    <i class="bi bi-trophy-fill"></i>
    Leaderboard
</a>
</div>

        </div>

    </div>


</div>


</body>

</html>