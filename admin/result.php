<?php

date_default_timezone_set('Asia/Kolkata');

require_once 'auth-check.php';
require_once '../config/database.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$sql = "
    SELECT
        m.id,
        m.match_name,
        m.match_number,
        m.match_date,
        m.map_name,
        m.status,
        t.tournament_name,
        g.game_name,
        g.game_code,
        (SELECT COUNT(*) FROM match_teams mt WHERE mt.match_id = m.id) AS team_count,
        (SELECT COUNT(*) FROM match_results mr WHERE mr.match_id = m.id) AS result_count
    FROM matches m
    INNER JOIN tournaments t ON t.id = m.tournament_id
    INNER JOIN games g ON g.id = t.game_id
    ORDER BY
        CASE g.game_code
            WHEN 'BGMI' THEN 1
            WHEN 'FREE_FIRE' THEN 2
            WHEN 'FREEFIRE' THEN 2
            WHEN 'FF' THEN 2
            WHEN 'VALORANT' THEN 3
            ELSE 4
        END,
        m.match_date IS NULL,
        m.match_date DESC,
        m.id DESC
";

$result = $conn->query($sql);

if (!$result) {
    error_log('Result page query failed: ' . $conn->error);
    exit('Unable to load results.');
}

$matches = [
    'BGMI' => [],
    'FREE_FIRE' => [],
    'VALORANT' => []
];

while ($row = $result->fetch_assoc()) {
    $code = strtoupper(trim($row['game_code']));

    if ($code === 'FREEFIRE' || $code === 'FF') {
        $code = 'FREE_FIRE';
    }

    if (isset($matches[$code])) {
        $matches[$code][] = $row;
    }
}

function game_name($code) {
    if ($code === 'FREE_FIRE') {
        return 'FREE FIRE';
    }

    return $code;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results Management | INFERNO LEGEND</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            margin: 0;
            background: #020617;
            color: #fff;
            font-family: Arial, sans-serif;
        }

        .page {
            padding: 40px 20px 70px;
        }

        .title {
            font-size: 38px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #8fa9c7;
            margin-bottom: 30px;
        }

        .game-section {
            margin-bottom: 35px;
        }

        .game-header {
            background: #0b1f3a;
            border: 1px solid #1c3d66;
            border-radius: 14px 14px 0 0;
            padding: 16px 20px;
        }

        .game-header h2 {
            font-size: 22px;
            font-weight: 800;
            margin: 0;
        }

        .game-count {
            color: #7db9ff;
            font-size: 13px;
            margin-top: 4px;
        }

        .table-box {
            overflow-x: auto;
            border: 1px solid #1c3d66;
            border-top: 0;
            border-radius: 0 0 14px 14px;
        }

        .table {
            min-width: 1050px;
            margin: 0;
        }

        .table th {
            background: #102746;
            color: #7db9ff;
            border-color: #1c3d66;
            font-size: 12px;
            padding: 14px;
            white-space: nowrap;
        }

        .table td {
            background: #071426;
            color: #fff;
            border-color: #1c3d66;
            padding: 14px;
            vertical-align: middle;
        }

        .table tbody tr:hover td {
            background: #0b1f3a;
        }

        .match-name {
            font-weight: 700;
        }

        .muted {
            color: #8fa9c7;
            font-size: 12px;
        }

        .badge-custom {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .scheduled { background: #3a2d08; color: #ffc107; }
        .live { background: #3a1010; color: #ff8d8d; }
        .completed { background: #073b25; color: #20e090; }
        .cancelled { background: #301020; color: #ff9ac7; }
        .pending { background: #3a2d08; color: #ffc107; }
        .partial { background: #102746; color: #66b3ff; }
        .done { background: #073b25; color: #20e090; }
        .none { background: #1e293b; color: #cbd5e1; }

        .btn-result,
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            text-decoration: none;
            font-weight: 700;
            border-radius: 9px;
        }

        .btn-result {
            background: #1677ff;
            color: #fff;
            border: 1px solid #1677ff;
            padding: 8px 12px;
        }

        .btn-result:hover,
        .btn-back:hover {
            background: #0d63d8;
            color: #fff;
            border-color: #0d63d8;
        }

        .btn-back {
            margin-top: 25px;
            background: #1677ff;
            color: #fff;
            border: 1px solid #1677ff;
            padding: 11px 18px;
        }

        .empty {
            padding: 30px;
            text-align: center;
            color: #8fa9c7;
            border: 1px solid #1c3d66;
            border-top: 0;
            border-radius: 0 0 14px 14px;
            background: #071426;
        }
    </style>
</head>
<body>

<div class="page">
    <div class="container-fluid">

        <h1 class="title">Results Management</h1>
        <p class="subtitle">Manage results for all INFERNO LEGEND matches.</p>

        <?php foreach ($matches as $code => $game_matches): ?>
            <section class="game-section">
                <div class="game-header">
                    <h2><?= e(game_name($code)) ?></h2>
                    <div class="game-count">
                        <?= count($game_matches) ?> match<?= count($game_matches) === 1 ? '' : 'es' ?>
                    </div>
                </div>

                <?php if (empty($game_matches)): ?>
                    <div class="empty">No matches available for <?= e(game_name($code)) ?>.</div>
                <?php else: ?>
                    <div class="table-box">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Match</th>
                                    <th>Tournament</th>
                                    <th>Date</th>
                                    <th>Map</th>
                                    <th>Teams</th>
                                    <th>Results</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($game_matches as $match): ?>
                                <?php
                                $teams = (int)$match['team_count'];
                                $results = (int)$match['result_count'];

                                if ($teams === 0) {
                                    $result_text = 'No Teams';
                                    $result_class = 'none';
                                } elseif ($results === 0) {
                                    $result_text = 'Not Entered';
                                    $result_class = 'pending';
                                } elseif ($results < $teams) {
                                    $result_text = 'Partial';
                                    $result_class = 'partial';
                                } else {
                                    $result_text = 'Completed';
                                    $result_class = 'done';
                                }

                                $status = strtolower((string)$match['status']);
                                $date = !empty($match['match_date'])
                                    ? date('d M Y, h:i A', strtotime($match['match_date']))
                                    : 'Not scheduled';
                                ?>

                                <tr>
                                    <td>#<?= (int)$match['id'] ?></td>
                                    <td>
                                        <div class="match-name"><?= e($match['match_name']) ?></div>
                                        <?php if (!empty($match['match_number'])): ?>
                                            <div class="muted">Match No: <?= (int)$match['match_number'] ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($match['tournament_name']) ?></td>
                                    <td><?= e($date) ?></td>
                                    <td><?= !empty($match['map_name']) ? e($match['map_name']) : '—' ?></td>
                                    <td><?= $teams ?></td>
                                    <td><?= $results ?></td>
                                    <td>
                                        <span class="badge-custom <?= e($status) ?>">
                                            <?= e(strtoupper($status)) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge-custom <?= e($result_class) ?>">
                                            <?= e($result_text) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a class="btn-result" href="match-results.php?match_id=<?= (int)$match['id'] ?>">
                                            <i class="bi bi-pencil-square"></i>
                                            Manage Results
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>

        <a class="btn-back" href="index.php">
            <i class="bi bi-arrow-left"></i>
            Back to Admin Dashboard
        </a>

    </div>
</div>

</body>
</html>
