<?php

require_once "config/database.php";

$page_title = "Home";

require_once "includes/header.php";



// =====================================================
// FETCH ACTIVE GAMES
// =====================================================

$sql = "SELECT id, game_name, game_code
        FROM games
        WHERE status = 'active'
        ORDER BY id ASC";

$result = $conn->query($sql);

?>

<main>


<!-- =====================================================
     CINEMATIC HOMEPAGE HERO
     ===================================================== -->

<section class="il-home-hero" aria-labelledby="il-home-title">
    <div class="il-home-backdrop" aria-hidden="true">
        <div class="il-home-horizon"></div>
        <div class="il-home-light il-home-light-one"></div>
        <div class="il-home-light il-home-light-two"></div>
        <div class="il-home-grid"></div>
        <div class="il-home-scanline"></div>
    </div>

    <div class="il-home-hero-inner container">
        <div class="il-home-copy">
            <div class="il-home-eyebrow">
                <span class="il-home-live-dot"></span>
                INDIA'S ESPORTS BATTLEFIELD
            </div>

            <p class="il-home-kicker">THE ARENA IS WAITING</p>
            <h1 id="il-home-title" class="il-home-title">
                INFERNO
                <span>LEGEND</span>
            </h1>

            <div class="il-home-title-rule"><span></span></div>
            <h2 class="il-home-slogan">WHERE LEGENDS ARE FORGED.</h2>
            <p class="il-home-description">
                Enter the arena. Prove your skill. Dominate the competition.
                Build your squad and make your name count across BGMI,
                FREE FIRE, and VALORANT.
            </p>

            <div class="il-home-actions">
                <a href="pages/tournaments.php" class="btn btn-inferno btn-lg">
                    <i class="bi bi-trophy-fill"></i> Explore Tournaments
                </a>
                <a href="pages/tournaments.php" class="il-home-secondary-action">
                    <i class="bi bi-people-fill"></i> Register Your Team
                    <i class="bi bi-arrow-up-right"></i>
                </a>
            </div>

            <div class="il-home-game-strip" aria-label="Supported games">
                <span>SUPPORTED ARENAS</span>
                <b>BGMI</b><i></i><b>FREE FIRE</b><i></i><b>VALORANT</b>
            </div>
        </div>

        <div class="il-home-art" aria-hidden="true">
            <div class="il-home-orbit il-home-orbit-a"></div>
            <div class="il-home-orbit il-home-orbit-b"></div>
            <div class="il-home-emblem">
                <img class="il-home-emblem-logo" src="/inferno-legend/assets/images/inferno-legend-emblem.png" alt="INFERNO LEGEND emblem">
                <div class="il-home-emblem-flame">✦</div>
                <div class="il-home-emblem-bottom"></div>
            </div>
            <div class="il-home-floating-tag il-home-tag-top">
                <span class="il-home-tag-mark"></span>
                <div><small>READY YOUR SQUAD</small><strong>ENTER THE BATTLE</strong></div>
            </div>
            <div class="il-home-floating-tag il-home-tag-bottom">
                <i class="bi bi-crosshair"></i>
                <div><small>YOUR SKILL. YOUR LEGACY.</small><strong>RISE THROUGH THE RANKS</strong></div>
            </div>
            <div class="il-home-art-caption">COMPETE <span>/</span> CONQUER <span>/</span> REPEAT</div>
        </div>
    </div>

    <div class="il-home-bottom-line container">
        <span><i class="bi bi-mouse"></i> SCROLL TO EXPLORE</span>
        <span>ONE ARENA. THREE BATTLEFIELDS.</span>
    </div>
</section>

