<?php

require_once "auth-check.php";

require_once "../config/database.php";

$page_title = "Admin Dashboard";

require_once "../includes/header.php";


// =====================================================
// GET DASHBOARD COUNTS
// =====================================================

$user_count = 0;
$team_count = 0;
$tournament_count = 0;
$match_count = 0;


// Users

$result = $conn->query(
    "SELECT COUNT(*) AS total FROM users"
);

if ($result) {

    $row = $result->fetch_assoc();

    $user_count = $row['total'];

}


// Teams

$result = $conn->query(
    "SELECT COUNT(*) AS total FROM teams"
);

if ($result) {

    $row = $result->fetch_assoc();

    $team_count = $row['total'];

}


// Tournaments

$result = $conn->query(
    "SELECT COUNT(*) AS total FROM tournaments"
);

if ($result) {

    $row = $result->fetch_assoc();

    $tournament_count = $row['total'];

}


// Matches

$result = $conn->query(
    "SELECT COUNT(*) AS total FROM matches"
);

if ($result) {

    $row = $result->fetch_assoc();

    $match_count = $row['total'];

}

?>

<main class="admin-page">

    <div class="container py-5">


        <!-- PAGE HEADER -->

        <div class="admin-header">

            <div>

                <span class="section-label">
                    INFERNO LEGEND
                </span>

                <h1>
                    Admin Dashboard
                </h1>

                <p>
                    Manage tournaments, teams, matches
                    and esports events.
                </p>

            </div>


            <a
                href="create-tournament.php"
                class="btn btn-inferno">

                <i class="bi bi-plus-circle"></i>

                Create Tournament

            </a>

        </div>


        <!-- STATISTICS -->

        <div class="row g-4 mt-3">


            <div class="col-md-6 col-xl-3">

                <div class="admin-stat-card">

                    <div class="admin-stat-icon">

                        <i class="bi bi-people-fill"></i>

                    </div>

                    <span>
                        Total Users
                    </span>

                    <strong>
                        <?php echo (int) $user_count; ?>
                    </strong>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="admin-stat-card">

                    <div class="admin-stat-icon">

                        <i class="bi bi-shield-fill"></i>

                    </div>

                    <span>
                        Total Teams
                    </span>

                    <strong>
                        <?php echo (int) $team_count; ?>
                    </strong>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="admin-stat-card">

                    <div class="admin-stat-icon">

                        <i class="bi bi-trophy-fill"></i>

                    </div>

                    <span>
                        Tournaments
                    </span>

                    <strong>
                        <?php echo (int) $tournament_count; ?>
                    </strong>

                </div>

            </div>


            <div class="col-md-6 col-xl-3">

                <div class="admin-stat-card">

                    <div class="admin-stat-icon">

                        <i class="bi bi-controller"></i>

                    </div>

                    <span>
                        Matches
                    </span>

                    <strong>
                        <?php echo (int) $match_count; ?>
                    </strong>

                </div>

            </div>


        </div>


        <!-- ADMIN MENU -->

        <div class="row g-4 mt-4">


            <div class="col-md-6 col-lg-4">

                <a
                    href="tournaments.php"
                    class="admin-menu-card">

                    <i class="bi bi-trophy-fill"></i>

                    <h4>
                        Tournaments
                    </h4>

                    <p>
                        Create and manage tournaments.
                    </p>

                </a>

            </div>


            <div class="col-md-6 col-lg-4">

                <a
                    href="teams.php"
                    class="admin-menu-card">

                    <i class="bi bi-people-fill"></i>

                    <h4>
                        Teams
                    </h4>

                    <p>
                        Manage registered teams.
                    </p>

                </a>

            </div>


            <div class="col-md-6 col-lg-4">

                <a
                    href="tournament-registrations.php"
                    class="admin-menu-card">

                    <i class="bi bi-clipboard-check-fill"></i>

                    <h4>
                        Registrations
                    </h4>

                    <p>
                        Review and manage tournament registrations.
                    </p>

                </a>

            </div>


            <div class="col-md-6 col-lg-4">

                <a
                    href="matches.php"
                    class="admin-menu-card">

                    <i class="bi bi-calendar-event-fill"></i>

                    <h4>
                        Matches
                    </h4>

                    <p>
                        Schedule and manage matches.
                    </p>

                </a>

            </div>


            <div class="col-md-6 col-lg-4">

                <a
                    href="result.php"
                    class="admin-menu-card">

                    <i class="bi bi-bar-chart-fill"></i>

                    <h4>
                        Results
                    </h4>

                    <p>
                        Enter match results and points.
                    </p>

                </a>

            </div>


            <div class="col-md-6 col-lg-4">

                <a
                    href="announcement.php"
                    class="admin-menu-card">

                    <i class="bi bi-megaphone-fill"></i>

                    <h4>
                        Announcements
                    </h4>

                    <p>
                        Publish esports news and updates.
                    </p>

                </a>

            </div>


        </div>

    </div>

</main>


<?php

require_once "../includes/footer.php";

?>