<?php

date_default_timezone_set('Asia/Kolkata');

session_start();

require_once "../config/database.php";


// =====================================================
// CHECK LOGIN
// =====================================================

if (!isset($_SESSION['user_id'])) {

    header("Location: ../auth/login.php");

    exit;
}


$user_id = (int) $_SESSION['user_id'];


// =====================================================
// GET TOURNAMENT ID
// =====================================================

$tournament_id = isset($_GET['tournament_id'])
    ? (int) $_GET['tournament_id']
    : 0;


if ($tournament_id <= 0) {

    die("Invalid tournament.");

}


// =====================================================
// GET TOURNAMENT
// =====================================================

$stmt = $conn->prepare("
    SELECT
        t.*,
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


// Tournament not found

if ($result->num_rows !== 1) {

    die("Tournament not found.");

}


$tournament = $result->fetch_assoc();


// =====================================================
// CHECK REGISTRATION STATUS
// =====================================================

if ($tournament['status'] !== 'registration_open') {

    die("Registration is currently closed for this tournament.");

}


// =====================================================
// CHECK REGISTRATION DATES
// =====================================================

$now = time();


if (
    !empty($tournament['registration_start']) &&
    strtotime($tournament['registration_start']) > $now
) {

    die("Registration has not started yet.");

}


if (
    !empty($tournament['registration_end']) &&
    strtotime($tournament['registration_end']) < $now
) {

    die("Registration has ended.");

}


// =====================================================
// GET TOURNAMENT SETTINGS
// =====================================================

$settings_stmt = $conn->prepare("
    SELECT *
    FROM tournament_settings
    WHERE tournament_id = ?
    LIMIT 1
");

$settings_stmt->bind_param(
    "i",
    $tournament_id
);

$settings_stmt->execute();

$settings_result =
    $settings_stmt->get_result();


$settings =
    $settings_result->fetch_assoc();


// =====================================================
// DETERMINE PLAYER COUNT
// =====================================================

$players_per_team =
    (int) $tournament['players_per_team'];

$substitutes_per_team =
    (int) $tournament['substitutes_per_team'];


// For Clash Squad

$is_clash_squad =
    (
        strtoupper($tournament['game_code']) === 'FREE_FIRE' &&
        strtolower($tournament['tournament_type']) === 'clash squad'
    );


// If settings contain Clash Squad format

$clash_format =
    $settings['clash_squad_format'] ?? null;


if ($is_clash_squad && $clash_format) {

    $format_players = [

        '1v1' => 2,
        '2v2' => 4,
        '3v3' => 6,
        '4v4' => 8

    ];

    if (isset($format_players[$clash_format])) {

        $players_per_team =
            $format_players[$clash_format];

        $substitutes_per_team = 0;

    }

}


// =====================================================
// GET CURRENT TEAM COUNT
// =====================================================

$count_stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM tournament_registrations
    WHERE tournament_id = ?
    AND registration_status IN ('pending', 'approved')
");

$count_stmt->bind_param(
    "i",
    $tournament_id
);

$count_stmt->execute();

$count_result =
    $count_stmt->get_result();

$count_data =
    $count_result->fetch_assoc();

$current_teams =
    (int) $count_data['total'];


// =====================================================
// CHECK TEAM LIMIT
// =====================================================

$max_teams =
    (int) $tournament['max_teams'];


if ($current_teams >= $max_teams) {

    die("This tournament is already full.");

}


// =====================================================
// CHECK IF USER ALREADY REGISTERED A TEAM
// =====================================================

$existing_stmt = $conn->prepare("
    SELECT
        tr.id,
        t.team_name,
        tr.registration_status
    FROM tournament_registrations tr
    INNER JOIN teams t
        ON tr.team_id = t.id
    WHERE tr.tournament_id = ?
    AND t.captain_user_id = ?
    AND tr.registration_status IN ('pending', 'approved')
    LIMIT 1
");

$existing_stmt->bind_param(
    "ii",
    $tournament_id,
    $user_id
);

$existing_stmt->execute();

$existing_result =
    $existing_stmt->get_result();

if ($existing_result->num_rows > 0) {

    $existing_team =
        $existing_result->fetch_assoc();

    die(
        "You already registered team '" .
        htmlspecialchars($existing_team['team_name']) .
        "' for this tournament."
    );

}


// =====================================================
// CAPTAIN INFORMATION
// =====================================================

$captain_stmt = $conn->prepare("
    SELECT
        full_name,
        email,
        mobile
    FROM users
    WHERE id = ?
    LIMIT 1
");

$captain_stmt->bind_param(
    "i",
    $user_id
);

$captain_stmt->execute();

$captain_result =
    $captain_stmt->get_result();

$captain =
    $captain_result->fetch_assoc();


// =====================================================
// ROLE GENERATOR
// =====================================================

$roles = [];


// BGMI

if (
    strtoupper($tournament['game_code']) === 'BGMI'
) {

    $roles = [

        'Entry Fragger',
        'Nader',
        'Assulter',
        'Sniper'

    ];

}


// FREE FIRE FULL MAP

elseif (
    strtoupper($tournament['game_code']) === 'FREE_FIRE'
    && !$is_clash_squad
) {

    $roles = [

        'Rusher',
        'Secondary Rusher',
        'Assulter + Nader',
        'Sniper'

    ];

}


// CLASH SQUAD

elseif ($is_clash_squad) {

    for (
        $i = 1;
        $i <= $players_per_team;
        $i++
    ) {

        $roles[] =
            "Player " . $i;

    }

}


// Generic tournament

else {

    for (
        $i = 1;
        $i <= $players_per_team;
        $i++
    ) {

        $roles[] =
            "Player " . $i;

    }

}


// Add substitutes

for (
    $i = 1;
    $i <= $substitutes_per_team;
    $i++
) {

    $roles[] =
        "Substitute " . $i;

}


// =====================================================
// PAGE VARIABLES
// =====================================================

$error = "";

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
        Register Team | INFERNO LEGEND
    </title>


    <!-- Bootstrap -->

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <!-- Bootstrap Icons -->

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    >


    <!-- Main CSS -->

    <link
        rel="stylesheet"
        href="../assets/css/style.css"
    >


    <style>

        .registration-wrapper {

            max-width: 1100px;

            margin: 50px auto;

            padding: 0 20px;

        }


        .registration-header {

            margin-bottom: 30px;

        }


        .registration-header h1 {

            font-size: 2rem;

            font-weight: 800;

        }


        .tournament-info {

            background:
                linear-gradient(
                    135deg,
                    rgba(70,130,180,0.18),
                    rgba(11,18,35,0.95)
                );

            border:
                1px solid
                rgba(70,130,180,0.4);

            border-radius: 16px;

            padding: 25px;

            margin-bottom: 25px;

        }


        .tournament-info h2 {

            font-size: 1.4rem;

            margin-bottom: 10px;

        }


        .info-badge {

            display: inline-block;

            padding: 7px 12px;

            margin: 4px;

            border-radius: 20px;

            background: rgba(22,119,255,0.12);

            border:
                1px solid
                rgba(22,119,255,0.35);

            color: #fff;

            font-size: 0.8rem;

        }


        .registration-card {

            background:
                rgba(10,18,35,0.95);

            border:
                1px solid
                rgba(70,130,180,0.25);

            border-radius: 16px;

            padding: 30px;

            margin-bottom: 25px;

        }


        .section-title {

            display: flex;

            align-items: center;

            gap: 10px;

            margin-bottom: 25px;

            padding-bottom: 12px;

            border-bottom:
                1px solid
                rgba(255,255,255,0.08);

        }


        .section-number {

            width: 35px;

            height: 35px;

            display: flex;

            align-items: center;

            justify-content: center;

            border-radius: 50%;

            background: #1677ff;

            font-weight: 800;

        }


        .player-card {

            border:
                1px solid
                rgba(70,130,180,0.2);

            border-radius: 12px;

            padding: 20px;

            margin-bottom: 15px;

            background:
                rgba(255,255,255,0.025);

        }


        .player-role {

            color: #4da3ff;

            font-weight: 700;

            font-size: 0.85rem;

        }


        .submit-button {

            min-height: 55px;

            font-size: 1rem;

            font-weight: 800;

        }

    </style>

</head>


<body>


<div class="registration-wrapper">


    <!-- =================================================
         HEADER
         ================================================= -->

    <div class="registration-header">

        <span class="text-info">
            <i class="bi bi-controller"></i>
            ESPORTS REGISTRATION
        </span>

        <h1>
            Register Your Team
        </h1>

        <p class="text-secondary">
            Build your squad and enter the battlefield.
        </p>

    </div>


    <!-- =================================================
         TOURNAMENT INFO
         ================================================= -->

    <div class="tournament-info">

        <h2>

            <i class="bi bi-trophy-fill"></i>

            <?php
            echo htmlspecialchars(
                $tournament['tournament_name']
            );
            ?>

        </h2>


        <div>

            <span class="info-badge">

                🎮

                <?php
                echo htmlspecialchars(
                    $tournament['game_name']
                );
                ?>

            </span>


            <span class="info-badge">

                🏆

                <?php
                echo htmlspecialchars(
                    $tournament['tournament_type']
                );
                ?>

            </span>


            <span class="info-badge">

                👥

                <?php
                echo $players_per_team;
                ?>

                Players / Team

            </span>


            <?php if ($substitutes_per_team > 0) { ?>

                <span class="info-badge">

                    🔄

                    <?php
                    echo $substitutes_per_team;
                    ?>

                    Substitute

                </span>

            <?php } ?>


            <span class="info-badge">

                📊

                <?php
                echo $current_teams;
                ?>

                /

                <?php
                echo $max_teams;
                ?>

                Teams

            </span>


            <?php if ($is_clash_squad && $clash_format) { ?>

                <span class="info-badge">

                    ⚔️

                    <?php
                    echo htmlspecialchars(
                        $clash_format
                    );
                    ?>

                </span>

            <?php } ?>

        </div>

    </div>


    <!-- =================================================
         REGISTRATION FORM
         ================================================= -->

    <form
        action="save-team.php"
        method="POST"
        enctype="multipart/form-data"
    >


        <input
            type="hidden"
            name="tournament_id"
            value="<?php
                echo $tournament_id;
            ?>"
        >


        <!-- =================================================
             TEAM INFORMATION
             ================================================= -->

        <div class="registration-card">


            <div class="section-title">

                <div class="section-number">
                    1
                </div>

                <div>

                    <h3 class="mb-0">
                        Team Information
                    </h3>

                    <small class="text-secondary">
                        Enter your team details
                    </small>

                </div>

            </div>


            <!-- TEAM NAME -->

            <div class="mb-4">

                <label class="form-label">

                    Team Name

                    <span class="text-danger">
                        *
                    </span>

                </label>

                <input
                    type="text"
                    name="team_name"
                    class="form-control inferno-input"
                    placeholder="Enter your team name"
                    maxlength="100"
                    required
                >

            </div>


            <!-- TEAM LOGO -->

            <div class="mb-4">

                <label class="form-label">

                    Team Logo

                </label>

                <input
                    type="file"
                    name="team_logo"
                    class="form-control inferno-input"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <small class="text-secondary">

                    JPG, PNG or WEBP.
                    Maximum 2MB.

                </small>

            </div>


            <!-- CAPTAIN -->

            <div class="row">


                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Captain Name
                    </label>

                    <input
                        type="text"
                        class="form-control inferno-input"
                        value="<?php
                            echo htmlspecialchars(
                                $captain['full_name']
                            );
                        ?>"
                        readonly
                    >

                </div>


                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Captain Email
                    </label>

                    <input
                        type="text"
                        class="form-control inferno-input"
                        value="<?php
                            echo htmlspecialchars(
                                $captain['email']
                            );
                        ?>"
                        readonly
                    >

                </div>


                <div class="col-md-4 mb-3">

                    <label class="form-label">
                        Captain Mobile
                    </label>

                    <input
                        type="text"
                        class="form-control inferno-input"
                        value="<?php
                            echo htmlspecialchars(
                                $captain['mobile']
                            );
                        ?>"
                        readonly
                    >

                </div>

            </div>

        </div>


        <!-- =================================================
             PLAYERS
             ================================================= -->

        <div class="registration-card">


            <div class="section-title">

                <div class="section-number">
                    2
                </div>

                <div>

                    <h3 class="mb-0">
                        Player Lineup
                    </h3>

                    <small class="text-secondary">

                        Enter player information

                    </small>

                </div>

            </div>


            <?php

            foreach (
                $roles
                as $index => $role
            ) {

                $player_number =
                    $index + 1;

                $is_substitute =
                    stripos(
                        $role,
                        'Substitute'
                    ) !== false;

            ?>

                <div class="player-card">


                    <div class="d-flex justify-content-between align-items-center mb-3">


                        <h5 class="mb-0">

                            Player
                            <?php
                            echo $player_number;
                            ?>

                        </h5>


                        <span class="player-role">

                            <?php
                            echo htmlspecialchars(
                                $role
                            );
                            ?>

                        </span>


                    </div>


                    <input
                        type="hidden"
                        name="players[<?php echo $index; ?>][role]"
                        value="<?php
                            echo htmlspecialchars(
                                $role
                            );
                        ?>"
                    >


                    <input
                        type="hidden"
                        name="players[<?php echo $index; ?>][is_substitute]"
                        value="<?php
                            echo $is_substitute
                                ? '1'
                                : '0';
                        ?>"
                    >


                    <div class="row">


                        <!-- PLAYER NAME -->

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Player Name *
                            </label>

                            <input
                                type="text"
                                name="players[<?php echo $index; ?>][player_name]"
                                class="form-control inferno-input"
                                placeholder="Real player name"
                                maxlength="100"
                                required
                            >

                        </div>


                        <!-- IN GAME NAME -->

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                In-Game Name *
                            </label>

                            <input
                                type="text"
                                name="players[<?php echo $index; ?>][in_game_name]"
                                class="form-control inferno-input"
                                placeholder="Gaming name / IGN"
                                maxlength="100"
                                required
                            >

                        </div>


                        <!-- PLAYER ID -->

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Player ID *
                            </label>

                            <input
                                type="text"
                                name="players[<?php echo $index; ?>][player_id]"
                                class="form-control inferno-input"
                                placeholder="Game UID / Player ID"
                                maxlength="100"
                                required
                            >

                        </div>


                        <!-- EMAIL -->

                        <div class="col-md-3 mb-3">

                            <label class="form-label">
                                Email
                            </label>

                            <input
                                type="email"
                                name="players[<?php echo $index; ?>][email]"
                                class="form-control inferno-input"
                                placeholder="Email"
                            >

                        </div>


                        <!-- MOBILE -->

                        <div class="col-md-3 mb-3">

                            <label class="form-label">
                                Mobile
                            </label>

                            <input
                                type="text"
                                name="players[<?php echo $index; ?>][mobile]"
                                class="form-control inferno-input"
                                placeholder="Mobile"
                                maxlength="20"
                            >

                        </div>


                    </div>

                </div>

            <?php } ?>

        </div>


        <!-- =================================================
             CONFIRMATION
             ================================================= -->

        <div class="registration-card">


            <div class="form-check mb-4">

                <input
                    class="form-check-input"
                    type="checkbox"
                    id="agree"
                    required
                >

                <label
                    class="form-check-label"
                    for="agree"
                >

                    I confirm that all player information
                    provided is correct and I agree to the
                    tournament rules.

                </label>

            </div>


            <button
                type="submit"
                class="btn btn-primary w-100 submit-button"
            >

                <i class="bi bi-fire"></i>

                Submit Team Registration

            </button>


        </div>


    </form>


</div>


</body>

</html>