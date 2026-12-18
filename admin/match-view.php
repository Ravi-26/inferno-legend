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
// GET MATCH DETAILS
// =====================================================

$stmt = $conn->prepare("
    SELECT
        m.id,
        m.tournament_id,
        m.round_id,
        m.match_name,
        m.match_number,
        m.match_date,
        m.map_name,
        m.room_id,
        m.room_password,
        m.status,
        m.created_at,
        m.updated_at,

        t.tournament_name,
        t.status AS tournament_status,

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
// SUCCESS MESSAGE
// =====================================================

$success_message = '';

if (isset($_GET['success'])) {

if ($_GET['success'] === 'created') {

    $success_message =
        "Match created successfully.";

} elseif ($_GET['success'] === 'updated') {

    $success_message =
        "Match updated successfully.";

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

        <?= htmlspecialchars(
            $match['match_name']
        ) ?>

        |

        INFERNO LEGEND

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

            font-size: 36px;

            font-weight: 800;

            margin-bottom: 5px;

        }


        .subtitle {

            color: #8fa9c7;

            margin-bottom: 30px;

        }


        .success-message {

            background:
                rgba(34,197,94,0.10);

            border:
                1px solid rgba(34,197,94,0.35);

            color: #4ade80;

            padding: 13px 16px;

            border-radius: 10px;

            margin-bottom: 20px;

        }


        .match-card {

            background: #071426;

            border:
                1px solid #1c3d66;

            border-radius: 16px;

            overflow: hidden;

        }


        .match-header {

            background: #0b1f3a;

            padding: 28px;

            border-bottom:
                1px solid #1c3d66;

        }


        .game-badge {

            display: inline-block;

            background: #1677ff;

            color: #ffffff;

            padding: 7px 13px;

            border-radius: 50px;

            font-size: 12px;

            font-weight: 800;

            margin-bottom: 14px;

        }


        .match-name {

            font-size: 30px;

            font-weight: 800;

            margin-bottom: 6px;

        }


        .tournament-name {

            color: #8fb3d9;

            font-size: 15px;

        }


        .match-number {

            color: #4da3ff;

            font-weight: 700;

        }


        .info-box {

            background: #020c1c;

            border:
                1px solid #1c3d66;

            border-radius: 12px;

            padding: 20px;

            height: 100%;

        }


        .info-label {

            color: #7fa4ce;

            font-size: 13px;

            margin-bottom: 8px;

        }


        .info-value {

            color: #ffffff;

            font-size: 17px;

            font-weight: 700;

            word-break: break-word;

        }


        .status-badge {

            display: inline-block;

            padding: 7px 13px;

            border-radius: 50px;

            font-size: 12px;

            font-weight: 800;

            text-transform: uppercase;

        }


        .status-scheduled {

            background:
                rgba(77,163,255,0.12);

            color: #4da3ff;

        }


        .status-live {

            background:
                rgba(34,197,94,0.12);

            color: #4ade80;

        }


        .status-completed {

            background:
                rgba(168,85,247,0.12);

            color: #c084fc;

        }


        .status-cancelled {

            background:
                rgba(239,68,68,0.12);

            color: #f87171;

        }


        .section {

            padding: 25px;

            border-top:
                1px solid #1c3d66;

        }


        .section-title {

            font-size: 18px;

            font-weight: 800;

            margin-bottom: 18px;

        }


        .coming-soon {

            background:
                rgba(77,163,255,0.06);

            border:
                1px dashed #24415f;

            border-radius: 12px;

            padding: 25px;

            color: #8fa9c7;

            text-align: center;

        }


        .coming-soon i {

            font-size: 35px;

            color: #4da3ff;

            display: block;

            margin-bottom: 10px;

        }


        .btn-back {

            display: inline-block;

            margin-top: 22px;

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


        .btn-edit {

            display: inline-block;

            padding: 9px 15px;

            border:
                1px solid #24415f;

            border-radius: 8px;

            color: #8fb3d9;

            text-decoration: none;

            font-weight: 600;

            margin-left: 8px;

        }


        .btn-edit:hover {

            background: #0b1f3a;

            color: #ffffff;

            border-color: #4da3ff;

        }


        @media (max-width: 768px) {

            .page-title {

                font-size: 28px;

            }

            .match-name {

                font-size: 24px;

            }

        }

    </style>

</head>


<body>


<div class="page-wrapper">

    <div class="container">


        <!-- PAGE HEADER -->

        <div>

            <div class="page-title">

                <i class="bi bi-controller"></i>

                Match Details

            </div>

            <div class="subtitle">

                View and manage this tournament match.

            </div>

        </div>


        <!-- SUCCESS -->

        <?php if ($success_message !== '') { ?>

            <div class="success-message">

                <i class="bi bi-check-circle-fill"></i>

                <?= htmlspecialchars(
                    $success_message
                ) ?>

            </div>

        <?php } ?>


        <!-- MATCH CARD -->

        <div class="match-card">


            <!-- HEADER -->

            <div class="match-header">


                <span class="game-badge">

                    <?= htmlspecialchars(
                        $match['game_name']
                    ) ?>

                </span>


                <div class="match-name">

                    <?= htmlspecialchars(
                        $match['match_name']
                    ) ?>

                </div>


                <div class="tournament-name">

                    <?= htmlspecialchars(
                        $match['tournament_name']
                    ) ?>

                    |

                    <span class="match-number">

                        Match #<?= (int)
                            $match['match_number'] ?>

                    </span>

                </div>


            </div>


            <!-- INFORMATION -->

            <div class="p-4">

                <div class="row g-4">


                    <!-- GAME -->

                    <div class="col-md-4">

                        <div class="info-box">

                            <div class="info-label">

                                Game

                            </div>

                            <div class="info-value">

                                <?= htmlspecialchars(
                                    $match['game_name']
                                ) ?>

                            </div>

                        </div>

                    </div>


                    <!-- MATCH NUMBER -->

                    <div class="col-md-4">

                        <div class="info-box">

                            <div class="info-label">

                                Match Number

                            </div>

                            <div class="info-value">

                                #<?= (int)
                                    $match['match_number'] ?>

                            </div>

                        </div>

                    </div>


                    <!-- STATUS -->

                    <div class="col-md-4">

                        <div class="info-box">

                            <div class="info-label">

                                Status

                            </div>

                            <div class="info-value">

                                <?php

                                $match_status =
                                    strtolower(
                                        $match['status']
                                    );

                                ?>

                                <span
                                    class="status-badge
                                    status-<?=
                                        htmlspecialchars(
                                            $match_status
                                        ) ?>"
                                >

                                    <?= htmlspecialchars(
                                        $match_status
                                    ) ?>

                                </span>

                            </div>

                        </div>

                    </div>


                    <!-- DATE -->

                    <div class="col-md-6">

                        <div class="info-box">

                            <div class="info-label">

                                Match Date & Time

                            </div>

                            <div class="info-value">

                                <?php

                                if (
                                    !empty(
                                        $match['match_date']
                                    )
                                ) {

                                    echo date(
                                        'd M Y, h:i A',
                                        strtotime(
                                            $match['match_date']
                                        )
                                    );

                                } else {

                                    echo 'Not scheduled';

                                }

                                ?>

                            </div>

                        </div>

                    </div>


                    <!-- MAP -->

                    <div class="col-md-6">

                        <div class="info-box">

                            <div class="info-label">

                                Map

                            </div>

                            <div class="info-value">

                                <?php

                                if (
                                    !empty(
                                        $match['map_name']
                                    )
                                ) {

                                    echo htmlspecialchars(
                                        $match['map_name']
                                    );

                                } else {

                                    echo 'Not specified';

                                }

                                ?>

                            </div>

                        </div>

                    </div>


                    <!-- ROOM ID -->

                    <div class="col-md-6">

                        <div class="info-box">

                            <div class="info-label">

                                Room ID

                            </div>

                            <div class="info-value">

                                <?php

                                if (
                                    !empty(
                                        $match['room_id']
                                    )
                                ) {

                                    echo htmlspecialchars(
                                        $match['room_id']
                                    );

                                } else {

                                    echo 'Not available';

                                }

                                ?>

                            </div>

                        </div>

                    </div>


                    <!-- ROOM PASSWORD -->

                    <div class="col-md-6">

                        <div class="info-box">

                            <div class="info-label">

                                Room Password

                            </div>

                            <div class="info-value">

                                <?php

                                if (
                                    !empty(
                                        $match['room_password']
                                    )
                                ) {

                                    echo htmlspecialchars(
                                        $match['room_password']
                                    );

                                } else {

                                    echo 'Not available';

                                }

                                ?>

                            </div>

                        </div>

                    </div>


                </div>

            </div>


            <!-- FUTURE MATCH MANAGEMENT -->

<div class="section">

    <div class="section-title">

        <i class="bi bi-bar-chart-fill"></i>

        Match Management

    </div>


<div class="d-flex flex-wrap gap-2">

    <a
        href="match-teams.php?id=<?= (int)$match['id'] ?>"
        style="
            display:inline-block;
            padding:11px 18px;
            background:#1677ff;
            color:#ffffff;
            border-radius:8px;
            text-decoration:none;
            font-weight:700;
        "
    >
        <i class="bi bi-people-fill"></i>
        Assign Teams
    </a>


    <a
        href="match-results.php?id=<?= (int)$match['id'] ?>"
        style="
            display:inline-block;
            padding:11px 18px;
            background:#0b1f3a;
            color:#4da3ff;
            border:1px solid #1677ff;
            border-radius:8px;
            text-decoration:none;
            font-weight:700;
        "
    >
        <i class="bi bi-bar-chart-fill"></i>
        Enter Results
    </a>

</div>

</div>


                <div class="coming-soon">

                    <i class="bi bi-info-circle"></i>

                    <strong>

                        Manage This Match

                    </strong>

                    <br>

                    <small>

                        Use <strong>Assign Teams</strong> to manage participating
                        teams, or choose <strong>Enter Results</strong> to record
                        match scores and update the leaderboard.

                    </small>

                </div>

            </div>


        </div>


        <!-- BUTTONS -->

        <div>

            <a
                href="matches.php?tournament_id=<?= (int)$match['tournament_id'] ?>"
                class="btn-back"
            >

                <i class="bi bi-arrow-left"></i>

                Back to Matches

            </a>


            <a
                href="match-edit.php?id=<?= (int)$match['id'] ?>"
                class="btn-edit"
            >

                <i class="bi bi-pencil"></i>

                Edit Match

            </a>

        </div>


    </div>

</div>


</body>

</html>