<?php

date_default_timezone_set('Asia/Kolkata');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "auth-check.php";
require_once "../config/database.php";

// =====================================================
// OPTIONAL TOURNAMENT FILTER
// =====================================================
// Without tournament_id:
//     Show ALL matches, grouped into BGMI / FREE FIRE / VALORANT.
// With tournament_id:
//     Show only that tournament's matches.

$tournament_id = (int) ($_GET['tournament_id'] ?? 0);

$tournament = null;

// =====================================================
// GET SELECTED TOURNAMENT
// =====================================================

if ($tournament_id > 0) {

    $tournament_stmt = $conn->prepare("
        SELECT
            t.id,
            t.tournament_name,
            t.status,
            g.game_name,
            g.game_code
        FROM tournaments t
        INNER JOIN games g
            ON t.game_id = g.id
        WHERE t.id = ?
        LIMIT 1
    ");

    if (!$tournament_stmt) {
        die("Unable to prepare tournament query.");
    }

    $tournament_stmt->bind_param(
        "i",
        $tournament_id
    );

    if (!$tournament_stmt->execute()) {
        $tournament_stmt->close();
        die("Unable to load tournament information.");
    }

    $tournament_result =
        $tournament_stmt->get_result();

    $tournament =
        $tournament_result->fetch_assoc();

    $tournament_stmt->close();

    if (!$tournament) {
        die("Tournament not found.");
    }
}

// =====================================================
// GET MATCHES
// =====================================================

if ($tournament_id > 0) {

    $match_sql = "
        SELECT
            m.id,
            m.round_id,
            m.match_name,
            m.match_number,
            m.match_date,
            m.map_name,
            m.room_id,
            m.room_password,
            m.status,
            m.created_at,

            t.id AS tournament_id,
            t.tournament_name,

            g.game_name,
            g.game_code

        FROM matches m

        INNER JOIN tournaments t
            ON m.tournament_id = t.id

        INNER JOIN games g
            ON t.game_id = g.id

        WHERE m.tournament_id = ?

        ORDER BY
            m.match_number ASC,
            m.id ASC
    ";

} else {

    $match_sql = "
        SELECT
            m.id,
            m.round_id,
            m.match_name,
            m.match_number,
            m.match_date,
            m.map_name,
            m.room_id,
            m.room_password,
            m.status,
            m.created_at,

            t.id AS tournament_id,
            t.tournament_name,

            g.game_name,
            g.game_code

        FROM matches m

        INNER JOIN tournaments t
            ON m.tournament_id = t.id

        INNER JOIN games g
            ON t.game_id = g.id

        ORDER BY
            g.game_code ASC,
            t.tournament_name ASC,
            m.match_number ASC,
            m.id ASC
    ";
}

$match_stmt =
    $conn->prepare($match_sql);

if (!$match_stmt) {
    die("Unable to prepare matches query.");
}

if ($tournament_id > 0) {

    $match_stmt->bind_param(
        "i",
        $tournament_id
    );
}

if (!$match_stmt->execute()) {
    $match_stmt->close();
    die("Unable to load matches.");
}

$matches_result =
    $match_stmt->get_result();

// =====================================================
// GROUP MATCHES BY GAME
// =====================================================

$game_sections = [
    'BGMI' => [],
    'FREE_FIRE' => [],
    'VALORANT' => []
];

$game_labels = [
    'BGMI' => 'BGMI',
    'FREE_FIRE' => 'FREE FIRE',
    'VALORANT' => 'VALORANT'
];

while ($match = $matches_result->fetch_assoc()) {

    $game_code =
        strtoupper(
            trim(
                (string) ($match['game_code'] ?? '')
            )
        );

    // Keep compatibility with older Free Fire codes.
    if (
        $game_code === 'FREEFIRE' ||
        $game_code === 'FF'
    ) {
        $game_code = 'FREE_FIRE';
    }

    // Only the three project games are displayed.
    if (!isset($game_sections[$game_code])) {
        continue;
    }

    $game_sections[$game_code][] = $match;
}

$match_stmt->close();

// =====================================================
// HELPERS
// =====================================================

$allowed_match_statuses = [
    'scheduled',
    'live',
    'completed',
    'cancelled'
];

function h($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function game_icon(string $game_code): string
{
    switch ($game_code) {
        case 'BGMI':
            return 'bi-crosshair';

        case 'FREE_FIRE':
            return 'bi-fire';

        case 'VALORANT':
            return 'bi-shield-shaded';

        default:
            return 'bi-controller';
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
        <?= $tournament
            ? 'Matches | ' . h($tournament['tournament_name'])
            : 'All Matches | INFERNO LEGEND'
        ?>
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

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-weight: 800;
        }

        .page-header p {
            color: #8fa9c7;
        }

        .tournament-info {
            background: #0b1f3a;
            border: 1px solid #1c3d66;
            border-radius: 16px;
            padding: 22px;
            margin-bottom: 25px;
        }

        .game-badge {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 50px;
            background: #1677ff;
            color: #ffffff;
            font-size: 12px;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .tournament-name {
            font-size: 24px;
            font-weight: 800;
        }

        .game-section {
            background: #071426;
            border: 1px solid #1c3d66;
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 28px;
        }

        .game-section-header {
            padding: 20px 22px;
            background: #0b1f3a;
            border-bottom: 1px solid #1c3d66;

            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .game-section-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .game-section-title i {
            color: #4da3ff;
            font-size: 23px;
        }

        .game-section-title h2 {
            margin: 0;
            font-size: 21px;
            font-weight: 800;
        }

        .match-count {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 50px;
            background: rgba(22,119,255,0.13);
            color: #7db9ff;
            font-size: 12px;
            font-weight: 800;
        }

        .table {
            margin: 0;
            color: #ffffff;
        }

        .table thead {
            background: #0b1f3a;
        }

        .table thead th {
            color: #7db9ff;
            background: #0b1f3a;
            padding: 15px;
            border-color: #1c3d66;
            font-size: 13px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .table tbody td {
            background: #071426;
            color: #ffffff;
            padding: 15px;
            border-color:
                rgba(77,163,255,0.12);
            vertical-align: middle;
        }

        .table tbody tr:hover td {
            background: #0b1f3a;
        }

        .tournament-cell {
            color: #e2e8f0;
            font-weight: 700;
        }

        .match-name {
            font-weight: 700;
        }

        .game-cell {
            color: #7db9ff;
            font-weight: 700;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .status-scheduled {
            background: rgba(77,163,255,0.12);
            color: #4da3ff;
        }

        .status-live {
            background: rgba(34,197,94,0.12);
            color: #4ade80;
        }

        .status-completed {
            background: rgba(168,85,247,0.12);
            color: #c084fc;
        }

        .status-cancelled {
            background: rgba(239,68,68,0.12);
            color: #f87171;
        }

        .empty-game {
            padding: 35px 20px;
            text-align: center;
            color: #64748b;
        }

        .empty-game i {
            display: block;
            font-size: 34px;
            margin-bottom: 10px;
        }

        .btn-create {
            display: inline-block;
            background: #1677ff;
            color: #ffffff !important;
            border: 1px solid #1677ff;
            border-radius: 8px;
            padding: 9px 15px;
            text-decoration: none;
            font-weight: 700;
            white-space: nowrap;
        }

        .btn-create:hover {
            background: #0d63d8;
            border-color: #0d63d8;
        }

        .btn-back {
            display: inline-block;
            margin-top: 4px;
            margin-bottom: 35px;
            padding: 10px 16px;
            border: 1px solid #1677ff;
            border-radius: 8px;
            color: #4da3ff;
            text-decoration: none;
            font-weight: 700;
        }

        .btn-back:hover {
            background: #1677ff;
            color: #ffffff;
        }

        @media (max-width: 768px) {

            .page-wrapper {
                padding: 25px 12px;
            }

            .game-section-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .table {
                min-width: 900px;
            }

        }

    </style>

</head>

<body>

<div class="page-wrapper">

    <div class="container-fluid">

        <!-- HEADER -->

        <div class="page-header">

            <h1>

                <i class="bi bi-controller"></i>

                Match Management

            </h1>

            <p>

                <?= $tournament
                    ? 'Create and manage matches for this tournament.'
                    : 'All matches are separated into their respective game sections.'
                ?>

            </p>

        </div>


        <?php if ($tournament): ?>

            <!-- SELECTED TOURNAMENT -->

            <div class="tournament-info">

                <span class="game-badge">

                    <?= h(
                        $tournament['game_name']
                    ) ?>

                </span>

                <div class="tournament-name">

                    <?= h(
                        $tournament['tournament_name']
                    ) ?>

                </div>

            </div>

        <?php endif; ?>


        <!-- =================================================
             GAME SECTIONS
             ================================================= -->

        <?php foreach ($game_sections as $game_code => $game_matches): ?>

            <div class="game-section">

                <div class="game-section-header">

                    <div class="game-section-title">

                        <i
                            class="
                                bi
                                <?= h(game_icon($game_code)) ?>
                            "
                        ></i>

                        <h2>

                            <?= h(
                                $game_labels[$game_code]
                            ) ?>

                        </h2>

                    </div>


                    <div
                        class="d-flex align-items-center gap-2"
                    >

                        <span class="match-count">

                            <?= count($game_matches) ?>

                            <?= count($game_matches) === 1
                                ? 'Match'
                                : 'Matches'
                            ?>

                        </span>


                        <?php
                        if (
                            $tournament &&
                            strtoupper(
                                trim(
                                    (string)
                                    $tournament['game_code']
                                )
                            ) === $game_code
                        ):
                        ?>

                            <a
                                href="match-create.php?tournament_id=<?= (int) $tournament_id ?>"
                                class="btn-create"
                            >

                                <i class="bi bi-plus-circle"></i>

                                Create Match

                            </a>

                        <?php endif; ?>

                    </div>

                </div>


                <?php if (!empty($game_matches)): ?>

                    <div class="table-responsive">

                        <table class="table">

                            <thead>

                                <tr>

                                    <th>#</th>

                                    <th>Match</th>

                                    <?php if (!$tournament): ?>

                                        <th>Tournament</th>

                                    <?php endif; ?>

                                    <th>Date &amp; Time</th>

                                    <th>Map</th>

                                    <th>Status</th>

                                    <th>Action</th>

                                </tr>

                            </thead>


                            <tbody>

                            <?php foreach ($game_matches as $match): ?>

                                <?php

                                $raw_status =
                                    strtolower(
                                        trim(
                                            (string)
                                            $match['status']
                                        )
                                    );

                                $match_status =
                                    in_array(
                                        $raw_status,
                                        $allowed_match_statuses,
                                        true
                                    )
                                        ? $raw_status
                                        : 'scheduled';

                                ?>

                                <tr>

                                    <td>

                                        <?= (int)
                                            $match['match_number'] ?>

                                    </td>


                                    <td class="match-name">

                                        <?= h(
                                            $match['match_name']
                                        ) ?>

                                    </td>


                                    <?php if (!$tournament): ?>

                                        <td class="tournament-cell">

                                            <?= h(
                                                $match['tournament_name']
                                            ) ?>

                                        </td>

                                    <?php endif; ?>


                                    <td>

                                        <?php

                                        if (
                                            !empty(
                                                $match['match_date']
                                            )
                                        ) {

                                            $timestamp =
                                                strtotime(
                                                    (string)
                                                    $match['match_date']
                                                );

                                            if (
                                                $timestamp !== false
                                            ) {

                                                echo h(
                                                    date(
                                                        'd M Y, h:i A',
                                                        $timestamp
                                                    )
                                                );

                                            } else {

                                                echo '<span style="color:#64748b;">Invalid date</span>';

                                            }

                                        } else {

                                            echo '<span style="color:#64748b;">Not scheduled</span>';

                                        }

                                        ?>

                                    </td>


                                    <td>

                                        <?php if (
                                            !empty(
                                                $match['map_name']
                                            )
                                        ): ?>

                                            <?= h(
                                                $match['map_name']
                                            ) ?>

                                        <?php else: ?>

                                            <span
                                                style="color:#64748b;"
                                            >
                                                —
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <span
                                            class="status-badge status-<?= h($match_status) ?>"
                                        >

                                            <?= h(
                                                $match_status
                                            ) ?>

                                        </span>

                                    </td>


                                    <td>

                                        <a
                                            href="match-view.php?id=<?= (int) $match['id'] ?>"
                                            class="
                                                btn
                                                btn-sm
                                                btn-outline-primary
                                            "
                                        >

                                            <i class="bi bi-eye"></i>

                                            View

                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="empty-game">

                        <i
                            class="
                                bi
                                <?= h(game_icon($game_code)) ?>
                            "
                        ></i>

                        <div>
                            No <?= h(
                                $game_labels[$game_code]
                            ) ?> matches created yet.
                        </div>

                    </div>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>


        <!-- BACK TO DASHBOARD -->

        <div class="text-center">

            <a
                href="index.php"
                class="btn-back"
            >

                <i class="bi bi-arrow-left"></i>

                Back to Admin Dashboard

            </a>

        </div>

    </div>

</div>

</body>

</html>
