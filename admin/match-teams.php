<?php

date_default_timezone_set('Asia/Kolkata');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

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
// GET MATCH + TOURNAMENT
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
// SUCCESS / ERROR
// =====================================================

$success_message = '';
$error_message = '';

// CSRF protection token for assignment and removal forms.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];


// =====================================================
// REMOVE TEAM FROM MATCH
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_token = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrf_token, $posted_token)) {
        $error_message = 'Your session token is invalid. Please refresh the page and try again.';
    }
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && $error_message === ''
    &&
    isset($_POST['remove_team_id'])
) {

    $remove_team_id =
        (int) $_POST['remove_team_id'];


    if ($remove_team_id > 0) {

        $result_check = $conn->prepare("
            SELECT id FROM match_results
            WHERE match_id = ? AND team_id = ?
            LIMIT 1
        ");
        $result_check->bind_param("ii", $match_id, $remove_team_id);
        $result_check->execute();
        $has_result = $result_check->get_result()->num_rows > 0;
        $result_check->close();

        if ($has_result) {
            $error_message = "This team cannot be removed because a result has already been recorded.";
        }

        $remove_stmt = $conn->prepare("
            DELETE FROM match_teams

            WHERE match_id = ?

            AND team_id = ?

            LIMIT 1
        ");

        $remove_stmt->bind_param(
            "ii",
            $match_id,
            $remove_team_id
        );

        if (!$has_result) {
            if ($remove_stmt->execute()) {
                $success_message = "Team removed from this match.";
            } else {
                $error_message = "Failed to remove team.";
            }
        }
        $remove_stmt->close();

    }

}


// =====================================================
// ADD TEAM TO MATCH
// =====================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && $error_message === ''
    &&
    isset($_POST['add_team_id'])
) {

    $add_team_id =
        (int) $_POST['add_team_id'];


    if ($add_team_id <= 0) {

        $error_message =
            "Please select a team.";

    } else {

        // Verify that the team has an approved registration for this tournament.
        $eligible_stmt = $conn->prepare("
            SELECT tr.team_id
            FROM tournament_registrations tr
            WHERE tr.tournament_id = ?
              AND tr.team_id = ?
              AND tr.registration_status = 'approved'
            LIMIT 1
        ");
        $eligible_stmt->bind_param("ii", $match['tournament_id'], $add_team_id);
        $eligible_stmt->execute();
        $is_eligible = $eligible_stmt->get_result()->num_rows > 0;
        $eligible_stmt->close();

        if (!$is_eligible) {
            $error_message = "Only teams with an approved registration for this tournament can be assigned.";
        }

        // ---------------------------------------------
        // CHECK ALREADY ASSIGNED
        // ---------------------------------------------

        if ($error_message === '') {
        $check_stmt = $conn->prepare("
            SELECT id

            FROM match_teams

            WHERE match_id = ?

            AND team_id = ?

            LIMIT 1
        ");

        $check_stmt->bind_param(
            "ii",
            $match_id,
            $add_team_id
        );

        $check_stmt->execute();

        $check_result =
            $check_stmt->get_result();


        if ($check_result->num_rows > 0) {

            $error_message =
                "This team is already assigned to this match.";

        }

        $check_stmt->close();
        }


        // ---------------------------------------------
        // ADD TEAM
        // ---------------------------------------------

        if ($error_message === '') {

            // Get next slot number

            $slot_stmt = $conn->prepare("
                SELECT
                    COALESCE(
                        MAX(slot_number),
                        0
                    ) + 1 AS next_slot

                FROM match_teams

                WHERE match_id = ?
            ");

            $slot_stmt->bind_param(
                "i",
                $match_id
            );

            $slot_stmt->execute();

            $slot_result =
                $slot_stmt->get_result();

            $slot_row =
                $slot_result->fetch_assoc();

            $slot_stmt->close();


            $next_slot =
                (int) $slot_row['next_slot'];


            // Insert

            $insert_stmt = $conn->prepare("
                INSERT INTO match_teams (
                    match_id,
                    team_id,
                    slot_number
                )
                VALUES (?, ?, ?)
            ");

            $insert_stmt->bind_param(
                "iii",
                $match_id,
                $add_team_id,
                $next_slot
            );


            if ($insert_stmt->execute()) {

                $success_message =
                    "Team assigned to the match successfully.";

            } else {

                $error_message =
                    "Failed to assign team.";

            }

            $insert_stmt->close();

        }

    }

}


// =====================================================
// GET ASSIGNED TEAMS
// =====================================================

$assigned_stmt = $conn->prepare("
    SELECT
        mt.team_id,
        mt.slot_number,
        t.team_name,
        t.team_logo,
        t.captain_name,
        t.status AS team_status

    FROM match_teams mt

    INNER JOIN teams t
        ON mt.team_id = t.id

    WHERE mt.match_id = ?

    ORDER BY
        mt.slot_number ASC
");

$assigned_stmt->bind_param(
    "i",
    $match_id
);

$assigned_stmt->execute();

$assigned_result =
    $assigned_stmt->get_result();

$assigned_teams = [];

while (
    $row = $assigned_result->fetch_assoc()
) {

    $assigned_teams[] = $row;

}

$assigned_stmt->close();


// =====================================================
// GET APPROVED TEAMS FOR TOURNAMENT
// =====================================================

$teams_stmt = $conn->prepare("
    SELECT DISTINCT

        t.id,
        t.team_name,
        t.team_logo,
        t.captain_name,
        t.status

    FROM tournament_registrations tr

    INNER JOIN teams t
        ON tr.team_id = t.id

    WHERE tr.tournament_id = ?

    AND tr.registration_status = 'approved'

    ORDER BY
        t.team_name ASC
");

$teams_stmt->bind_param(
    "i",
    $match['tournament_id']
);

$teams_stmt->execute();

$teams_result =
    $teams_stmt->get_result();

$available_teams = [];

while (
    $row = $teams_result->fetch_assoc()
) {

    $available_teams[] = $row;

}

$teams_stmt->close();


// =====================================================
// CREATE ASSIGNED TEAM ID ARRAY
// =====================================================

$assigned_ids = [];

foreach ($assigned_teams as $assigned) {

    $assigned_ids[] =
        (int) $assigned['team_id'];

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
        Assign Teams |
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

            font-size: 22px;

            font-weight: 800;

        }


        .tournament-name {

            color: #8fa9c7;

            margin-top: 4px;

        }


        .card-dark {

            background: #071426;

            border:
                1px solid #1c3d66;

            border-radius: 14px;

            padding: 25px;

            margin-bottom: 25px;

        }


        .section-title {

            font-size: 20px;

            font-weight: 800;

            margin-bottom: 20px;

        }


        .form-select {

            background: #020c1c;

            color: #ffffff;

            border:
                1px solid #24415f;

            min-height: 48px;

        }


        .form-select:focus {

            background: #020c1c;

            color: #ffffff;

            border-color: #1677ff;

            box-shadow:
                0 0 0 0.2rem
                rgba(22,119,255,0.15);

        }


        .btn-add {

            background: #1677ff;

            border: none;

            color: #ffffff;

            font-weight: 700;

            padding: 11px 18px;

            border-radius: 8px;

        }


        .btn-add:hover {

            background: #0d63d8;

            color: #ffffff;

        }


        .team-row {

            background: #020c1c;

            border:
                1px solid #1c3d66;

            border-radius: 10px;

            padding: 15px;

            margin-bottom: 10px;

            display: flex;

            align-items: center;

            justify-content: space-between;

            gap: 15px;

        }


        .slot {

            width: 42px;

            height: 42px;

            display: flex;

            align-items: center;

            justify-content: center;

            background: #0b1f3a;

            border:
                1px solid #24415f;

            border-radius: 8px;

            color: #4da3ff;

            font-weight: 800;

        }


        .team-name {

            font-weight: 800;

            color: #ffffff;

        }


        .captain {

            font-size: 13px;

            color: #7fa4ce;

            margin-top: 3px;

        }


        .btn-remove {

            border:
                1px solid #ef4444;

            color: #f87171;

            background: transparent;

            border-radius: 7px;

            padding: 7px 11px;

        }


        .btn-remove:hover {

            background: #ef4444;

            color: #ffffff;

        }


        .alert-success-custom {

            background:
                rgba(34,197,94,0.10);

            border:
                1px solid rgba(34,197,94,0.35);

            color: #4ade80;

            border-radius: 10px;

            padding: 13px 16px;

            margin-bottom: 20px;

        }


        .alert-error-custom {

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

            padding: 30px;

            border:
                1px dashed #24415f;

            border-radius: 10px;

            color: #7fa4ce;

        }


        .btn-back {

            display: inline-block;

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

    </style>

</head>


<body>


<div class="page-wrapper">

<div class="container">


    <!-- HEADER -->

    <div class="page-title">

        <i class="bi bi-people-fill"></i>

        Assign Teams

    </div>


    <div class="subtitle">

        Select approved tournament teams for this match.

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

    <?php if ($success_message !== '') { ?>

        <div class="alert-success-custom">

            <i class="bi bi-check-circle-fill"></i>

            <?= htmlspecialchars(
                $success_message
            ) ?>

        </div>

    <?php } ?>


    <?php if ($error_message !== '') { ?>

        <div class="alert-error-custom">

            <i class="bi bi-exclamation-circle-fill"></i>

            <?= htmlspecialchars(
                $error_message
            ) ?>

        </div>

    <?php } ?>


    <!-- ADD TEAM -->

    <div class="card-dark">

        <div class="section-title">

            <i class="bi bi-plus-circle"></i>

            Add Team to Match

        </div>


        <?php

        $remaining_teams = [];

        foreach ($available_teams as $team) {

            if (
                !in_array(
                    (int) $team['id'],
                    $assigned_ids,
                    true
                )
            ) {

                $remaining_teams[] = $team;

            }

        }

        ?>


        <?php if (!empty($remaining_teams)) { ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, "UTF-8") ?>">

                <div class="row g-3">

                    <div class="col-md-9">

                        <select
                            name="add_team_id"
                            class="form-select"
                            required
                        >

                            <option value="">

                                Select approved team

                            </option>


                            <?php foreach (
                                $remaining_teams
                                as $team
                            ) { ?>

                                <option
                                    value="<?= (int)
                                        $team['id'] ?>"
                                >

                                    <?= htmlspecialchars(
                                        $team['team_name']
                                    ) ?>

                                    — Captain:
                                    <?= htmlspecialchars(
                                        $team['captain_name']
                                    ) ?>

                                </option>

                            <?php } ?>

                        </select>

                    </div>


                    <div class="col-md-3">

                        <button
                            type="submit"
                            class="btn-add w-100"
                        >

                            <i class="bi bi-plus-lg"></i>

                            Add Team

                        </button>

                    </div>

                </div>

            </form>

        <?php } else { ?>

            <div class="empty-box">

                <?php if (
                    empty($available_teams)
                ) { ?>

                    No approved teams are available
                    for this tournament.

                <?php } else { ?>

                    All approved teams have already
                    been assigned to this match.

                <?php } ?>

            </div>

        <?php } ?>

    </div>


    <!-- ASSIGNED TEAMS -->

    <div class="card-dark">

        <div class="section-title">

            <i class="bi bi-list-ol"></i>

            Assigned Teams

            <span
                style="
                    color:#4da3ff;
                    font-size:14px;
                    margin-left:8px;
                "
            >

                <?= count($assigned_teams) ?>

                Teams

            </span>

        </div>


        <?php if (!empty($assigned_teams)) { ?>


            <?php foreach (
                $assigned_teams
                as $team
            ) { ?>


                <div class="team-row">


                    <div class="slot">

                        <?= (int)
                            $team['slot_number'] ?>

                    </div>


                    <div style="flex:1;">

                        <div class="team-name d-flex align-items-center gap-2">
                            <?php if (!empty($team['team_logo'])) { ?>
                                <img
                                    src="<?= htmlspecialchars($team['team_logo'], ENT_QUOTES, "UTF-8") ?>"
                                    alt=""
                                    style="width:42px;height:42px;object-fit:cover;border-radius:8px;"
                                    onerror="this.style.display='none';"
                                >
                            <?php } ?>
                            <span><?= htmlspecialchars($team['team_name'], ENT_QUOTES, "UTF-8") ?></span>
                        </div>


                        <div class="captain">

                            Captain:

                            <?= htmlspecialchars(
                                $team['captain_name']
                            ) ?>

                        </div>

                    </div>


                    <form
                        method="POST"
                        onsubmit="
                            return confirm(
                                'Remove this team from the match?'
                            );
                        "
                    >

                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, "UTF-8") ?>">
                        <input
                            type="hidden"
                            name="remove_team_id"
                            value="<?= (int)
                                $team['team_id'] ?>"
                        >


                        <button
                            type="submit"
                            class="btn-remove"
                        >

                            <i class="bi bi-trash"></i>

                            Remove

                        </button>

                    </form>


                </div>


            <?php } ?>


        <?php } else { ?>


            <div class="empty-box">

                <i
                    class="bi bi-people"
                    style="
                        font-size:32px;
                        display:block;
                        margin-bottom:10px;
                    "
                ></i>

                No teams have been assigned
                to this match yet.

            </div>


        <?php } ?>


    </div>


    <!-- BACK -->

    <a
        href="match-view.php?id=<?= (int)$match_id ?>"
        class="btn-back"
    >

        <i class="bi bi-arrow-left"></i>

        Back to Match

    </a>


</div>

</div>


</body>

</html>