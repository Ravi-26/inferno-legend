<?php

date_default_timezone_set('Asia/Kolkata');

session_start();

require_once "auth-check.php";
require_once "../config/database.php";


// =====================================================
// FILTER INPUTS
// =====================================================

$search = trim($_GET['search'] ?? '');

$game_id = (int) ($_GET['game_id'] ?? 0);

$status = strtolower(trim($_GET['status'] ?? ''));


// =====================================================
// VALID STATUS
// =====================================================

$allowed_statuses = [
    'pending',
    'approved',
    'rejected'
];

if (!in_array($status, $allowed_statuses, true)) {
    $status = '';
}


// =====================================================
// GET GAMES
// =====================================================

$games = [];

$game_stmt = $conn->prepare("
    SELECT
        id,
        game_name
    FROM games
    ORDER BY game_name ASC
");

$game_stmt->execute();

$game_result = $game_stmt->get_result();

while ($row = $game_result->fetch_assoc()) {

    $games[] = $row;

}

$game_stmt->close();


// =====================================================
// BUILD REGISTRATION QUERY
// =====================================================

$sql = "
    SELECT
        tr.id AS registration_id,
        tr.registration_status,

        t.id AS team_id,
        t.team_name,
        t.captain_name,
        t.status AS team_status,

        tournaments.id AS tournament_id,
        tournaments.tournament_name,

        games.id AS game_id,
        games.game_name

    FROM tournament_registrations tr

    INNER JOIN teams t
        ON tr.team_id = t.id

    INNER JOIN tournaments
        ON tr.tournament_id = tournaments.id

    INNER JOIN games
        ON tournaments.game_id = games.id

    WHERE 1 = 1
";

$params = [];

$types = '';


// =====================================================
// SEARCH
// =====================================================

if ($search !== '') {

    $sql .= "
        AND (
            t.team_name LIKE ?
            OR t.captain_name LIKE ?
            OR tournaments.tournament_name LIKE ?
        )
    ";

    $search_value = "%" . $search . "%";

    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;

    $types .= "sss";
}


// =====================================================
// GAME FILTER
// =====================================================

if ($game_id > 0) {

    $sql .= "
        AND games.id = ?
    ";

    $params[] = $game_id;

    $types .= "i";
}


// =====================================================
// STATUS FILTER
// =====================================================

if ($status !== '') {

    $sql .= "
        AND tr.registration_status = ?
    ";

    $params[] = $status;

    $types .= "s";
}


// =====================================================
// ORDER
// =====================================================

$sql .= "
    ORDER BY
        CASE
            WHEN tr.registration_status = 'pending'
            THEN 1
            WHEN tr.registration_status = 'approved'
            THEN 2
            WHEN tr.registration_status = 'rejected'
            THEN 3
            ELSE 4
        END,
        tr.id DESC
";


// =====================================================
// PREPARE QUERY
// =====================================================

$stmt = $conn->prepare($sql);


// =====================================================
// BIND PARAMETERS
// =====================================================

if (!empty($params)) {

    $stmt->bind_param(
        $types,
        ...$params
    );

}


$stmt->execute();

$result = $stmt->get_result();


// =====================================================
// GET COUNTS
// =====================================================

$count_stmt = $conn->prepare("
    SELECT
        SUM(
            CASE
                WHEN registration_status = 'pending'
                THEN 1
                ELSE 0
            END
        ) AS pending_count,

        SUM(
            CASE
                WHEN registration_status = 'approved'
                THEN 1
                ELSE 0
            END
        ) AS approved_count,

        SUM(
            CASE
                WHEN registration_status = 'rejected'
                THEN 1
                ELSE 0
            END
        ) AS rejected_count,

        COUNT(*) AS total_count

    FROM tournament_registrations
");

$count_stmt->execute();

$count_result = $count_stmt->get_result();

$counts = $count_result->fetch_assoc();

$count_stmt->close();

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
        Tournament Registrations | INFERNO LEGEND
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


        .page-header {

            margin-bottom: 30px;

        }


        .page-header h1 {

            font-weight: 800;

            letter-spacing: 0.5px;

        }


        .page-header p {

            color: #94a3b8;

        }


        .stat-card {

            background:
                rgba(255,255,255,0.04);

            border:
                1px solid rgba(255,255,255,0.08);

            border-radius: 16px;

            padding: 22px;

            height: 100%;

            transition: 0.25s;

        }


        .stat-card:hover {

            transform: translateY(-3px);

            border-color:
                rgba(77,163,255,0.45);

        }


        .stat-icon {

            width: 48px;

            height: 48px;

            display: flex;

            align-items: center;

            justify-content: center;

            border-radius: 12px;

            background:
                rgba(22,119,255,0.15);

            color: #4da3ff;

            font-size: 22px;

            margin-bottom: 12px;

        }


        .stat-number {

            font-size: 30px;

            font-weight: 800;

        }


        .stat-label {

            color: #94a3b8;

            font-size: 14px;

        }


        .filter-card {

            background:
                rgba(255,255,255,0.04);

            border:
                1px solid rgba(255,255,255,0.08);

            border-radius: 16px;

            padding: 22px;

            margin-top: 30px;

            margin-bottom: 25px;

        }


        .form-control,
        .form-select {

            background: #071426;

            color: #ffffff;

            border:
                1px solid #24415f;

            min-height: 45px;

        }


        .form-control:focus,
        .form-select:focus {

            background: #071426;

            color: #ffffff;

            border-color: #1677ff;

            box-shadow:
                0 0 0 0.2rem
                rgba(22,119,255,0.15);

        }


        .form-control::placeholder {

            color: #64748b;

        }


        .registration-card {

            background:
                rgba(255,255,255,0.04);

            border:
                1px solid rgba(255,255,255,0.08);

            border-radius: 16px;

            overflow: hidden;

        }


/* ================================
   REGISTRATION TABLE THEME
   ================================ */

.registration-card {

    background: #071426;

    border:
        1px solid rgba(77,163,255,0.18);

    border-radius: 16px;

    overflow: hidden;

}


/* TABLE */

.table {

    margin-bottom: 0;

    color: #ffffff;

    background: #071426;

}


/* TABLE HEADER */

.table thead {

    background: #0b1f3a;

}


.table thead th {

    color: #7db9ff;

    background: #0b1f3a;

    font-size: 13px;

    text-transform: uppercase;

    letter-spacing: 0.5px;

    padding: 16px;

    border-bottom:
        1px solid #24415f;

    white-space: nowrap;

}


/* TABLE BODY */

.table tbody {

    background: #071426;

}


.table tbody td {

    background: #071426;

    color: #ffffff;

    padding: 16px;

    vertical-align: middle;

    border-color:
        rgba(77,163,255,0.12);

}


/* HOVER EFFECT */

.table tbody tr:hover td {

    background: #0b1f3a;

}


/* TEAM NAME */

.team-name {

    color: #ffffff;

    font-weight: 700;

}


/* CAPTAIN */

.captain-name {

    color: #8fb3d9;

    font-size: 13px;

}


/* TOURNAMENT NAME */

.table tbody td:nth-child(5) {

    color: #e2e8f0;

}


        .table thead th {

            color: #94a3b8;

            font-size: 13px;

            text-transform: uppercase;

            letter-spacing: 0.5px;

            padding: 16px;

            border-bottom:
                1px solid #18324d;

            white-space: nowrap;

        }


        .table tbody td {

            padding: 16px;

            vertical-align: middle;

            border-color:
                rgba(255,255,255,0.06);

        }


        .team-name {

            font-weight: 700;

        }


        .captain-name {

            color: #94a3b8;

            font-size: 13px;

        }


        .game-badge {

            display: inline-block;

            padding: 6px 10px;

            border-radius: 8px;

            background:
                rgba(77,163,255,0.12);

            color: #4da3ff;

            font-size: 12px;

            font-weight: 700;

        }


        .status-badge {

            display: inline-block;

            padding: 6px 11px;

            border-radius: 50px;

            font-size: 12px;

            font-weight: 700;

            text-transform: uppercase;

        }


        .status-pending {

            background:
                rgba(245,158,11,0.12);

            color: #fbbf24;

        }


        .status-approved {

            background:
                rgba(34,197,94,0.12);

            color: #4ade80;

        }


        .status-rejected {

            background:
                rgba(239,68,68,0.12);

            color: #f87171;

        }


       .view-btn {

    display: inline-block;

    border: 1px solid #4da3ff;

    color: #4da3ff !important;

    background: rgba(77,163,255,0.08);

    border-radius: 8px;

    padding: 7px 12px;

    text-decoration: none;

    font-size: 13px;

    font-weight: 600;

    transition: 0.2s;

}


.view-btn:hover {

    background: #1677ff;

    color: #ffffff !important;

    border-color: #1677ff;

}


        .view-btn:hover {

            background: #1677ff;

            color: #ffffff;

            border-color: #1677ff;

        }


        .clear-btn {

            color: #94a3b8;

            text-decoration: none;

            font-size: 14px;

        }


        .clear-btn:hover {

            color: #ffffff;

        }


        .empty-state {

            padding: 60px 20px;

            text-align: center;

            color: #64748b;

        }


        .empty-state i {

            font-size: 45px;

            margin-bottom: 15px;

        }


        @media (max-width: 768px) {

            .page-wrapper {

                padding: 25px 12px;

            }

            .table-responsive {

                border-radius: 16px;

            }

        }

    
        .btn-inferno {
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

        .btn-inferno:hover {
            background: #0d63d8;
            border-color: #0d63d8;
            color: #ffffff !important;
        }

</style>

</head>


<body>


<div class="page-wrapper">

    <div class="container-fluid">


        <!-- =================================================
             HEADER
             ================================================= -->

        <div class="page-header">

            <h1>

                <i class="bi bi-people-fill"></i>

                Tournament Registrations

            </h1>

            <p class="mb-0">

                Manage team registrations for INFERNO LEGEND tournaments.

            </p>

        </div>


        <!-- =================================================
             STATISTICS
             ================================================= -->

        <div class="row g-3">


            <!-- TOTAL -->

            <div class="col-md-3">

                <div class="stat-card">

                    <div class="stat-icon">

                        <i class="bi bi-collection"></i>

                    </div>

                    <div class="stat-number">

                        <?php
                        echo (int) ($counts['total_count'] ?? 0);
                        ?>

                    </div>

                    <div class="stat-label">

                        Total Registrations

                    </div>

                </div>

            </div>


            <!-- PENDING -->

            <div class="col-md-3">

                <div class="stat-card">

                    <div class="stat-icon">

                        <i class="bi bi-hourglass-split"></i>

                    </div>

                    <div class="stat-number">

                        <?php
                        echo (int) ($counts['pending_count'] ?? 0);
                        ?>

                    </div>

                    <div class="stat-label">

                        Pending

                    </div>

                </div>

            </div>


            <!-- APPROVED -->

            <div class="col-md-3">

                <div class="stat-card">

                    <div class="stat-icon">

                        <i class="bi bi-check-circle"></i>

                    </div>

                    <div class="stat-number">

                        <?php
                        echo (int) ($counts['approved_count'] ?? 0);
                        ?>

                    </div>

                    <div class="stat-label">

                        Approved

                    </div>

                </div>

            </div>


            <!-- REJECTED -->

            <div class="col-md-3">

                <div class="stat-card">

                    <div class="stat-icon">

                        <i class="bi bi-x-circle"></i>

                    </div>

                    <div class="stat-number">

                        <?php
                        echo (int) ($counts['rejected_count'] ?? 0);
                        ?>

                    </div>

                    <div class="stat-label">

                        Rejected

                    </div>

                </div>

            </div>

        </div>


        <!-- =================================================
             FILTERS
             ================================================= -->

        <div class="filter-card">

            <form
                method="GET"
                action="tournament-registrations.php"
            >

                <div class="row g-3 align-items-end">


                    <!-- SEARCH -->

                    <div class="col-lg-5">

                        <label class="form-label">

                            Search

                        </label>

                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Team, captain or tournament..."
                            value="<?php
                                echo htmlspecialchars($search);
                            ?>"
                        >

                    </div>


                    <!-- GAME -->

                    <div class="col-lg-3">

                        <label class="form-label">

                            Game

                        </label>

                        <select
                            name="game_id"
                            class="form-select"
                        >

                            <option value="0">

                                All Games

                            </option>


                            <?php foreach ($games as $game) { ?>

                                <option
                                    value="<?php
                                        echo (int) $game['id'];
                                    ?>"
                                    <?php
                                    echo (
                                        $game_id ==
                                        (int) $game['id']
                                    )
                                        ? 'selected'
                                        : '';
                                    ?>
                                >

                                    <?php
                                    echo htmlspecialchars(
                                        $game['game_name']
                                    );
                                    ?>

                                </option>

                            <?php } ?>

                        </select>

                    </div>


                    <!-- STATUS -->

                    <div class="col-lg-2">

                        <label class="form-label">

                            Status

                        </label>

                        <select
                            name="status"
                            class="form-select"
                        >

                            <option value="">

                                All Status

                            </option>

                            <option
                                value="pending"
                                <?php
                                echo $status === 'pending'
                                    ? 'selected'
                                    : '';
                                ?>
                            >

                                Pending

                            </option>

                            <option
                                value="approved"
                                <?php
                                echo $status === 'approved'
                                    ? 'selected'
                                    : '';
                                ?>
                            >

                                Approved

                            </option>

                            <option
                                value="rejected"
                                <?php
                                echo $status === 'rejected'
                                    ? 'selected'
                                    : '';
                                ?>
                            >

                                Rejected

                            </option>

                        </select>

                    </div>


                    <!-- BUTTON -->

                    <div class="col-lg-2">

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >

                            <i class="bi bi-search"></i>

                            Filter

                        </button>

                    </div>

                </div>


                <?php
                if (
                    $search !== '' ||
                    $game_id > 0 ||
                    $status !== ''
                ) {
                ?>

                    <div class="mt-3">

                        <a
                            href="tournament-registrations.php"
                            class="clear-btn"
                        >

                            <i class="bi bi-x-circle"></i>

                            Clear Filters

                        </a>

                    </div>

                <?php } ?>

            </form>

        </div>


        <!-- =================================================
             REGISTRATION TABLE
             ================================================= -->

        <div class="registration-card">

            <div class="table-responsive">

                <table class="table">

                    <thead>

                        <tr>

                            <th>
                                #
                            </th>

                            <th>
                                Team
                            </th>

                            <th>
                                Captain
                            </th>

                            <th>
                                Game
                            </th>

                            <th>
                                Tournament
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php if ($result->num_rows > 0) { ?>


                        <?php
                        $serial = 1;
                        ?>


                        <?php while ($row = $result->fetch_assoc()) { ?>


                            <tr>


                                <!-- NUMBER -->

                                <td>

                                    <?php
                                    echo $serial++;
                                    ?>

                                </td>


                                <!-- TEAM -->

                                <td>

                                    <div class="team-name">

                                        <?php
                                        echo htmlspecialchars(
                                            $row['team_name']
                                        );
                                        ?>

                                    </div>

                                </td>


                                <!-- CAPTAIN -->

                                <td>

                                    <div class="captain-name">

                                        <i class="bi bi-person"></i>

                                        <?php
                                        echo htmlspecialchars(
                                            $row['captain_name']
                                        );
                                        ?>

                                    </div>

                                </td>


                                <!-- GAME -->

                                <td>

                                    <span class="game-badge">

                                        <?php
                                        echo htmlspecialchars(
                                            $row['game_name']
                                        );
                                        ?>

                                    </span>

                                </td>


                                <!-- TOURNAMENT -->

                                <td>

                                    <?php
                                    echo htmlspecialchars(
                                        $row['tournament_name']
                                    );
                                    ?>

                                </td>


                                <!-- STATUS -->

                                <td>

                                    <?php

                                    $row_status =
                                        strtolower(
                                            $row['registration_status']
                                        );

                                    ?>

                                    <span
                                        class="status-badge
                                        status-<?php
                                            echo htmlspecialchars(
                                                $row_status
                                            );
                                        ?>"
                                    >

                                        <?php
                                        echo htmlspecialchars(
                                            $row_status
                                        );
                                        ?>

                                    </span>

                                </td>


                                <!-- ACTION -->

                                <td>

                                    <a
                                        href="registration-view.php?id=<?php
                                            echo (int)
                                                $row['registration_id'];
                                        ?>"
                                        class="view-btn"
                                    >

                                        <i class="bi bi-eye"></i>

                                        View

                                    </a>

                                </td>


                            </tr>


                        <?php } ?>


                    <?php } else { ?>


                        <tr>

                            <td
                                colspan="7"
                                class="empty-state"
                            >

                                <i class="bi bi-inbox"></i>

                                <div>

                                    No registrations found.

                                </div>

                                <small>

                                    Try changing your search or filters.

                                </small>

                            </td>

                        </tr>


                    <?php } ?>


                    </tbody>

                </table>

            </div>

        </div>


    </div>

</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>



        <!-- =================================================
             BACK TO ADMIN DASHBOARD
             ================================================= -->

        <div class="text-center ">

            <a
                href="index.php"
                class="btn btn-inferno"
            >

                <i class="bi bi-arrow-left"></i>

                Back to Admin Dashboard

            </a>

        </div>

</body>

</html>