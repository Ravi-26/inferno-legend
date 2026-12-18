<?php

date_default_timezone_set('Asia/Kolkata');

session_start();

require_once "auth-check.php";
require_once "../config/database.php";


// =====================================================
// GET MATCH ID
// =====================================================

$match_id = (int) ($_GET['id'] ?? 0);

if ($match_id <= 0) {

    die("Invalid match ID.");

}


// =====================================================
// GET MATCH DETAILS
// =====================================================

$stmt = $conn->prepare("
    SELECT
        m.id,
        m.tournament_id,
        m.match_name,
        m.match_number,
        m.status,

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
// SCORING SYSTEM
// =====================================================

$placement_points_map = [

    1  => 12,
    2  => 9,
    3  => 8,
    4  => 7,
    5  => 6,
    6  => 5,
    7  => 4,
    8  => 3,
    9  => 2,
    10 => 1,
    11 => 0,
    12 => 0

];


// =====================================================
// MESSAGES
// =====================================================

$success_message = '';

$error_message = '';


// =====================================================
// SAVE RESULTS
// =====================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    &&
    isset($_POST['save_results'])
) {

    $results =
        $_POST['results'] ?? [];


    if (!is_array($results)) {

        $error_message =
            "Invalid result data.";

    } else {

        $conn->begin_transaction();

        try {

            // -----------------------------------------
            // PREPARE CHECK QUERY
            // -----------------------------------------

            $check_stmt = $conn->prepare("
                SELECT id

                FROM match_results

                WHERE match_id = ?

                AND team_id = ?

                LIMIT 1
            ");


            // -----------------------------------------
            // PREPARE INSERT
            // -----------------------------------------

            $insert_stmt = $conn->prepare("
                INSERT INTO match_results
                (
                    match_id,
                    team_id,
                    placement,
                    kills,
                    placement_points,
                    kill_points,
                    bonus_points,
                    total_points
                )
                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?
                )
            ");


            // -----------------------------------------
            // PREPARE UPDATE
            // -----------------------------------------

            $update_stmt = $conn->prepare("
                UPDATE match_results

                SET
                    placement = ?,
                    kills = ?,
                    placement_points = ?,
                    kill_points = ?,
                    bonus_points = ?,
                    total_points = ?

                WHERE id = ?

                LIMIT 1
            ");


            foreach ($results as $team_id => $data) {

                $team_id =
                    (int) $team_id;


                $placement =
                    max(
                        0,
                        (int) (
                            $data['placement']
                            ?? 0
                        )
                    );


                $kills =
                    max(
                        0,
                        (int) (
                            $data['kills']
                            ?? 0
                        )
                    );


                $bonus_points =
                    max(
                        0,
                        (float) (
                            $data['bonus_points']
                            ?? 0
                        )
                    );


                // -------------------------------------
                // PLACEMENT POINTS
                // -------------------------------------

                if (
                    $placement >= 1
                    &&
                    isset(
                        $placement_points_map[
                            $placement
                        ]
                    )
                ) {

                    $placement_points =
                        $placement_points_map[
                            $placement
                        ];

                } else {

                    $placement_points = 0;

                }


                // -------------------------------------
                // KILL POINTS
                // -------------------------------------

                $kill_points =
                    $kills;


                // -------------------------------------
                // TOTAL POINTS
                // -------------------------------------

                $total_points =
                    $placement_points
                    +
                    $kill_points
                    +
                    $bonus_points;


                // -------------------------------------
                // CHECK EXISTING RESULT
                // -------------------------------------

                $check_stmt->bind_param(
                    "ii",
                    $match_id,
                    $team_id
                );

                $check_stmt->execute();

                $check_result =
                    $check_stmt->get_result();


                if (
                    $check_result->num_rows > 0
                ) {

                    $existing =
                        $check_result->fetch_assoc();


                    $result_id =
                        (int) $existing['id'];


                    // -------------------------------
                    // UPDATE
                    // -------------------------------

                    $update_stmt->bind_param(
                        "iiddddi",
                        $placement,
                        $kills,
                        $placement_points,
                        $kill_points,
                        $bonus_points,
                        $total_points,
                        $result_id
                    );


                    if (
                        !$update_stmt->execute()
                    ) {

                        throw new Exception(
                            "Failed to update result."
                        );

                    }

                } else {

                    // -------------------------------
                    // INSERT
                    // -------------------------------

                    $insert_stmt->bind_param(
                        "iiiidddd",
                        $match_id,
                        $team_id,
                        $placement,
                        $kills,
                        $placement_points,
                        $kill_points,
                        $bonus_points,
                        $total_points
                    );


                    if (
                        !$insert_stmt->execute()
                    ) {

                        throw new Exception(
                            "Failed to save result."
                        );

                    }

                }

            }


            $check_stmt->close();

            $insert_stmt->close();

            $update_stmt->close();


// =====================================================
// UPDATE TOURNAMENT LEADERBOARD
// =====================================================

/*
 * Rebuild the leaderboard for this tournament
 * from the saved match results.
 */

// Remove old leaderboard records
$delete_leaderboard = $conn->prepare("
    DELETE FROM leaderboards
    WHERE tournament_id = ?
");

$delete_leaderboard->bind_param(
    "i",
    $match['tournament_id']
);

if (!$delete_leaderboard->execute()) {

    throw new Exception(
        "Failed to clear old leaderboard data."
    );

}

$delete_leaderboard->close();


// Insert fresh leaderboard data
$insert_leaderboard = $conn->prepare("
    INSERT INTO leaderboards
    (
        tournament_id,
        team_id,
        matches_played,
        wins,
        total_kills,
        placement_points,
        kill_points,
        bonus_points,
        total_points,
        current_rank
    )

    SELECT

        m.tournament_id,

        mr.team_id,

        COUNT(mr.id) AS matches_played,

        SUM(
            CASE
                WHEN mr.placement = 1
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
        ) AS total_points,

        NULL AS current_rank

    FROM match_results mr

    INNER JOIN matches m
        ON mr.match_id = m.id

    WHERE m.tournament_id = ?

    GROUP BY
        m.tournament_id,
        mr.team_id

    ORDER BY
        total_points DESC,
        total_kills DESC,
        wins DESC
");

$insert_leaderboard->bind_param(
    "i",
    $match['tournament_id']
);

if (!$insert_leaderboard->execute()) {

    throw new Exception(
        "Failed to update leaderboard."
    );

}

$insert_leaderboard->close();


// =====================================================
// CALCULATE CURRENT RANK
// =====================================================

$rank_stmt = $conn->prepare("
    SELECT
        id
    FROM leaderboards

    WHERE tournament_id = ?

    ORDER BY
        total_points DESC,
        total_kills DESC,
        wins DESC,
        team_id ASC
");

$rank_stmt->bind_param(
    "i",
    $match['tournament_id']
);

$rank_stmt->execute();

$rank_result =
    $rank_stmt->get_result();


$rank = 1;


$update_rank_stmt = $conn->prepare("
    UPDATE leaderboards

    SET current_rank = ?

    WHERE id = ?
");


while (
    $rank_row =
    $rank_result->fetch_assoc()
) {

    $leaderboard_id =
        (int) $rank_row['id'];


    $update_rank_stmt->bind_param(
        "ii",
        $rank,
        $leaderboard_id
    );


    if (
        !$update_rank_stmt->execute()
    ) {

        throw new Exception(
            "Failed to update leaderboard rank."
        );

    }


    $rank++;

}


$update_rank_stmt->close();

$rank_stmt->close();

// =====================================================
// UPDATE TOURNAMENT LEADERBOARD
// =====================================================

/*
 * Rebuild the leaderboard for this tournament
 * from the saved match results.
 */

// Remove old leaderboard records
$delete_leaderboard = $conn->prepare("
    DELETE FROM leaderboards
    WHERE tournament_id = ?
");

$delete_leaderboard->bind_param(
    "i",
    $match['tournament_id']
);

if (!$delete_leaderboard->execute()) {

    throw new Exception(
        "Failed to clear old leaderboard data."
    );

}

$delete_leaderboard->close();


// Insert fresh leaderboard data
$insert_leaderboard = $conn->prepare("
    INSERT INTO leaderboards
    (
        tournament_id,
        team_id,
        matches_played,
        wins,
        total_kills,
        placement_points,
        kill_points,
        bonus_points,
        total_points,
        current_rank
    )

    SELECT

        m.tournament_id,

        mr.team_id,

        COUNT(mr.id) AS matches_played,

        SUM(
            CASE
                WHEN mr.placement = 1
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
        ) AS total_points,

        NULL AS current_rank

    FROM match_results mr

    INNER JOIN matches m
        ON mr.match_id = m.id

    WHERE m.tournament_id = ?

    GROUP BY
        m.tournament_id,
        mr.team_id

    ORDER BY
        total_points DESC,
        total_kills DESC,
        wins DESC
");

$insert_leaderboard->bind_param(
    "i",
    $match['tournament_id']
);

if (!$insert_leaderboard->execute()) {

    throw new Exception(
        "Failed to update leaderboard."
    );

}

$insert_leaderboard->close();


// =====================================================
// CALCULATE CURRENT RANK
// =====================================================

$rank_stmt = $conn->prepare("
    SELECT
        id
    FROM leaderboards

    WHERE tournament_id = ?

    ORDER BY
        total_points DESC,
        total_kills DESC,
        wins DESC,
        team_id ASC
");

$rank_stmt->bind_param(
    "i",
    $match['tournament_id']
);

$rank_stmt->execute();

$rank_result =
    $rank_stmt->get_result();


$rank = 1;


$update_rank_stmt = $conn->prepare("
    UPDATE leaderboards

    SET current_rank = ?

    WHERE id = ?
");


while (
    $rank_row =
    $rank_result->fetch_assoc()
) {

    $leaderboard_id =
        (int) $rank_row['id'];


    $update_rank_stmt->bind_param(
        "ii",
        $rank,
        $leaderboard_id
    );


    if (
        !$update_rank_stmt->execute()
    ) {

        throw new Exception(
            "Failed to update leaderboard rank."
        );

    }


    $rank++;

}


$update_rank_stmt->close();

$rank_stmt->close();


// =====================================================
// COMMIT EVERYTHING
// =====================================================

$conn->commit();


$success_message =
    "Match results and leaderboard updated successfully.";

        }
        catch (Exception $e) {

            $conn->rollback();

            $error_message =
                $e->getMessage();

        }

    }

}


// =====================================================
// GET ASSIGNED TEAMS + RESULTS
// =====================================================

$teams_stmt = $conn->prepare("
    SELECT

        mt.team_id,
        mt.slot_number,

        t.team_name,
        t.captain_name,

        mr.placement,
        mr.kills,
        mr.placement_points,
        mr.kill_points,
        mr.bonus_points,
        mr.total_points

    FROM match_teams mt

    INNER JOIN teams t
        ON mt.team_id = t.id

    LEFT JOIN match_results mr
        ON mr.match_id = mt.match_id
        AND mr.team_id = mt.team_id

    WHERE mt.match_id = ?

    ORDER BY
        mt.slot_number ASC
");

$teams_stmt->bind_param(
    "i",
    $match_id
);

$teams_stmt->execute();

$teams_result =
    $teams_stmt->get_result();

$teams = [];

while (
    $row = $teams_result->fetch_assoc()
) {

    $teams[] = $row;

}

$teams_stmt->close();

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

        Match Results |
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


        .match-info {

            background: #0b1f3a;

            border:
                1px solid #1c3d66;

            border-radius: 14px;

            padding: 20px;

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


        .match-name {

            font-size: 23px;

            font-weight: 800;

        }


        .tournament-name {

            color: #8fa9c7;

            margin-top: 5px;

        }


        .card-dark {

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

            padding: 12px;

            vertical-align: middle;

        }


        .table tbody tr:hover td {

            background: #0b1f3a;

        }


        .team-name {

            font-weight: 800;

        }


        .captain {

            color: #7fa4ce;

            font-size: 12px;

            margin-top: 3px;

        }


        .result-input {

            width: 75px;

            background: #020c1c;

            color: #ffffff;

            border:
                1px solid #24415f;

            border-radius: 7px;

            padding: 8px;

            text-align: center;

        }


        .result-input:focus {

            outline: none;

            border-color: #1677ff;

            box-shadow:
                0 0 0 2px
                rgba(22,119,255,0.15);

        }


        .calculated {

            font-weight: 800;

            color: #4da3ff;

        }


        .total {

            color: #4ade80;

            font-weight: 900;

            font-size: 16px;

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


        .btn-back {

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


        .btn-back:hover {

            background: #1677ff;

            color: #ffffff;

        }


        .success-message {

            background:
                rgba(34,197,94,0.10);

            border:
                1px solid rgba(34,197,94,0.35);

            color: #4ade80;

            border-radius: 10px;

            padding: 13px 16px;

            margin-bottom: 20px;

        }


        .error-message {

            background:
                rgba(239,68,68,0.10);

            border:
                1px solid rgba(239,68,68,0.35);

            color: #f87171;

            border-radius: 10px;

            padding: 13px 16px;

            margin-bottom: 20px;

        }


        .empty-box {

            text-align: center;

            padding: 50px 20px;

            color: #7fa4ce;

        }

    </style>

</head>


<body>


<div class="page-wrapper">

<div class="container-fluid">


    <!-- HEADER -->

    <div class="page-title">

        <i class="bi bi-bar-chart-fill"></i>

        Match Results

    </div>


    <div class="subtitle">

        Enter placement and kills to calculate
        tournament points.

    </div>


    <!-- MATCH INFO -->

    <div class="match-info">

        <span class="game-badge">

            <?= htmlspecialchars(
                $match['game_name']
            ) ?>

        </span>


        <div class="match-name">

            <?= htmlspecialchars(
                $match['match_name']
            ) ?>

            —

            Match #<?= (int)
                $match['match_number'] ?>

        </div>


        <div class="tournament-name">

            <?= htmlspecialchars(
                $match['tournament_name']
            ) ?>

        </div>

    </div>


    <!-- MESSAGES -->

    <?php if (
        $success_message !== ''
    ) { ?>

        <div class="success-message">

            <i class="bi bi-check-circle-fill"></i>

            <?= htmlspecialchars(
                $success_message
            ) ?>

        </div>

    <?php } ?>


    <?php if (
        $error_message !== ''
    ) { ?>

        <div class="error-message">

            <i class="bi bi-exclamation-circle-fill"></i>

            <?= htmlspecialchars(
                $error_message
            ) ?>

        </div>

    <?php } ?>


    <!-- RESULTS -->

    <div class="card-dark">


        <?php if (!empty($teams)) { ?>


            <form method="POST">


                <input
                    type="hidden"
                    name="save_results"
                    value="1"
                >


                <div class="table-responsive">

                    <table class="table">

                        <thead>

                            <tr>

                                <th>Slot</th>

                                <th>Team</th>

                                <th>Placement</th>

                                <th>Kills</th>

                                <th>Placement Points</th>

                                <th>Kill Points</th>

                                <th>Bonus</th>

                                <th>Total</th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php foreach (
                            $teams
                            as $team
                        ) { ?>


                            <tr>


                                <!-- SLOT -->

                                <td>

                                    <strong>

                                        <?= (int)
                                            $team['slot_number'] ?>

                                    </strong>

                                </td>


                                <!-- TEAM -->

                                <td>

                                    <div class="team-name">

                                        <?= htmlspecialchars(
                                            $team['team_name']
                                        ) ?>

                                    </div>


                                    <div class="captain">

                                        Captain:

                                        <?= htmlspecialchars(
                                            $team['captain_name']
                                        ) ?>

                                    </div>

                                </td>


                                <!-- PLACEMENT -->

                                <td>

                                    <input
                                        type="number"
                                        min="0"
                                        max="100"
                                        name="results[<?= (int)$team['team_id'] ?>][placement]"
                                        class="result-input placement-input"
                                        value="<?= (int)(
                                            $team['placement']
                                            ?? 0
                                        ) ?>"
                                        data-team="<?= (int)
                                            $team['team_id'] ?>"
                                    >

                                </td>


                                <!-- KILLS -->

                                <td>

                                    <input
                                        type="number"
                                        min="0"
                                        name="results[<?= (int)$team['team_id'] ?>][kills]"
                                        class="result-input kills-input"
                                        value="<?= (int)(
                                            $team['kills']
                                            ?? 0
                                        ) ?>"
                                        data-team="<?= (int)
                                            $team['team_id'] ?>"
                                    >

                                </td>


                                <!-- PLACEMENT POINTS -->

                                <td>

                                    <span
                                        class="calculated placement-points"
                                        data-team="<?= (int)
                                            $team['team_id'] ?>"
                                    >

                                        <?= number_format(
                                            (float)(
                                                $team[
                                                    'placement_points'
                                                ]
                                                ?? 0
                                            ),
                                            2
                                        ) ?>

                                    </span>

                                </td>


                                <!-- KILL POINTS -->

                                <td>

                                    <span
                                        class="calculated kill-points"
                                        data-team="<?= (int)
                                            $team['team_id'] ?>"
                                    >

                                        <?= number_format(
                                            (float)(
                                                $team[
                                                    'kill_points'
                                                ]
                                                ?? 0
                                            ),
                                            2
                                        ) ?>

                                    </span>

                                </td>


                                <!-- BONUS -->

                                <td>

                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        name="results[<?= (int)$team['team_id'] ?>][bonus_points]"
                                        class="result-input bonus-input"
                                        value="<?= htmlspecialchars(
                                            $team[
                                                'bonus_points'
                                            ]
                                            ?? 0
                                        ) ?>"
                                        data-team="<?= (int)
                                            $team['team_id'] ?>"
                                    >

                                </td>


                                <!-- TOTAL -->

                                <td>

                                    <span
                                        class="total total-points"
                                        data-team="<?= (int)
                                            $team['team_id'] ?>"
                                    >

                                        <?= number_format(
                                            (float)(
                                                $team[
                                                    'total_points'
                                                ]
                                                ?? 0
                                            ),
                                            2
                                        ) ?>

                                    </span>

                                </td>


                            </tr>


                        <?php } ?>


                        </tbody>

                    </table>

                </div>


                <!-- SAVE -->

                <div class="p-3">

                    <button
                        type="submit"
                        class="btn-save"
                    >

                        <i class="bi bi-save"></i>

                        Save Match Results

                    </button>

                </div>


            </form>


        <?php } else { ?>


            <div class="empty-box">

                <i
                    class="bi bi-people"
                    style="
                        font-size:45px;
                        display:block;
                        margin-bottom:12px;
                    "
                ></i>


                No teams have been assigned
                to this match yet.


                <br><br>


                Assign teams first before entering
                match results.

            </div>


        <?php } ?>


    </div>


    <a
        href="match-view.php?id=<?= (int)$match_id ?>"
        class="btn-back"
    >

        <i class="bi bi-arrow-left"></i>

        Back to Match

    </a>


</div>

</div>


<script>

    const placementPoints = {

        1: 12,
        2: 9,
        3: 8,
        4: 7,
        5: 6,
        6: 5,
        7: 4,
        8: 3,
        9: 2,
        10: 1,
        11: 0,
        12: 0

    };


    function calculateRow(teamId) {

        const placementInput =
            document.querySelector(
                '.placement-input[data-team="' +
                teamId +
                '"]'
            );


        const killsInput =
            document.querySelector(
                '.kills-input[data-team="' +
                teamId +
                '"]'
            );


        const bonusInput =
            document.querySelector(
                '.bonus-input[data-team="' +
                teamId +
                '"]'
            );


        const placementOutput =
            document.querySelector(
                '.placement-points[data-team="' +
                teamId +
                '"]'
            );


        const killOutput =
            document.querySelector(
                '.kill-points[data-team="' +
                teamId +
                '"]'
            );


        const totalOutput =
            document.querySelector(
                '.total-points[data-team="' +
                teamId +
                '"]'
            );


        const placement =
            parseInt(
                placementInput.value
            ) || 0;


        const kills =
            parseInt(
                killsInput.value
            ) || 0;


        const bonus =
            parseFloat(
                bonusInput.value
            ) || 0;


        const placementPointsValue =
            placementPoints[placement]
            ?? 0;


        const killPointsValue =
            kills;


        const total =
            placementPointsValue
            +
            killPointsValue
            +
            bonus;


        placementOutput.textContent =
            placementPointsValue.toFixed(2);


        killOutput.textContent =
            killPointsValue.toFixed(2);


        totalOutput.textContent =
            total.toFixed(2);

    }


    document
        .querySelectorAll(
            '.placement-input, .kills-input, .bonus-input'
        )
        .forEach(
            function(input) {

                input.addEventListener(
                    'input',
                    function() {

                        calculateRow(
                            this.dataset.team
                        );

                    }
                );

            }
        );


    document
        .querySelectorAll(
            '.placement-input'
        )
        .forEach(
            function(input) {

                calculateRow(
                    input.dataset.team
                );

            }
        );

</script>


</body>

</html>