<!-- First-visit cinematic intro. JavaScript hides it on later visits. -->
<div class="il-intro" id="il-intro" aria-label="INFERNO LEGEND introduction" aria-hidden="true">
    <div class="il-intro-backdrop">
        <div class="il-intro-flare il-intro-flare-one"></div>
        <div class="il-intro-flare il-intro-flare-two"></div>
        <div class="il-intro-grid"></div>
    </div>
    <div class="il-intro-content">
        <div class="il-intro-symbol">✦</div>
        <p class="il-intro-overline">THE ARENA IS CALLING</p>
        <img class="il-intro-logo" src="/inferno-legend/assets/images/inferno-legend-emblem.png" alt="INFERNO LEGEND emblem">
        <div class="il-intro-wordmark"><span>INFERNO</span><strong>LEGEND</strong></div>
        <div class="il-intro-divider"><span></span></div>
        <p class="il-intro-slogan">WHERE LEGENDS ARE FORGED.</p>
        <p class="il-intro-subline">ENTER THE ARENA. PROVE YOUR SKILL. DOMINATE.</p>
    </div>
    <button type="button" class="il-intro-skip" id="il-intro-skip">
        SKIP INTRO <i class="bi bi-arrow-right"></i>
    </button>
    <div class="il-intro-progress"><span id="il-intro-progress"></span></div>
</div>

<!-- =====================================================
     QUICK ACTIONS
     ===================================================== -->

<section class="quick-section">

    <div class="container">

        <div class="quick-grid">


            <a
                href="pages/tournaments.php"
                class="quick-card">

                <div class="quick-icon">

                    <i class="bi bi-trophy-fill"></i>

                </div>

                <div>

                    <h5>Find Tournaments</h5>

                    <p>Join your next battle</p>

                </div>

                <i class="bi bi-arrow-right quick-arrow"></i>

            </a>


            <a
                href="pages/leaderboard.php"
                class="quick-card">

                <div class="quick-icon">

                    <i class="bi bi-bar-chart-fill"></i>

                </div>

                <div>

                    <h5>Leaderboard</h5>

                    <p>See who's dominating</p>

                </div>

                <i class="bi bi-arrow-right quick-arrow"></i>

            </a>


            <a
                href="pages/schedule.php"
                class="quick-card">

                <div class="quick-icon">

                    <i class="bi bi-calendar-event-fill"></i>

                </div>

                <div>

                    <h5>Match Schedule</h5>

                    <p>Never miss a match</p>

                </div>

                <i class="bi bi-arrow-right quick-arrow"></i>

            </a>


        </div>

    </div>

</section>



<!-- =====================================================
     GAMES SECTION
     ===================================================== -->

<section class="games-section section-padding">

    <div class="container">


        <div class="section-heading">

            <div>

                <span class="section-label">
                    CHOOSE YOUR BATTLEFIELD
                </span>

                <h2>
                    Featured <span>Games</span>
                </h2>

            </div>


            <p>
                Compete across the world's most
                competitive gaming arenas.
            </p>

        </div>


        <div class="row g-4">


            <?php

            if ($result && $result->num_rows > 0) {

                while ($game = $result->fetch_assoc()) {

                    $game_name = $game['game_name'];

                    $game_code = $game['game_code'];


                    // Game-specific icon

                    if (strtoupper($game_code) === "BGMI") {

                        $game_icon = "🎯";

                    } elseif (
                        strtoupper($game_code) === "FREE_FIRE"
                    ) {

                        $game_icon = "🔥";

                    } elseif (
                        strtoupper($game_code) === "VALORANT"
                    ) {

                        $game_icon = "⚔️";

                    } else {

                        $game_icon = "🎮";

                    }

            ?>


            <div class="col-md-6 col-lg-4">

                <div class="game-card" data-game="<?php echo htmlspecialchars(strtoupper($game_code), ENT_QUOTES, 'UTF-8'); ?>">


                    <div class="game-card-glow"></div>


                    <div class="game-icon">

                        <?php echo $game_icon; ?>

                    </div>


                    <div class="game-card-content">

                        <span class="game-code">

                            <?php
                            echo htmlspecialchars($game_code);
                            ?>

                        </span>


                        <h3>

                            <?php
                            echo htmlspecialchars($game_name);
                            ?>

                        </h3>


                        <?php if (
                            strtoupper($game_code) === "BGMI"
                        ) { ?>

                            <p>
                                Full Map Battles
                                <br>
                                25 Teams • 100 Players
                            </p>

                        <?php } elseif (
                            strtoupper($game_code) === "FREE_FIRE"
                        ) { ?>

                            <p>
                                Clash Squad & Full Map
                                <br>
                                Custom Competitive Matches
                            </p>

                        <?php } elseif (
                            strtoupper($game_code) === "VALORANT"
                        ) { ?>

                            <p>
                                Competitive Tactical
                                <br>
                                5v5 Battles
                            </p>

                        <?php } else { ?>

                            <p>
                                Competitive esports
                                tournaments.
                            </p>

                        <?php } ?>


                        <a
                            href="pages/tournaments.php?game=<?php echo urlencode($game_code); ?>"
                            class="game-button">

                            View Tournaments

                            <i class="bi bi-arrow-up-right"></i>

                        </a>

                    </div>

                </div>

            </div>


            <?php

                }

            } else {

            ?>

                <div class="col-12">

                    <div class="empty-state">

                        <i class="bi bi-controller"></i>

                        <h4>
                            No games available
                        </h4>

                        <p>
                            Tournament games will appear here.
                        </p>

                    </div>

                </div>

            <?php

            }

            ?>

        </div>

    </div>

