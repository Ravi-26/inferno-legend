<?php

date_default_timezone_set('Asia/Kolkata');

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
// GET TEAM ID
// ======================================================

$team_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($team_id <= 0) {
    die("Invalid team ID.");
}

// ======================================================
// GET TEAM INFORMATION
// ======================================================
// A team may have registrations in multiple tournaments.
// GROUP_CONCAT prevents duplicate team rows and displays
// all registered tournament names.

$sql = "
    SELECT
        t.id,
        t.team_name,
        t.team_logo,
        t.captain_name,
        t.captain_email,
        t.captain_mobile,
        t.status,
        t.created_at,
        g.game_name,
        COALESCE(
            GROUP_CONCAT(
                DISTINCT tr.tournament_name
                ORDER BY tr.tournament_name ASC
                SEPARATOR ', '
            ),
            'Not Registered'
        ) AS tournament_names
    FROM teams t
    LEFT JOIN games g
        ON t.game_id = g.id
    LEFT JOIN tournament_registrations trr
        ON trr.team_id = t.id
    LEFT JOIN tournaments tr
        ON tr.id = trr.tournament_id
    WHERE t.id = ?
    GROUP BY
        t.id,
        t.team_name,
        t.team_logo,
        t.captain_name,
        t.captain_email,
        t.captain_mobile,
        t.status,
        t.created_at,
        g.game_name
    LIMIT 1
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Unable to prepare team query.");
}

$stmt->bind_param("i", $team_id);

if (!$stmt->execute()) {
    $stmt->close();
    die("Unable to load team information.");
}

$result = $stmt->get_result();
$team = $result->fetch_assoc();
$stmt->close();

if (!$team) {
    die("Team not found.");
}

// ======================================================
// GET TEAM PLAYERS
// ======================================================

$players_sql = "
    SELECT
        tp.id,
        tp.role_name,
        tp.is_captain,
        tp.is_substitute,
        p.player_name,
        p.in_game_name,
        p.player_id
    FROM team_players tp
    LEFT JOIN players p
        ON tp.player_id = p.id
    WHERE tp.team_id = ?
    ORDER BY tp.id ASC
";

$players_stmt = $conn->prepare($players_sql);

if (!$players_stmt) {
    die("Unable to prepare players query.");
}

$players_stmt->bind_param("i", $team_id);

if (!$players_stmt->execute()) {
    $players_stmt->close();
    die("Unable to load team players.");
}

$players_result = $players_stmt->get_result();

// ======================================================
// STATUS
// ======================================================

$status = strtolower(trim((string) $team['status']));

$allowed_status_classes = [
    'pending',
    'approved',
    'rejected',
    'cancelled'
];

if (!in_array($status, $allowed_status_classes, true)) {
    $status = 'pending';
}

$status_label = ucfirst($status);

