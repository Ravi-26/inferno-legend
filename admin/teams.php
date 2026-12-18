<style>
    .btn-success {
    margin-right: 5px;
    }

    .btn-danger {
    margin-left: 5px;
    }
</style>


<?php

date_default_timezone_set('Asia/Kolkata');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../config/database.php";

// Check admin login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Get all teams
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
        tournament_list.tournament_name

    FROM teams t

    LEFT JOIN games g
        ON t.game_id = g.id

    LEFT JOIN (
        SELECT
            tr.team_id,
            GROUP_CONCAT(
                DISTINCT tn.tournament_name
                ORDER BY tn.tournament_name
                SEPARATOR ', '
            ) AS tournament_name
        FROM tournament_registrations tr
        INNER JOIN tournaments tn
            ON tr.tournament_id = tn.id
        GROUP BY tr.team_id
    ) AS tournament_list
        ON t.id = tournament_list.team_id

    ORDER BY t.id DESC
";

$result = $conn->query($sql);

if (!$result) {
    error_log("Teams query failed: " . $conn->error);
    die("Unable to load teams right now. Please try again later.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Teams | INFERNO LEGEND</title>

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
            margin-top: 40px;
        }

        .page-title {
            font-size: 42px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .page-subtitle {
            color: #8da4c7;
            margin-bottom: 30px;
        }

        .card {
            background: #0b1529;
            border: 1px solid #1c3d66;
            border-radius: 15px;
            overflow: hidden;
        }

        .table {
            margin-bottom: 0;
            color: white;
        }

        .table thead {
            background: #102746;
        }

        .table th {
            color: #66b3ff;
            border-color: #1c3d66;
            padding: 15px;
        }

        .table td {
            border-color: #1c3d66;
            padding: 15px;
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: #101f38;
        }

        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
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

        .btn-view {
            background: #1677ff;
            color: white;
            border: none;
        }

        .btn-view:hover {
            background: #0865e5;
            color: white;
        }

        .empty-message {
            padding: 40px;
            text-align: center;
            color: #8da4c7;
        }

        .btn-dashboard {
            display: inline-block;
            background: #1677ff;
            color: #ffffff !important;
            border: 1px solid #1677ff;
            border-radius: 8px;
            padding: 10px 18px;
            font-weight: 700;
            text-decoration: none;
            transition: 0.2s;
        }

        .btn-dashboard:hover {
            background: #0d63d8;
            border-color: #0d63d8;
            color: #ffffff !important;
        }

    </style>

</head>

<body>

<div class="container">

    <div class="mb-4">

        <div class="page-title">
            Manage Teams
        </div>

        <div class="page-subtitle">
            View and manage all registered esports teams.
        </div>

    </div>


    <div class="card">

        <div class="table-responsive">

            <table class="table">

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Team Name</th>

                        <th>Game</th>

                        <th>Tournament</th>

                        <th>Captain</th>

                        <th>Email</th>

                        <th>Mobile</th>

                        <th>Status</th>

                        <th>Registered</th>

                        <th>Action</th>

                    </tr>

                </thead>

                <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($team = $result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= (int)$team['id'] ?>
                            </td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($team['team_name'], ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($team['game_name'] ?? 'Not Assigned', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($team['tournament_name'] ?? 'Not Assigned', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($team['captain_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($team['captain_email'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($team['captain_mobile'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>

                                <?php

                                $status =
                                    strtolower(
                                        (string) ($team['status'] ?? 'pending')
                                    );

                                ?>

                                <span class="status <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">

                                    <?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?>

                                </span>

                            </td>

                            <td>
                                <?= htmlspecialchars($team['created_at'] ?? '-', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>

                                <?php if ($status === 'pending'): ?>

                                    <form
                                        action="team-action.php"
                                        method="POST"
                                        style="display:inline;"
                                    >

                                        <input
                                            type="hidden"
                                            name="team_id"
                                            value="<?= (int)$team['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="approve"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-success"
                                        >
                                            Approve
                                        </button>

                                    </form>


                                    <form
                                        action="team-action.php"
                                        method="POST"
                                        style="display:inline;"
                                    >

                                        <input
                                            type="hidden"
                                            name="team_id"
                                            value="<?= (int)$team['id'] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="reject"
                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-danger"
                                        >
                                            Reject
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <a
                                        href="team-view.php?id=<?= (int)$team['id'] ?>"
                                        class="btn btn-sm btn-view"
                                    >
                                        View
                                    </a>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="10">

                            <div class="empty-message">

                                No teams have been registered yet.

                            </div>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- BACK TO ADMIN DASHBOARD -->

    <div class="text-center mt-4 mb-5">

        <a
            href="index.php"
            class="btn-dashboard"
        >

            <i class="bi bi-arrow-left"></i>

            Back to Admin Dashboard

        </a>

    </div>

</div>

</body>

</html>