</section>



<!-- =====================================================
     TOURNAMENT SECTION
     ===================================================== -->

<section class="tournament-preview section-padding">

    <div class="container">


        <div class="section-heading">

            <div>

                <span class="section-label">
                    COMPETE NOW
                </span>

                <h2>
                    Tournament <span>Zone</span>
                </h2>

            </div>


            <a
                href="pages/tournaments.php"
                class="section-link">

                View All

                <i class="bi bi-arrow-right"></i>

            </a>

        </div>


        <div class="row g-4">


            <!-- BGMI -->

            <div class="col-lg-4">

                <div class="tournament-card tournament-card-bgmi">


                    <div class="tournament-top">

                        <span class="game-tag bgmi-tag">
                            BGMI
                        </span>

                        <span class="status-tag">
                            <span></span>
                            OPEN
                        </span>

                    </div>


                    <div class="tournament-icon">
                        🎯
                    </div>


                    <h4>
                        INFERNO BGMI
                        CHAMPIONSHIP
                    </h4>


                    <p>
                        Full Map Tournament
                    </p>


                    <div class="tournament-info">

                        <div>

                            <i class="bi bi-people"></i>

                            25 Teams

                        </div>

                        <div>

                            <i class="bi bi-controller"></i>

                            100 Players

                        </div>

                    </div>


                    <a
                        href="pages/tournaments.php"
                        class="btn btn-inferno w-100">

                        Register Now

                    </a>

                </div>

            </div>



            <!-- FREE FIRE -->
            <div class="col-lg-4">

                <div class="tournament-card tournament-card-freefire">


                    <div class="tournament-top">

                        <span class="game-tag ff-tag">
                            FREE FIRE
                        </span>

                        <span class="status-tag">
                            <span></span>
                            OPEN
                        </span>

                    </div>


                    <div class="tournament-icon">
                        🔥
                    </div>


                    <h4>
                        INFERNO
                        CLASH SQUAD
                    </h4>


                    <p>
                        Admin Custom Match
                    </p>


                    <div class="tournament-info">

                        <div>

                            <i class="bi bi-people"></i>

                            1v1 - 4v4

                        </div>

                        <div>

                            <i class="bi bi-controller"></i>

                            Max 8

                        </div>

                    </div>


                    <a
                        href="pages/tournaments.php"
                        class="btn btn-inferno w-100">

                        Register Now

                    </a>

                </div>

            </div>



            <!-- VALORANT -->

            <div class="col-lg-4">

                <div class="tournament-card tournament-card-valorant">


                    <div class="tournament-top">

                        <span class="game-tag valo-tag">
                            VALORANT
                        </span>

                        <span class="status-tag">
                            <span></span>
                            OPEN
                        </span>

                    </div>


                    <div class="tournament-icon">
                        ⚔️
                    </div>


                    <h4>
                        INFERNO VALORANT
                        SHOWDOWN
                    </h4>


                    <p>
                        Competitive 5v5
                    </p>


                    <div class="tournament-info">

                        <div>

                            <i class="bi bi-people"></i>

                            5v5

                        </div>

                        <div>

                            <i class="bi bi-controller"></i>

                            Competitive

                        </div>

                    </div>


                    <a
                        href="pages/tournaments.php"
                        class="btn btn-inferno w-100">

                        Register Now

                    </a>

                </div>

            </div>


        </div>

    </div>