function e($value): string
{
    return htmlspecialchars(
        (string) ($value ?? '-'),
        ENT_QUOTES,
        'UTF-8'
    );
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

    <title>Team Details | INFERNO LEGEND</title>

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

        .container {
            max-width: 1200px;
            margin-top: 40px;
            margin-bottom: 60px;
        }

        .page-title {
            font-size: 40px;
            font-weight: 700;
        }

        .subtitle {
            color: #8da4c7;
            margin-bottom: 30px;
        }

        .card {
            background: #0b1529;
            border: 1px solid #1c3d66;
            border-radius: 15px;
            margin-bottom: 25px;
            overflow: hidden;
        }

        .card-header {
            background: #102746;
            color: #66b3ff;
            font-size: 20px;
            font-weight: bold;
            border-bottom: 1px solid #1c3d66;
            padding: 16px 20px;
        }

        .card-body {
            padding: 25px;
        }

        .info-label {
            color: #8da4c7;
            font-size: 14px;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            word-break: break-word;
        }

        .status {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .pending {
            background: #3a2d08;
            color: #ffc107;
        }

        .approved {
            background: #073b25;
            color: #20e090;
        }

        .rejected {
            background: #3b0c12;
            color: #ff6b81;
        }

        .cancelled {
            background: #303030;
            color: #bdbdbd;
        }

        .team-logo {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 15px;
            border: 2px solid #1c3d66;
            background: #102746;
        }

        .table {
            color: white;
            margin-bottom: 0;
        }

        .table thead {
            background: #102746;
        }

        .table th {
            background: #102746;
            color: #66b3ff;
            border-color: #1c3d66;
            padding: 14px;
        }

        .table td {
            background: #0b1529;
            color: white;
            border-color: #1c3d66;
            padding: 14px;
            vertical-align: middle;
        }

        .table tbody tr:hover td {
            background: #101f38;
        }

        .btn-back {
            background: #1677ff;
            color: white;
            border: none;
        }

        .btn-back:hover {
            background: #0865e5;
            color: white;
        }

        .no-players {
            padding: 30px;
            text-align: center;
            color: #8da4c7;
        }

        @media (max-width: 768px) {

            .container {
                margin-top: 20px;
            }

            .page-title {
                font-size: 32px;
            }

            .info-value {
                font-size: 16px;
            }

        }

    </style>

</head>

<body>

<div class="container">

    <div class="mb-4">

        <div class="page-title">
            Team Details
        </div>

        <div class="subtitle">
            View complete information about this registered team.
        </div>

    </div>

    <!-- TEAM INFORMATION -->

    <div class="card">

        <div class="card-header">
            Team Information
        </div>

        <div class="card-body">

            <div class="row">

                <!-- LOGO -->

                <div class="col-md-3 text-center mb-4">

                    <?php if (!empty($team['team_logo'])): ?>

                        <img
                            src="../<?= e($team['team_logo']) ?>"
                            class="team-logo"
                            alt="Team Logo"
                        >

                    <?php else: ?>

                        <div
                            class="team-logo d-flex align-items-center justify-content-center mx-auto"
                        >
                            No Logo
                        </div>

                    <?php endif; ?>

                </div>

                <!-- INFORMATION -->

                <div class="col-md-9">

                    <div class="row">

                        <div class="col-md-6">

                            <div class="info-label">
                                Team Name
                            </div>

                            <div class="info-value">
                                <?= e($team['team_name']) ?>
                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="info-label">
                                Game
                            </div>

                            <div class="info-value">
                                <?= e($team['game_name'] ?? 'Not Assigned') ?>
                            </div>

                        </div>

                        <div class="col-md-12">

                            <div class="info-label">
                                Registered Tournaments
                            </div>

                            <div class="info-value">
                                <?= e($team['tournament_names'] ?? 'Not Registered') ?>
                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="info-label">
                                Status
                            </div>

                            <div class="info-value">

                                <span class="status <?= e($status) ?>">
                                    <?= e($status_label) ?>
                                </span>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="info-label">
                                Team ID
                            </div>

                            <div class="info-value">
                                #<?= (int) $team['id'] ?>
                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="info-label">
                                Captain Name
                            </div>

                            <div class="info-value">
                                <?= e($team['captain_name']) ?>
                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="info-label">
                                Captain Email
                            </div>

                            <div class="info-value">
                                <?= e($team['captain_email']) ?>
                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="info-label">
                                Captain Mobile
                            </div>

                            <div class="info-value">
                                <?= e($team['captain_mobile']) ?>
                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="info-label">
                                Registered On
                            </div>

                            <div class="info-value">
                                <?= e($team['created_at']) ?>
                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- PLAYERS -->

    <div class="card">

        <div class="card-header">
            Registered Players
        </div>

        <div class="table-responsive">

            <table class="table">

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

                <?php if ($players_result->num_rows > 0): ?>

                    <?php $number = 1; ?>

                    <?php while ($player = $players_result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= $number++ ?>
                            </td>

                            <td>
                                <strong>
                                    <?= e($player['player_name']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= e($player['in_game_name']) ?>
                            </td>

                            <td>
                                <?= e($player['player_id']) ?>
                            </td>

                            <td>
                                <?= e($player['role_name']) ?>
                            </td>

                            <td>

                                <?php

                                if ((int) $player['is_substitute'] === 1) {
                                    echo "Substitute";
                                } elseif ((int) $player['is_captain'] === 1) {
                                    echo "Captain";
                                } else {
                                    echo "Player";
                                }

                                ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="6">

                            <div class="no-players">
                                No players found for this team.
                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

    <!-- BACK BUTTON -->

    <a
        href="teams.php"
        class="btn btn-back"
    >
        ← Back to Manage Teams
    </a>

</div>

</body>

</html>

<?php
$players_stmt->close();
?>
