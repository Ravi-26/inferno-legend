<?php

require_once "auth-check.php";
require_once "../config/database.php";

// Start session safely and generate a CSRF token for registration actions.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = "Registration Details";


// =====================================================
// GET REGISTRATION ID
// =====================================================

if (
    !isset($_GET['id']) ||
    !is_numeric($_GET['id'])
) {

    die("Invalid registration ID.");

}

$registration_id = (int) $_GET['id'];


// =====================================================
// GET REGISTRATION DETAILS
// =====================================================

$sql = "
    SELECT
        tr.id AS registration_id,
        tr.registration_status,
        tr.registration_date,
        tr.approved_at,

        t.id AS team_id,
        t.team_name,
        t.team_logo,
        t.captain_name,
        t.captain_email,
        t.captain_mobile,
        t.status AS team_status,

        tournaments.id AS tournament_id,
        tournaments.tournament_name,
        tournaments.tournament_type,
        tournaments.max_teams,
        tournaments.max_players,

        games.game_name,
        games.game_code

    FROM tournament_registrations tr

    INNER JOIN teams t
        ON tr.team_id = t.id

    INNER JOIN tournaments
        ON tr.tournament_id = tournaments.id

    INNER JOIN games
        ON tournaments.game_id = games.id

    WHERE tr.id = ?

    LIMIT 1
";


$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "i",
    $registration_id
);

$stmt->execute();

$result = $stmt->get_result();

$registration = $result->fetch_assoc();

$stmt->close();


if (!$registration) {

    die("Registration not found.");

}


// =====================================================
// GET PLAYERS
// =====================================================

$player_sql = "
    SELECT
        p.player_name,
        p.in_game_name,
        p.player_id,
        p.email,
        p.mobile,

        tp.role_name,
        tp.is_captain,
        tp.is_substitute

    FROM team_players tp

    INNER JOIN players p
        ON tp.player_id = p.id

    WHERE tp.team_id = ?

    ORDER BY tp.id ASC
";


$player_stmt = $conn->prepare($player_sql);

$player_stmt->bind_param(
    "i",
    $registration['team_id']
);

$player_stmt->execute();

$players_result = $player_stmt->get_result();


// =====================================================
// STATUS
// =====================================================

$status = strtolower(
    $registration['registration_status']
);

$status_class = "pending";

if ($status === "approved") {

    $status_class = "approved";

}

elseif ($status === "rejected") {

    $status_class = "rejected";

}

