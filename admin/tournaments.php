<?php

require_once "auth-check.php";

require_once "../config/database.php";

$page_title = "Manage Tournaments";

require_once "../includes/header.php";

?>

<style>

    .registered-teams {

        color: #4da3ff;

        font-size: 16px;

        font-weight: 800;

    }


    .team-limit {

        color: #8fa9c7;

        font-size: 14px;

        font-weight: 600;

    }

</style>


<?php
// =====================================================
// FETCH TOURNAMENTS
// =====================================================

$sql = "
    SELECT
        tournaments.*,
        games.game_name,
        games.game_code,

        (
            SELECT COUNT(*)
            FROM tournament_registrations
            WHERE tournament_id = tournaments.id
            AND registration_status IN ('pending', 'approved')
        ) AS registered_teams

    FROM tournaments

    INNER JOIN games
        ON tournaments.game_id = games.id

    ORDER BY tournaments.created_at DESC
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
                    Tournaments
                </h1>

                <p>
                    Create and manage esports tournaments.
                </p>

            </div>


            <a
                href="create-tournament.php"
                class="btn btn-inferno">

                <i class="bi bi-plus-circle"></i>

                Create Tournament

            </a>

        </div>


        <!-- TOURNAMENT TABLE -->

        <div class="admin-table-wrapper mt-5">

            <div class="table-responsive">

                <table class="table admin-table">

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Tournament</th>

                            <th>Game</th>

                            <th>Type</th>

                            <th>Teams</th>

                            <th>Players</th>

                            <th>Status</th>

                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>

                    <?php

                    if ($result && $result->num_rows > 0) {

                        while ($tournament = $result->fetch_assoc()) {

                    ?>

                        <tr>

                            <td>
                                #<?php
                                echo $tournament['id'];
                                ?>
                            </td>


                            <td>

                                <strong>

                                    <?php
                                    echo htmlspecialchars(
                                        $tournament['tournament_name']
                                    );
                                    ?>

                                </strong>

                            </td>


                            <td>

                                <span class="admin-game-badge">

                                    <?php
                                    echo htmlspecialchars(
                                        $tournament['game_name']
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <?php
                                echo htmlspecialchars(
                                    $tournament['tournament_type']
                                );
                                ?>

                            </td>


                            <td>

                                <strong class="registered-teams">

                               <?php
                                 echo (int) $tournament['registered_teams'];
                                  ?>

                                </strong>

                               <span class="team-limit">

                                /

                               <?php
                                echo (int) $tournament['max_teams'];
                                 ?>

                              </span>

                            </td>

                            <td>

                                <?php
                                echo $tournament['max_players'];
                                ?>

                            </td>


                            <td>

                                <span class="admin-status">

                                    <?php
                                    echo str_replace(
                                        '_',
                                        ' ',
                                        strtoupper(
                                            $tournament['status']
                                        )
                                    );
                                    ?>

                                </span>

                            </td>


                            <td>

                                <a
                                    href="tournament-view.php?id=<?= (int)$tournament['id'] ?>"
                                    class="btn btn-sm btn-outline-inferno">

                                    Manage

                                </a>

                            </td>

                        </tr>

                    <?php

                        }

                    } else {

                    ?>

                        <tr>

                            <td
                                colspan="8"
                                class="text-center py-5">

                                <i
                                    class="bi bi-trophy fs-1">
                                </i>

                                <p class="mt-3">

                                    No tournaments created yet.

                                </p>

                                <a
                                    href="create-tournament.php"
                                    class="btn btn-inferno">

                                    Create Your First Tournament

                                </a>

                            </td>

                        </tr>

                    <?php

                    }

                    ?>

                    </tbody>

                </table>

            </div>

        </div>


        <!-- BACK TO ADMIN DASHBOARD -->

        <div class="text-center mt-4 pt-2">

            <a
                href="index.php"
                class="btn btn-outline-inferno">

                <i class="bi bi-arrow-left"></i>

                Back to Admin Dashboard

            </a>

        </div>


    </div>

</main>


<?php

require_once "../includes/footer.php";

?>