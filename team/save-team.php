<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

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


$user_id =
    (int) $_SESSION['user_id'];


// =====================================================
// ONLY POST
// =====================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: ../index.php");

    exit;

}


// =====================================================
// INPUT
// =====================================================
$tournament_id =
    (int) ($_POST['tournament_id'] ?? 0);


// ======================================================
// GET GAME ID FROM TOURNAMENT
// ======================================================

$game_stmt = $conn->prepare("
    SELECT game_id
    FROM tournaments
    WHERE id = ?
    LIMIT 1
");

$game_stmt->bind_param(
    "i",
    $tournament_id
);

$game_stmt->execute();

$game_result = $game_stmt->get_result();

if ($game_result->num_rows !== 1) {
    die("Tournament not found.");
}

$game_row = $game_result->fetch_assoc();

$game_id = (int) $game_row['game_id'];

$game_stmt->close();


$team_name =
    trim($_POST['team_name'] ?? '');

$players =
    $_POST['players'] ?? [];


// =====================================================
// BASIC VALIDATION
// =====================================================

if (
    $tournament_id <= 0 ||
    $team_name === ''
) {

    die("Invalid registration data.");

}


if (empty($players)) {

    die("No players were submitted.");

}


// =====================================================
// GET USER
// =====================================================

$user_stmt = $conn->prepare("
    SELECT
        full_name,
        email,
        mobile
    FROM users
    WHERE id = ?
    LIMIT 1
");

$user_stmt->bind_param(
    "i",
    $user_id
);

$user_stmt->execute();

$user_result =
    $user_stmt->get_result();


if ($user_result->num_rows !== 1) {

    die("User account not found.");

}


$user =
    $user_result->fetch_assoc();


// =====================================================
// GET TOURNAMENT
// =====================================================

$tournament_stmt = $conn->prepare("
    SELECT
        t.*,
        g.game_code
    FROM tournaments t
    INNER JOIN games g
        ON t.game_id = g.id
    WHERE t.id = ?
    LIMIT 1
");

$tournament_stmt->bind_param(
    "i",
    $tournament_id
);

$tournament_stmt->execute();

$tournament_result =
    $tournament_stmt->get_result();


if (
    $tournament_result->num_rows !== 1
) {

    die("Tournament not found.");

}


$tournament =
    $tournament_result->fetch_assoc();


// =====================================================
// CHECK REGISTRATION STATUS
// =====================================================

if (
    $tournament['status']
    !==
    'registration_open'
) {

    die("Registration is closed.");

}


// =====================================================
// CHECK TEAM LIMIT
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

$count =
    $count_result->fetch_assoc();

if (
    (int) $count['total']
    >=
    (int) $tournament['max_teams']
) {

    die("Tournament is full.");

}


// ======================================================
// CHECK TEAM NAME WITHIN SAME GAME
// ======================================================

$name_stmt = $conn->prepare("
    SELECT id
    FROM teams
    WHERE game_id = ?
      AND team_name = ?
    LIMIT 1
");

$name_stmt->bind_param(
    "is",
    $game_id,
    $team_name
);

$name_stmt->execute();

$name_result = $name_stmt->get_result();

if ($name_result->num_rows > 0) {
    echo "
<!DOCTYPE html>
<html lang='en'>
<head>

    <meta charset='UTF-8'>

    <meta name='viewport' content='width=device-width, initial-scale=1.0'>

    <title>Team Already Exists | INFERNO LEGEND</title>

    <link
        href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css'
        rel='stylesheet'
    >

    <style>

        body {
            background: #050b18;
            color: white;
            font-family: Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .notice-card {
            width: 90%;
            max-width: 600px;
            background: #0b1529;
            border: 1px solid #1c3d66;
            border-radius: 18px;
            padding: 45px;
            text-align: center;
        }

        .icon {
            font-size: 60px;
            margin-bottom: 20px;
        }

        h1 {
            font-weight: 700;
            margin-bottom: 15px;
        }

        p {
            color: #8da4c7;
            font-size: 17px;
            line-height: 1.6;
        }

        .btn-back {
            display: inline-block;
            margin-top: 20px;
            background: #1677ff;
            color: white;
            text-decoration: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: bold;
        }

        .btn-back:hover {
            background: #0865e5;
            color: white;
        }

    </style>

</head>

<body>

    <div class='notice-card'>

        <div class='icon'>⚠️</div>

        <h1>Team Name Already Exists</h1>

        <p>
            This team name is already registered for this game.
            Please choose a different team name.
        </p>

        <a
            href='../register-team.php?tournament_id=" . (int)$tournament_id . "'
            class='btn-back'
        >
            ← Choose Another Team Name
        </a>

    </div>

</body>

</html>
";

exit;
}

$name_stmt->close();


// =====================================================
// CHECK CAPTAIN ALREADY REGISTERED
// =====================================================

$captain_stmt = $conn->prepare("
    SELECT
        tr.id
    FROM tournament_registrations tr

    INNER JOIN teams t
        ON tr.team_id = t.id

    WHERE tr.tournament_id = ?

    AND t.captain_user_id = ?

    AND tr.registration_status
        IN ('pending', 'approved')

    LIMIT 1
");

$captain_stmt->bind_param(
    "ii",
    $tournament_id,
    $user_id
);

$captain_stmt->execute();

$captain_result =
    $captain_stmt->get_result();


if ($captain_result->num_rows > 0) {

    echo "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Registration Notice | INFERNO LEGEND</title>

        <link
            href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css'
            rel='stylesheet'
        >

        <style>
            body {
                background: #050b18;
                color: white;
                font-family: Arial, sans-serif;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .notice-card {
                width: 90%;
                max-width: 600px;
                background: #0b1529;
                border: 1px solid #1c3d66;
                border-radius: 18px;
                padding: 45px;
                text-align: center;
            }

            .icon {
                font-size: 60px;
                margin-bottom: 20px;
            }

            h1 {
                font-weight: 700;
                margin-bottom: 15px;
            }

            p {
                color: #8da4c7;
                font-size: 17px;
                line-height: 1.6;
            }

            .btn-back {
                display: inline-block;
                margin-top: 20px;
                background: #1677ff;
                color: white;
                text-decoration: none;
                padding: 12px 25px;
                border-radius: 8px;
                font-weight: bold;
            }

            .btn-back:hover {
                background: #0865e5;
                color: white;
            }
        </style>
    </head>

    <body>

        <div class='notice-card'>

            <div class='icon'>⚠️</div>

            <h1>Registration Already Exists</h1>

            <p>
                You have already registered a team for this tournament.
            </p>

            <a
                href='../tournament-view.php?id=" . (int)$tournament_id . "'
                class='btn-back'
            >
                ← Back to Tournament
            </a>

        </div>

    </body>
    </html>
    ";

    exit;
}


// =====================================================
// GET REQUIRED PLAYER COUNT
// =====================================================

$required_players =
    (int) $tournament['players_per_team'];

$required_substitutes =
    (int) $tournament['substitutes_per_team'];


// =====================================================
// CLASH SQUAD PLAYER COUNT
// =====================================================

$is_clash_squad =
    (
        strtoupper($tournament['game_code']) === 'FREE_FIRE'
        &&
        strtolower($tournament['tournament_type']) === 'clash squad'
    );


if ($is_clash_squad) {

    $settings_stmt = $conn->prepare("
        SELECT clash_squad_format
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

    $format =
        $settings['clash_squad_format'] ?? '';

    $format_players = [

        '1v1' => 2,
        '2v2' => 4,
        '3v3' => 6,
        '4v4' => 8

    ];

    if (
        isset(
            $format_players[$format]
        )
    ) {

        $required_players =
            $format_players[$format];

        $required_substitutes = 0;

    }

}


// =====================================================
// TOTAL EXPECTED
// =====================================================

$expected_players =
    $required_players +
    $required_substitutes;


// =====================================================
// VALIDATE PLAYER COUNT
// =====================================================

if (
    count($players)
    !==
    $expected_players
) {

    die(
        "Incorrect number of players submitted."
    );

}


// =====================================================
// VALIDATE PLAYER DATA
// =====================================================

$player_ids_seen = [];

$validated_players = [];


foreach (
    $players
    as $player
) {


    $player_name =
        trim(
            $player['player_name'] ?? ''
        );

    $in_game_name =
        trim(
            $player['in_game_name'] ?? ''
        );

    $game_player_id =
        trim(
            $player['player_id'] ?? ''
        );

    $email =
        trim(
            $player['email'] ?? ''
        );

    $mobile =
        trim(
            $player['mobile'] ?? ''
        );

    $role =
        trim(
            $player['role'] ?? ''
        );

    $is_substitute =
        (int)
        ($player['is_substitute'] ?? 0);


    if (
        $player_name === '' ||
        $in_game_name === '' ||
        $game_player_id === '' ||
        $role === ''
    ) {

        die(
            "All required player fields must be completed."
        );

    }


    // Duplicate Player ID

    $duplicate_key =
        strtolower(
            $game_player_id
        );


    if (
        isset(
            $player_ids_seen[$duplicate_key]
        )
    ) {

        die(
            "Duplicate Player ID found."
        );

    }


    $player_ids_seen[
        $duplicate_key
    ] = true;


    $validated_players[] = [

        'player_name' =>
            $player_name,

        'in_game_name' =>
            $in_game_name,

        'player_id' =>
            $game_player_id,

        'email' =>
            $email,

        'mobile' =>
            $mobile,

        'role' =>
            $role,

        'is_substitute' =>
            $is_substitute

    ];

}


// =====================================================
// TEAM LOGO
// =====================================================

$team_logo = null;


if (
    isset($_FILES['team_logo']) &&
    $_FILES['team_logo']['error']
    ===
    UPLOAD_ERR_OK
) {


    $file =
        $_FILES['team_logo'];


    // Maximum 2MB

    if (
        $file['size']
        >
        2 * 1024 * 1024
    ) {

        die(
            "Team logo must be less than 2MB."
        );

    }


    $extension =
        strtolower(
            pathinfo(
                $file['name'],
                PATHINFO_EXTENSION
            )
        );


    $allowed =
        [
            'jpg',
            'jpeg',
            'png',
            'webp'
        ];


    if (
        !in_array(
            $extension,
            $allowed,
            true
        )
    ) {

        die(
            "Invalid team logo format."
        );

    }


    $upload_directory =
        "../assets/uploads/teams/";


    if (
        !is_dir(
            $upload_directory
        )
    ) {

        mkdir(
            $upload_directory,
            0777,
            true
        );

    }


    $new_name =
        "team_" .
        time() .
        "_" .
        bin2hex(
            random_bytes(4)
        ) .
        "." .
        $extension;


    $destination =
        $upload_directory .
        $new_name;


    if (
        !move_uploaded_file(
            $file['tmp_name'],
            $destination
        )
    ) {

        die(
            "Failed to upload team logo."
        );

    }


    $team_logo =
        "assets/uploads/teams/" .
        $new_name;

}


// =====================================================
// START DATABASE TRANSACTION
// =====================================================

$conn->begin_transaction();


try {


    // =================================================
    // CREATE TEAM
    // =================================================

$team_stmt = $conn->prepare("
    INSERT INTO teams
    (
        game_id,
        team_name,
        team_logo,
        captain_user_id,
        captain_name,
        captain_email,
        captain_mobile,
        status
    )
    VALUES
    (?, ?, ?, ?, ?, ?, ?, 'pending')
");


$team_stmt->bind_param(
    "ississs",
    $game_id,
    $team_name,
    $team_logo,
    $user_id,
    $user['full_name'],
    $user['email'],
    $user['mobile']
);


    if (
        !$team_stmt->execute()
    ) {

        throw new Exception(
            "Failed to create team."
        );

    }


    $team_id =
        $conn->insert_id;


    // =================================================
    // CREATE / FIND PLAYERS
    // =================================================

    $player_insert_stmt = $conn->prepare("
        INSERT INTO players
        (
            user_id,
            player_name,
            in_game_name,
            player_id,
            email,
            mobile
        )
        VALUES
        (?, ?, ?, ?, ?, ?)
    ");


    $team_player_stmt = $conn->prepare("
        INSERT INTO team_players
        (
            team_id,
            player_id,
            role_name,
            is_captain,
            is_substitute
        )
        VALUES
        (?, ?, ?, ?, ?)
    ");


    foreach (
        $validated_players
        as $index => $player
    ) {


        // ---------------------------------------------
        // Captain detection
        // ---------------------------------------------

        $is_captain =
            (
                $index === 0
            )
            ? 1
            : 0;


        // ---------------------------------------------
        // Create player
        // ---------------------------------------------

        $player_user_id =
            null;


        $player_insert_stmt->bind_param(
            "isssss",
            $player_user_id,
            $player['player_name'],
            $player['in_game_name'],
            $player['player_id'],
            $player['email'],
            $player['mobile']
        );


        if (
            !$player_insert_stmt->execute()
        ) {

            throw new Exception(
                "Failed to create player."
            );

        }


        $new_player_id =
            $conn->insert_id;


        // ---------------------------------------------
        // Connect player to team
        // ---------------------------------------------

        $team_player_stmt->bind_param(
            "iisii",
            $team_id,
            $new_player_id,
            $player['role'],
            $is_captain,
            $player['is_substitute']
        );


        if (
            !$team_player_stmt->execute()
        ) {

            throw new Exception(
                "Failed to connect player to team."
            );

        }

    }


    // =================================================
    // CREATE TOURNAMENT REGISTRATION
    // =================================================

    $registration_stmt =
        $conn->prepare("
            INSERT INTO tournament_registrations
            (
                tournament_id,
                team_id,
                registration_status
            )
            VALUES
            (?, ?, 'pending')
        ");


    $registration_stmt->bind_param(
        "ii",
        $tournament_id,
        $team_id
    );


    if (
        !$registration_stmt->execute()
    ) {

        throw new Exception(
            "Failed to register team."
        );

    }


    // =================================================
    // COMMIT
    // =================================================

    $conn->commit();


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
            Registration Successful | INFERNO LEGEND
        </title>

        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
            rel="stylesheet"
        >

        <link
            rel="stylesheet"
            href="../assets/css/style.css"
        >

    </head>


    <body>


    <div
        class="container text-center"
        style="padding-top:100px;"
    >


        <div
            class="registration-card"
            style="max-width:650px;margin:auto;"
        >


            <div
                style="font-size:60px;"
            >
                🔥
            </div>


            <h1>
                Registration Submitted!
            </h1>


            <p class="text-secondary">

                Your team

                <strong>

                    <?php
                    echo htmlspecialchars(
                        $team_name
                    );
                    ?>

                </strong>

                has been registered successfully.

            </p>


            <div class="alert alert-info">

                Status:

                <strong>
                    Pending Approval
                </strong>

            </div>


            <a
                href="../index.php"
                class="btn btn-primary"
            >

                Back to Home

            </a>


        </div>


    </div>


    </body>

    </html>

    <?php


}
catch (
    Exception $e
) {


    $conn->rollback();


    die(
        "Registration failed: " .
        htmlspecialchars(
            $e->getMessage()
        )
    );

}

?>