elseif ($status === "cancelled") {

    $status_class = "cancelled";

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
        Registration Details | INFERNO LEGEND
    </title>


    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <style>

        body {

            background: #050b18;

            color: white;

            font-family: Arial, sans-serif;

        }


        .page-container {

            max-width: 1200px;

            margin: auto;

            padding: 50px 20px;

        }


        .registration-card {

            background: #0b1529;

            border: 1px solid #1c3d66;

            border-radius: 18px;

            margin-bottom: 25px;

            overflow: hidden;

        }


        .card-header {

            background: #102746;

            border-bottom: 1px solid #1c3d66;

            padding: 25px;

        }


        .card-body {

            padding: 25px;

        }


        .section-title {

            color: #66b3ff;

            font-weight: 700;

            margin-bottom: 20px;

        }


        .info-label {

            color: #8da4c7;

            font-size: 14px;

            margin-bottom: 5px;

        }


        .info-value {

            color: white;

            font-size: 18px;

            font-weight: 600;

            margin-bottom: 20px;

        }


        .game-badge {

            display: inline-block;

            background: #1677ff;

            color: white;

            padding: 8px 16px;

            border-radius: 20px;

            font-weight: bold;

        }


        .status {

            display: inline-block;

            padding: 8px 16px;

            border-radius: 20px;

            font-weight: bold;

            text-transform: uppercase;

        }


        .pending {

            background: #664d03;

            color: #ffc107;

        }


        .approved {

            background: #064e3b;

            color: #00ff9d;

        }


        .rejected {

            background: #5c1b1b;

            color: #ff6b6b;

        }


        .cancelled {

            background: #333;

            color: #aaa;

        }


        .admin-table {

            color: white;

            margin-bottom: 0;

        }


        .admin-table th {

            background: #102746;

            color: #66b3ff;

            border-color: #1c3d66;

        }


        .admin-table td {

            background: #0b1529;

            color: white;

            border-color: #1c3d66;

            vertical-align: middle;

        }


        .btn-back {

            border: 1px solid #1677ff;

            color: #66b3ff;

        }


        .btn-back:hover {

            background: #1677ff;

            color: white;

        }


        .btn-approve {

            background: #00a86b;

            border: none;

            color: white;

        }


        .btn-approve:hover {

            background: #008f5a;

            color: white;

        }


        .btn-reject {

            background: #dc3545;

            border: none;

            color: white;

        }


        .btn-reject:hover {

            background: #bb2d3b;

            color: white;

        }

    </style>

</head>


<body>


<div class="page-container">


    <!-- PAGE HEADER -->

    <div class="mb-4">

        <div class="info-label">
            ADMIN PANEL
        </div>

        <h1>
            Registration Details
        </h1>

        <p style="color:#8da4c7;">
            Review the registered team and player information.
        </p>

    </div>


    <!-- =================================================
         TOURNAMENT INFORMATION
         ================================================= -->

    <div class="registration-card">

        <div class="card-header">

            <span class="game-badge">

                <?= htmlspecialchars(
                    $registration['game_name']
                ) ?>

            </span>


            <h2 class="mt-3 mb-2">

                <?= htmlspecialchars(
                    $registration['tournament_name']
                ) ?>

            </h2>


            <div style="color:#8da4c7;">

                Registration ID:

                <strong>

                    #<?= $registration['registration_id'] ?>

                </strong>

            </div>

        </div>


        <div class="card-body">

            <div class="row">

                <div class="col-md-4">

                    <div class="info-label">
                        Game
                    </div>

                    <div class="info-value">

                        <?= htmlspecialchars(
                            $registration['game_name']
                        ) ?>

                    </div>

                </div>


                <div class="col-md-4">

                    <div class="info-label">
                        Tournament Type
                    </div>

                    <div class="info-value">

                        <?= htmlspecialchars(
                            $registration['tournament_type']
                        ) ?>

                    </div>

                </div>


                <div class="col-md-4">

                    <div class="info-label">
                        Registration Status
                    </div>

                    <div>

                        <span class="status <?= $status_class ?>">

                            <?= htmlspecialchars(
                                $registration['registration_status']
                            ) ?>

                        </span>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- =================================================
         TEAM INFORMATION
         ================================================= -->

    <div class="registration-card">

        <div class="card-header">

            <h3 class="section-title mb-0">
                Team Information
            </h3>

        </div>


        <div class="card-body">

            <div class="row">


                <div class="col-md-6">

                    <div class="info-label">
                        Team Name
                    </div>

                    <div class="info-value">

                        <?= htmlspecialchars(
                            $registration['team_name']
                        ) ?>

                    </div>

                </div>


                <div class="col-md-6">

                    <div class="info-label">
                        Team Status
                    </div>

                    <div class="info-value">

                        <?= htmlspecialchars(
                            $registration['team_status']
                        ) ?>

                    </div>

                </div>


                <div class="col-md-4">

                    <div class="info-label">
                        Captain Name
                    </div>

                    <div class="info-value">

                        <?= htmlspecialchars(
                            $registration['captain_name']
                        ) ?>

                    </div>

                </div>


                <div class="col-md-4">

                    <div class="info-label">
                        Captain Email
                    </div>

                    <div class="info-value">

                        <?= htmlspecialchars(
                            $registration['captain_email']
                        ) ?>

                    </div>

                </div>


                <div class="col-md-4">

                    <div class="info-label">
                        Captain Mobile
                    </div>

                    <div class="info-value">

                        <?= htmlspecialchars(
                            $registration['captain_mobile']
                        ) ?>

                    </div>

                </div>


            </div>

        </div>

    </div>


    <!-- =================================================
         PLAYER INFORMATION
         ================================================= -->

    <div class="registration-card">

        <div class="card-header">

            <h3 class="section-title mb-0">
                Registered Players
            </h3>

        </div>


        <div class="table-responsive">

            <table class="table admin-table">

                <thead>

                    <tr>

                        <th>#</th>

                        <th>Player Name</th>

                        <th>In-Game Name</th>

                        <th>Player UID</th>

                        <th>Role</th>

                        <th>Type</th>

                    </tr>

                </thead>


                <tbody>

                <?php

                $number = 1;

                while (
                    $player = $players_result->fetch_assoc()
                ) {

                ?>

                    <tr>

                        <td>
                            <?= $number ?>
                        </td>


                        <td>

                            <strong>

                                <?= htmlspecialchars(
                                    $player['player_name']
                                ) ?>

                            </strong>

                        </td>


                        <td>

                            <?= htmlspecialchars(
                                $player['in_game_name']
                            ) ?>

                        </td>


                        <td>

                            <?= htmlspecialchars(
                                $player['player_id']
                            ) ?>

                        </td>


                        <td>

                            <?= htmlspecialchars(
                                $player['role_name']
                            ) ?>

                        </td>


                        <td>

                            <?php

                            if (
                                (int)$player['is_substitute'] === 1
                            ) {

                                echo "Substitute";

                            }

                            elseif (
                                (int)$player['is_captain'] === 1
                            ) {

                                echo "Captain";

                            }

                            else {

                                echo "Player";

                            }

                            ?>

                        </td>

                    </tr>


                <?php

                    $number++;

                }

                ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- =================================================
         ACTIONS
         ================================================= -->

    <div class="registration-card">

        <div class="card-body">

            <h3 class="section-title">
                Registration Action
            </h3>


            <?php

            if (
                $registration['registration_status']
                ===
                'pending'
            ) {

            ?>

                <div class="d-flex gap-2">


                    <form
                        action="registration-action.php"
                        method="POST"
                    >

                        <input
                            type="hidden"
                            name="registration_id"
                            value="<?= $registration_id ?>"
                        >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="approve"
                        >

                        <button
                            type="submit"
                            class="btn btn-approve"
                        >

                            ✓ Approve Registration

                        </button>

                    </form>


                    <form
                        action="registration-action.php"
                        method="POST"
                    >

                        <input
                            type="hidden"
                            name="registration_id"
                            value="<?= $registration_id ?>"
                        >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="reject"
                        >

                        <button
                            type="submit"
                            class="btn btn-reject"
                        >

                            ✕ Reject Registration

                        </button>

                    </form>


                </div>

            <?php

            }

            else {

            ?>

                <p style="color:#8da4c7;">

                    This registration has already been processed.

                </p>

            <?php

            }

            ?>


            <a
                href="tournament-registrations.php"
                class="btn btn-back mt-3"
            >

                ← Back to Registrations

            </a>

        </div>

    </div>


</div>


</body>

</html>