</section>



<!-- =====================================================
     WHY INFERNO LEGEND
     ===================================================== -->

<section class="why-section section-padding">

    <div class="container">

        <div class="row align-items-center g-5">


            <div class="col-lg-6">

                <span class="section-label">
                    WHY INFERNO LEGEND?
                </span>


                <h2 class="why-title">

                    BUILT FOR
                    <span>COMPETITION.</span>

                </h2>


                <p class="why-description">

                    INFERNO LEGEND is designed to give
                    players and tournament administrators
                    a complete esports management
                    experience.

                </p>


                <div class="feature-list">


                    <div class="feature-item">

                        <div class="feature-icon">

                            <i class="bi bi-lightning-charge-fill"></i>

                        </div>

                        <div>

                            <h5>
                                Fast Tournament Registration
                            </h5>

                            <p>
                                Register your team and players
                                in just a few steps.
                            </p>

                        </div>

                    </div>


                    <div class="feature-item">

                        <div class="feature-icon">

                            <i class="bi bi-bar-chart-fill"></i>

                        </div>

                        <div>

                            <h5>
                                Live Leaderboards
                            </h5>

                            <p>
                                Track team rankings and
                                tournament points.
                            </p>

                        </div>

                    </div>


                    <div class="feature-item">

                        <div class="feature-icon">

                            <i class="bi bi-shield-check"></i>

                        </div>

                        <div>

                            <h5>
                                Admin Controlled Events
                            </h5>

                            <p>
                                Tournament admins control
                                formats, teams and match rules.
                            </p>

                        </div>

                    </div>


                </div>

            </div>


            <div class="col-lg-6">

                <div class="why-visual orbiting-feature-cards" aria-label="INFERNO LEGEND features: tournaments, leaderboard, and your team">

                    <div class="visual-card card-one">

                        <i class="bi bi-trophy-fill"></i>

                        <strong>
                            TOURNAMENTS
                        </strong>

                        <span>
                            Compete & Win
                        </span>

                    </div>


                    <div class="visual-card card-two">

                        <i class="bi bi-graph-up-arrow"></i>

                        <strong>
                            LEADERBOARD
                        </strong>

                        <span>
                            Climb The Ranks
                        </span>

                    </div>


                    <div class="visual-card card-three">

                        <i class="bi bi-people-fill"></i>

                        <strong>
                            YOUR TEAM
                        </strong>

                        <span>
                            Build Your Squad
                        </span>

                    </div>


                    <div class="visual-core">

                        🔥

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>



<!-- =====================================================
     CTA SECTION
     ===================================================== -->

<section class="cta-section">

    <div class="container">

        <div class="cta-box">

            <div class="cta-content">

                <span class="section-label">
                    YOUR LEGEND STARTS HERE
                </span>

                <h2>
                    READY TO
                    <span>DOMINATE?</span>
                </h2>

                <p>
                    Assemble your squad.
                    Enter the battlefield.
                    Make your mark.
                </p>


                <a
                    href="pages/tournaments.php"
                    class="btn btn-inferno btn-lg">

                    <i class="bi bi-fire"></i>

                    Register Your Team

                </a>

            </div>

        </div>

    </div>

</section>


</main>


<?php

echo '<script src="/inferno-legend/assets/js/homepage.js" defer></script>';

require_once "includes/footer.php";

?>