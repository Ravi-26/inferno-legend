<?php

date_default_timezone_set('Asia/Kolkata');

session_start();

require_once "auth-check.php";
require_once "../config/database.php";


// =====================================================
// GET TOURNAMENT ID
// =====================================================

$tournament_id = (int) ($_GET['id'] ?? 0);

if ($tournament_id <= 0) {

    die("Invalid tournament ID.");

}


// =====================================================
// GET TOURNAMENT DETAILS
// =====================================================

$stmt = $conn->prepare("
    SELECT
        t.id,
        t.tournament_name,
        g.game_name,
        g.game_code

    FROM tournaments t

    INNER JOIN games g
        ON t.game_id = g.id

    WHERE t.id = ?

    LIMIT 1
");

$stmt->bind_param(
    "i",
    $tournament_id
);

$stmt->execute();

$result = $stmt->get_result();

$tournament = $result->fetch_assoc();

$stmt->close();


if (!$tournament) {

    die("Tournament not found.");

}


// =====================================================
// GET LEADERBOARD
// =====================================================

$leaderboard_stmt = $conn->prepare("
    SELECT

        t.id AS team_id,

        t.team_name,
        t.team_logo,

        COUNT(mr.id) AS matches_played,

        SUM(
            CASE
                WHEN UPPER(g.game_code) = 'VALORANT'
                     AND UPPER(COALESCE(mr.match_outcome, '')) = 'WIN'
                    THEN 1
                WHEN UPPER(g.game_code) <> 'VALORANT'
                     AND mr.placement = 1
                    THEN 1
                ELSE 0
            END
        ) AS wins,

        COALESCE(
            SUM(mr.kills),
            0
        ) AS total_kills,

        COALESCE(
            SUM(mr.placement_points),
            0
        ) AS placement_points,

        COALESCE(
            SUM(mr.kill_points),
            0
        ) AS kill_points,

        COALESCE(
            SUM(mr.bonus_points),
            0
        ) AS bonus_points,

        COALESCE(
            SUM(mr.total_points),
            0
        ) AS total_points

    FROM match_results mr

    INNER JOIN matches m
        ON mr.match_id = m.id

    INNER JOIN teams t
        ON mr.team_id = t.id

    INNER JOIN tournaments tr
        ON m.tournament_id = tr.id

    INNER JOIN games g
        ON tr.game_id = g.id

    WHERE m.tournament_id = ?

    GROUP BY

        t.id,
        t.team_name,
        t.team_logo

    ORDER BY

        total_points DESC,
        total_kills DESC,
        wins DESC,
        t.team_name ASC
");

$leaderboard_stmt->bind_param(
    "i",
    $tournament_id
);

$leaderboard_stmt->execute();

$leaderboard_result =
    $leaderboard_stmt->get_result();

$leaderboard = [];

while (
    $row = $leaderboard_result->fetch_assoc()
) {

    $leaderboard[] = $row;

}

$leaderboard_stmt->close();


// =====================================================
// ASSIGN RANKS
// =====================================================

$current_rank = 0;
$previous_points = null;

foreach ($leaderboard as $index => &$row) {

    $points = (float) $row['total_points'];

    // Competition ranking: equal total points receive the same rank.
    if ($previous_points === null || $points < $previous_points) {
        $current_rank = $index + 1;
    }

    $row['current_rank'] = $current_rank;
    $previous_points = $points;
}

unset($row);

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

        Leaderboard |
        INFERNO LEGEND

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

            font-size: 34px;

            font-weight: 800;

        }


        .subtitle {

            color: #8fa9c7;

            margin-bottom: 25px;

        }


        .tournament-card {

            background: #0b1f3a;

            border:
                1px solid #1c3d66;

            border-radius: 14px;

            padding: 22px;

            margin-bottom: 25px;

        }


        .game-badge {

            display: inline-block;

            padding: 6px 12px;

            background: #1677ff;

            color: #ffffff;

            border-radius: 50px;

            font-size: 12px;

            font-weight: 800;

            margin-bottom: 8px;

        }


        .tournament-name {

            font-size: 24px;

            font-weight: 800;

        }


        .game-name {

            color: #8fa9c7;

            margin-top: 5px;

        }


        .leaderboard-card {

            background: #071426;

            border:
                1px solid #1c3d66;

            border-radius: 14px;

            overflow: hidden;

        }


        .table {

            margin: 0;

            color: #ffffff;

        }


        .table thead th {

            background: #0b1f3a;

            color: #7db9ff;

            border-color: #1c3d66;

            padding: 15px 12px;

            font-size: 12px;

            text-transform: uppercase;

            white-space: nowrap;

        }


        .table tbody td {

            background: #071426;

            color: #ffffff;

            border-color:
                rgba(77,163,255,0.12);

            padding: 14px 12px;

            vertical-align: middle;

        }


        .table tbody tr:hover td {

            background: #0b1f3a;

        }


        .rank {

            font-size: 18px;

            font-weight: 900;

            color: #4da3ff;

        }


        .rank-first {

            color: #ffd700;

        }


        .rank-second {

            color: #c0c0c0;

        }


        .rank-third {

            color: #cd7f32;

        }


        .team-name {

            font-weight: 800;

        }


        .team-points {

            color: #4ade80;

            font-size: 18px;

            font-weight: 900;

        }


        .number {

            color: #d8e8f8;

            font-weight: 600;

        }


        .back-btn {

            display: inline-block;

            margin-top: 20px;

            padding: 10px 16px;

            border:
                1px solid #1677ff;

            border-radius: 8px;

            color: #4da3ff;

            text-decoration: none;

            font-weight: 600;

        }


        .back-btn:hover {

            background: #1677ff;

            color: #ffffff;

        }


        .empty-box {

            padding: 60px 20px;

            text-align: center;

            color: #7fa4ce;

        }

    </style>

</head>


<body>


<div class="page-wrapper">

<div class="container-fluid">


    <!-- PAGE HEADER -->

    <div class="page-title">

        <i class="bi bi-trophy-fill"></i>

        Tournament Leaderboard

    </div>


    <div class="subtitle">

        Overall standings based on completed
        match results.

    </div>


    <!-- TOURNAMENT -->

    <div class="tournament-card">

        <span class="game-badge">

            <?= htmlspecialchars(
                $tournament['game_name'], ENT_QUOTES, 'UTF-8'
            ) ?>

        </span>


        <div class="tournament-name">

            <?= htmlspecialchars(
                $tournament['tournament_name'], ENT_QUOTES, 'UTF-8'
            ) ?>

        </div>


        <div class="game-name">

            <?= htmlspecialchars(
                $tournament['game_name'], ENT_QUOTES, 'UTF-8'
            ) ?>

        </div>

    </div>


    <!-- LEADERBOARD -->

    <div class="leaderboard-card">


        <?php if (
            !empty($leaderboard)
        ) { ?>


            <div class="table-responsive">

                <table class="table">


                    <thead>

                        <tr>

                            <th>#</th>

                            <th>Team</th>

                            <th>Matches</th>

                            <th>Wins</th>

                            <th>Kills</th>

                            <th>Placement Points</th>

                            <th>Kill Points</th>

                            <th>Bonus</th>

                            <th>Total Points</th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php foreach (
                        $leaderboard
                        as $row
                    ) { ?>


                        <?php

                        $rank_class = '';

                        if (
                            $row['current_rank'] == 1
                        ) {

                            $rank_class =
                                'rank-first';

                        }
                        elseif (
                            $row['current_rank'] == 2
                        ) {

                            $rank_class =
                                'rank-second';

                        }
                        elseif (
                            $row['current_rank'] == 3
                        ) {

                            $rank_class =
                                'rank-third';

                        }

                        ?>


                        <tr>


                            <!-- RANK -->

                            <td>

                                <span
                                    class="rank <?= $rank_class ?>"
                                >

                                    <?=
                                        (int)
                                        $row[
                                            'current_rank'
                                        ]
                                    ?>

                                </span>

                            </td>


                            <!-- TEAM -->

                            <td>

                                <div class="d-flex align-items-center gap-3">

                                    <?php if (!empty($row['team_logo'])) { ?>
                                        <img
                                            src="<?= htmlspecialchars($row['team_logo'], ENT_QUOTES, 'UTF-8') ?>"
                                            alt="Team logo"
                                            width="42"
                                            height="42"
                                            style="object-fit:cover;border-radius:50%;border:1px solid #1c3d66;"
                                            loading="lazy"
                                        >
                                    <?php } else { ?>
                                        <div
                                            class="d-flex align-items-center justify-content-center"
                                            style="width:42px;height:42px;border-radius:50%;background:#0b1f3a;color:#7db9ff;border:1px solid #1c3d66;"
                                        >
                                            <i class="bi bi-people-fill"></i>
                                        </div>
                                    <?php } ?>

                                    <div class="team-name">
                                        <?= htmlspecialchars($row['team_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>

                                </div>

                            </td>


                            <!-- MATCHES -->

                            <td>

                                <span class="number">

                                    <?= (int)
                                        $row[
                                            'matches_played'
                                        ] ?>

                                </span>

                            </td>


                            <!-- WINS -->

                            <td>

                                <span class="number">

                                    <?= (int)
                                        $row[
                                            'wins'
                                        ] ?>

                                </span>

                            </td>


                            <!-- KILLS -->

                            <td>

                                <span class="number">

                                    <?= (int)
                                        $row[
                                            'total_kills'
                                        ] ?>

                                </span>

                            </td>


                            <!-- PLACEMENT -->

                            <td>

                                <span class="number">

                                    <?= number_format(
                                        (float)
                                        $row[
                                            'placement_points'
                                        ],
                                        2
                                    ) ?>

                                </span>

                            </td>


                            <!-- KILL POINTS -->

                            <td>

                                <span class="number">

                                    <?= number_format(
                                        (float)
                                        $row[
                                            'kill_points'
                                        ],
                                        2
                                    ) ?>

                                </span>

                            </td>


                            <!-- BONUS -->

                            <td>

                                <span class="number">

                                    <?= number_format(
                                        (float)
                                        $row[
                                            'bonus_points'
                                        ],
                                        2
                                    ) ?>

                                </span>

                            </td>


                            <!-- TOTAL -->

                            <td>

                                <span class="team-points">

                                    <?= number_format(
                                        (float)
                                        $row[
                                            'total_points'
                                        ],
                                        2
                                    ) ?>

                                </span>

                            </td>


                        </tr>


                    <?php } ?>


                    </tbody>


                </table>

            </div>


        <?php } else { ?>


            <div class="empty-box">

                <i
                    class="bi bi-trophy"
                    style="
                        font-size:50px;
                        display:block;
                        margin-bottom:15px;
                    "
                ></i>


                No match results have been
                entered for this tournament yet.


                <br><br>


                Enter match results first,
                then return here to see the
                leaderboard.

            </div>


        <?php } ?>


    </div>


    <!-- BACK -->

    <a
        href="tournaments.php"
        class="back-btn"
    >

        <i class="bi bi-arrow-left"></i>

        Back to Tournaments

    </a>


</div>

</div>


</body>

</html>