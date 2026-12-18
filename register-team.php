<?php

session_start();

require_once "config/database.php";

date_default_timezone_set('Asia/Kolkata');


// =====================================================
// GET TOURNAMENT ID
// =====================================================

if (!isset($_GET['tournament_id']) || !is_numeric($_GET['tournament_id'])) {

    die("Invalid tournament ID.");

}

$tournament_id = (int) $_GET['tournament_id'];


// =====================================================
// GET TOURNAMENT DETAILS
// =====================================================

$sql = "
    SELECT
        tournaments.*,
        games.game_name,
        games.game_code
    FROM tournaments
    INNER JOIN games
        ON tournaments.game_id = games.id
    WHERE tournaments.id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $tournament_id);

$stmt->execute();

$result = $stmt->get_result();

$tournament = $result->fetch_assoc();

$stmt->close();


if (!$tournament) {

    die("Tournament not found.");

}


// =====================================================
// CHECK REGISTRATION STATUS
// =====================================================

if ($tournament['status'] !== 'registration_open') {

    die("Registration is currently closed for this tournament.");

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
        Register Team | <?= htmlspecialchars($tournament['tournament_name']) ?>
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


        .container {

            max-width: 900px;

            margin-top: 50px;

            margin-bottom: 50px;

        }


        .registration-card {

            background: #0b1529;

            border: 1px solid #1c3d66;

            border-radius: 18px;

            padding: 35px;

        }


        .page-title {

            color: white;

            font-size: 36px;

            font-weight: 700;

        }


        .subtitle {

            color: #8da4c7;

        }


        .tournament-info {

            background: #102746;

            border: 1px solid #1c3d66;

            border-radius: 12px;

            padding: 20px;

            margin-bottom: 30px;

        }


        .game-badge {

            display: inline-block;

            background: #1677ff;

            color: white;

            padding: 7px 15px;

            border-radius: 20px;

            font-weight: bold;

        }


        .form-label {

            color: #8fc4ff;

            font-weight: 600;

        }


        .form-control {

            background: #071225;

            border: 1px solid #1c3d66;

            color: white;

        }


        .form-control:focus {

            background: #071225;

            color: white;

            border-color: #1677ff;

            box-shadow: 0 0 0 0.2rem rgba(22,119,255,.15);

        }


        .form-control::placeholder {

            color: #667c9e;

        }


        .btn-register {

            background: #1677ff;

            border: none;

            color: white;

            padding: 12px 25px;

            font-weight: bold;

            border-radius: 8px;

        }


        .btn-register:hover {

            background: #0865e5;

            color: white;

        }


        .btn-back {

            border: 1px solid #1677ff;

            color: #66b3ff;

            padding: 11px 20px;

            border-radius: 8px;

        }


        .btn-back:hover {

            background: #1677ff;

            color: white;

        }

    </style>

</head>


<body>


<div class="container">


    <div class="registration-card">


        <!-- PAGE HEADER -->

        <div class="mb-4">

            <h1 class="page-title">

                Register Your Team

            </h1>

            <p class="subtitle">

                Register your team for the selected esports tournament.

            </p>

        </div>


        <!-- TOURNAMENT INFORMATION -->

        <div class="tournament-info">


            <span class="game-badge">

                <?= htmlspecialchars($tournament['game_name']) ?>

            </span>


            <h2 class="mt-3">

                <?= htmlspecialchars($tournament['tournament_name']) ?>

            </h2>


            <div class="row mt-3">


                <div class="col-md-4">

                    <strong>Game</strong>

                    <br>

                    <?= htmlspecialchars($tournament['game_name']) ?>

                </div>


                <div class="col-md-4">

                    <strong>Tournament Type</strong>

                    <br>

                    <?= htmlspecialchars($tournament['tournament_type']) ?>

                </div>


                <div class="col-md-4">

                    <strong>Maximum Teams</strong>

                    <br>

                    <?= htmlspecialchars($tournament['max_teams']) ?>

                </div>


            </div>


        </div>


        <!-- TEAM INFORMATION -->

        <h3 class="mb-3">

            Team Information

        </h3>


        <form
            action="team/save-team.php"
            method="POST"
            enctype="multipart/form-data"
        >


            <!-- IMPORTANT -->

            <input
                type="hidden"
                name="tournament_id"
                value="<?= (int)$tournament['id'] ?>"
            >


            <!-- TEAM NAME -->

            <div class="mb-3">

                <label class="form-label">

                    Team Name

                </label>


                <input
                    type="text"
                    name="team_name"
                    class="form-control"
                    placeholder="Enter team name"
                    required
                >

            </div>


            <!-- TEAM LOGO -->

            <div class="mb-3">

                <label class="form-label">

                    Team Logo

                </label>


                <input
                    type="file"
                    name="team_logo"
                    class="form-control"
                    accept="image/*"
                >

            </div>


            <!-- CAPTAIN -->

            <h3 class="mt-4 mb-3">

                Captain Information

            </h3>


            <div class="row">


                <div class="col-md-6 mb-3">

                    <label class="form-label">

                        Captain Name

                    </label>


                    <input
                        type="text"
                        name="captain_name"
                        class="form-control"
                        placeholder="Enter captain name"
                        required
                    >

                </div>


                <div class="col-md-6 mb-3">

                    <label class="form-label">

                        Captain Email

                    </label>


                    <input
                        type="email"
                        name="captain_email"
                        class="form-control"
                        placeholder="Enter captain email"
                        required
                    >

                </div>


                <div class="col-md-6 mb-3">

                    <label class="form-label">

                        Captain Mobile

                    </label>


                    <input
                        type="text"
                        name="captain_mobile"
                        class="form-control"
                        placeholder="Enter mobile number"
                        required
                    >

                </div>


            </div>


<!-- ========================================= -->
<!-- VALORANT PLAYER ROSTER -->
<!-- ========================================= -->

<div class="mt-5">

    <h3 class="mb-3">
        Valorant Team Roster
    </h3>

    <p class="subtitle mb-4">
        Enter the details of all 4 Valorant players.
    </p>


    <!-- PLAYER 1 -->

    <div class="row mb-4">

        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 1 Name
            </label>

            <input
                type="text"
                name="players[0][player_name]"
                class="form-control"
                placeholder="Enter Player 1 name"
                required
            >

        </div>


        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 1 In-Game Name
            </label>

            <input
                type="text"
                name="players[0][in_game_name]"
                class="form-control"
                placeholder="Enter Player 1 in-game name"
                required
            >

        </div>


        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 1 ID
            </label>

            <input
                type="text"
                name="players[0][player_id]"
                class="form-control"
                placeholder="Enter Player 1 ID"
                required
            >

        </div>


        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 1 Role
            </label>

            <input
                type="text"
                name="players[0][role]"
                class="form-control"
                value="Player 1"
                required
            >

        </div>


        <input
            type="hidden"
            name="players[0][email]"
            value=""
        >

        <input
            type="hidden"
            name="players[0][mobile]"
            value=""
        >

        <input
            type="hidden"
            name="players[0][is_substitute]"
            value="0"
        >

    </div>


    <!-- PLAYER 2 -->

    <div class="row mb-4">

        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 2 Name
            </label>

            <input
                type="text"
                name="players[1][player_name]"
                class="form-control"
                placeholder="Enter Player 2 name"
                required
            >

        </div>


        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 2 In-Game Name
            </label>

            <input
                type="text"
                name="players[1][in_game_name]"
                class="form-control"
                placeholder="Enter Player 2 in-game name"
                required
            >

        </div>


        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 2 ID
            </label>

            <input
                type="text"
                name="players[1][player_id]"
                class="form-control"
                placeholder="Enter Player 2 ID"
                required
            >

        </div>


        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 2 Role
            </label>

            <input
                type="text"
                name="players[1][role]"
                class="form-control"
                value="Player 2"
                required
            >

        </div>


        <input
            type="hidden"
            name="players[1][email]"
            value=""
        >

        <input
            type="hidden"
            name="players[1][mobile]"
            value=""
        >

        <input
            type="hidden"
            name="players[1][is_substitute]"
            value="0"
        >

    </div>


    <!-- PLAYER 3 -->

    <div class="row mb-4">

        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 3 Name
            </label>

            <input
                type="text"
                name="players[2][player_name]"
                class="form-control"
                placeholder="Enter Player 3 name"
                required
            >

        </div>


        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 3 In-Game Name
            </label>

            <input
                type="text"
                name="players[2][in_game_name]"
                class="form-control"
                placeholder="Enter Player 3 in-game name"
                required
            >

        </div>


        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 3 ID
            </label>

            <input
                type="text"
                name="players[2][player_id]"
                class="form-control"
                placeholder="Enter Player 3 ID"
                required
            >

        </div>


        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 3 Role
            </label>

            <input
                type="text"
                name="players[2][role]"
                class="form-control"
                value="Player 3"
                required
            >

        </div>


        <input
            type="hidden"
            name="players[2][email]"
            value=""
        >

        <input
            type="hidden"
            name="players[2][mobile]"
            value=""
        >

        <input
            type="hidden"
            name="players[2][is_substitute]"
            value="0"
        >

    </div>


    <!-- PLAYER 4 -->

    <div class="row mb-4">

        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 4 Name
            </label>

            <input
                type="text"
                name="players[3][player_name]"
                class="form-control"
                placeholder="Enter Player 4 name"
                required
            >

        </div>


        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 4 In-Game Name
            </label>

            <input
                type="text"
                name="players[3][in_game_name]"
                class="form-control"
                placeholder="Enter Player 4 in-game name"
                required
            >

        </div>


        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 4 ID
            </label>

            <input
                type="text"
                name="players[3][player_id]"
                class="form-control"
                placeholder="Enter Player 4 ID"
                required
            >

        </div>


        <div class="col-md-6 mb-3">

            <label class="form-label">
                Player 4 Role
            </label>

            <input
                type="text"
                name="players[3][role]"
                class="form-control"
                value="Player 4"
                required
            >

        </div>


        <input
            type="hidden"
            name="players[3][email]"
            value=""
        >

        <input
            type="hidden"
            name="players[3][mobile]"
            value=""
        >

        <input
            type="hidden"
            name="players[3][is_substitute]"
            value="0"
        >

    </div>

</div>

            <!-- BUTTONS -->

            <div class="mt-4">


                <button
                    type="submit"
                    class="btn btn-register"
                >

                    Register Team

                </button>


                <a
                    href="tournament-view.php?id=<?= (int)$tournament['id'] ?>"
                    class="btn btn-back ms-2"
                >

                    ← Back

                </a>


            </div>


        </form>


    </div>

</div>


</body>

</html>