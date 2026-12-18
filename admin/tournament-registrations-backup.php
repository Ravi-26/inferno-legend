<?php

require_once "auth-check.php";

require_once "../config/database.php";

$page_title = "Tournament Registrations";

require_once "../includes/header.php";


// =====================================================
// FETCH TOURNAMENT REGISTRATIONS
// =====================================================

$sql = "
    SELECT
        tr.id AS registration_id,
        tr.registration_status,
        tr.registration_date,
        tr.approved_at,

        t.id AS team_id,
        t.team_name,
        t.captain_name,
        t.captain_email,
        t.captain_mobile,

        tournaments.id AS tournament_id,
        tournaments.tournament_name,

        games.game_name

    FROM tournament_registrations tr

    INNER JOIN teams t
        ON tr.team_id = t.id

    INNER JOIN tournaments
        ON tr.tournament_id = tournaments.id

    INNER JOIN games
        ON tournaments.game_id = games.id

    ORDER BY tr.registration_date DESC
";


$result = $conn->query($sql);

?>

<main class="admin-page">

    <div class="container py-5">

        <!-- HEADER -->

        <div class="admin-header">

            <div>

                <span class="section-label">
                    ADMIN PANEL
                </span>

                <h1>
                    Tournament Registrations
                </h1>

                <p>
                    View and manage teams registered for tournaments.
                </p>

            </div>

        </div>


        <!-- REGISTRATION TABLE -->

        <div class="admin-table-wrapper mt-5">

            <div class="table-responsive">

                <table class="table admin-table">

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Tournament</th>

                            <th>Game</th>

                            <th>Team</th>

                            <th>Captain</th>

                            <th>Email</th>

                            <th>Status</th>

                            <th>Registered</th>

                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php

                    if ($result && $result->num_rows > 0) {

                        while ($registration = $result->fetch_assoc()) {

                    ?>

                        <tr>

                            <!-- ID -->

                            <td>

                                #<?= (int)$registration['registration_id'] ?>

                            </td>


                            <!-- TOURNAMENT -->

                            <td>

                                <strong>

                                    <?= htmlspecialchars(
                                        $registration['tournament_name']
                                    ) ?>

                                </strong>

                            </td>


                            <!-- GAME -->

                            <td>

                                <span class="admin-game-badge">

                                    <?= htmlspecialchars(
                                        $registration['game_name']
                                    ) ?>

                                </span>

                            </td>


                            <!-- TEAM -->

                            <td>

                                <strong>

                                    <?= htmlspecialchars(
                                        $registration['team_name']
                                    ) ?>

                                </strong>

                            </td>


                            <!-- CAPTAIN -->

                            <td>

                                <?= htmlspecialchars(
                                    $registration['captain_name']
                                ) ?>

                            </td>


                            <!-- EMAIL -->

                            <td>

                                <?= htmlspecialchars(
                                    $registration['captain_email']
                                ) ?>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <?php

                                $status =
                                    strtolower(
                                        $registration['registration_status']
                                    );

                                ?>


                                <?php if ($status === 'pending'): ?>

                                    <span class="admin-status pending-status">

                                        PENDING

                                    </span>


                                <?php elseif ($status === 'approved'): ?>

                                    <span class="admin-status approved-status">

                                        APPROVED

                                    </span>


                                <?php elseif ($status === 'rejected'): ?>

                                    <span class="admin-status rejected-status">

                                        REJECTED

                                    </span>


                                <?php else: ?>

                                    <span class="admin-status">

                                        <?= htmlspecialchars(
                                            strtoupper($status)
                                        ) ?>

                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- DATE -->

                            <td>

                                <?= htmlspecialchars(
                                    $registration['registration_date']
                                ) ?>

                            </td>


                            <!-- ACTION -->

                            <td>

                                <a
                                    href="registration-view.php?id=<?= (int)$registration['registration_id'] ?>"
                                    class="btn btn-sm btn-outline-inferno"
                                >

                                    View

                                </a>

                            </td>

                        </tr>

                    <?php

                        }

                    } else {

                    ?>

                        <tr>

                            <td
                                colspan="9"
                                class="text-center py-5"
                            >

                                <i class="bi bi-people fs-1"></i>

                                <p class="mt-3">

                                    No tournament registrations found.

                                </p>

                            </td>

                        </tr>

                    <?php

                    }

                    ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</main>


<?php

require_once "../includes/footer.php";

?>