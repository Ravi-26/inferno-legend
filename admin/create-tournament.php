<?php

date_default_timezone_set('Asia/Kolkata');

require_once "auth-check.php";
require_once "../config/database.php";

// Generate a CSRF token for tournament creation.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$page_title = "Create Tournament";

require_once "../includes/header.php";


// =====================================================
// FETCH GAMES
// =====================================================

$games = $conn->query(
    "SELECT id, game_name, game_code
     FROM games
     WHERE status = 'active'
     ORDER BY id ASC"
);

?>

<main class="admin-page">

    <div class="container py-5">

        <div class="admin-header">

            <div>

                <span class="section-label">
                    TOURNAMENT MANAGEMENT
                </span>

                <h1>
                    Create Tournament
                </h1>

                <p>
                    Configure every aspect of your tournament.
                </p>

            </div>

        </div>


        <form
            action="save-tournament.php"
            method="POST"
            enctype="multipart/form-data"
            id="tournamentForm">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION['csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >


            <!-- =================================================
                 BASIC INFORMATION
                 ================================================= -->

            <div class="admin-form-card">

                <div class="form-card-title">

                    <i class="bi bi-info-circle-fill"></i>

                    <div>

                        <h3>
                            Basic Information
                        </h3>

                        <p>
                            Enter the tournament details.
                        </p>

                    </div>

                </div>


                <div class="row g-4">


                    <!-- NAME -->

                    <div class="col-lg-8">

                        <label class="form-label">
                            Tournament Name *
                        </label>

                        <input
                            type="text"
                            name="tournament_name"
                            class="form-control inferno-input"
                            maxlength="150"
                            placeholder="Example: INFERNO LEGEND BGMI CUP #01"
                            required>

                    </div>


                    <!-- GAME -->

                    <div class="col-lg-4">

                        <label class="form-label">
                            Game *
                        </label>

                        <select
                            name="game_id"
                            id="gameSelect"
                            class="form-select inferno-input"
                            required>

                            <option value="">
                                Select Game
                            </option>

                            <?php

                            if ($games) {

                                while ($game = $games->fetch_assoc()) {

                            ?>

                                <option
                                    value="<?php echo $game['id']; ?>"
                                    data-code="<?php echo htmlspecialchars($game['game_code']); ?>">

                                    <?php
                                    echo htmlspecialchars(
                                        $game['game_name']
                                    );
                                    ?>

                                </option>

                            <?php

                                }

                            }

                            ?>

                        </select>

                    </div>


                    <!-- DESCRIPTION -->

                    <div class="col-12">

                        <label class="form-label">
                            Description
                        </label>

                        <textarea
                            name="description"
                            class="form-control inferno-input"
                            maxlength="5000"
                            rows="4"
                            placeholder="Describe your tournament..."></textarea>

                    </div>


                    <!-- RULES -->

                    <div class="col-12">

                        <label class="form-label">
                            Tournament Rules
                        </label>

                        <textarea
                            name="rules"
                            class="form-control inferno-input"
                            maxlength="10000"
                            rows="5"
                            placeholder="Enter tournament rules..."></textarea>

                    </div>


                    <!-- BANNER -->

                    <div class="col-12">

                        <label class="form-label">
                            Tournament Banner
                        </label>

                        <input
                            type="file"
                            name="banner"
                            class="form-control inferno-input"
                            accept=".jpg,.jpeg,.png,.webp" />

                    </div>

                </div>

            </div>



            <!-- =================================================
                 TOURNAMENT FORMAT
                 ================================================= -->

            <div class="admin-form-card mt-4">

                <div class="form-card-title">

                    <i class="bi bi-controller"></i>

                    <div>

                        <h3>
                            Tournament Format
                        </h3>

                        <p>
                            Select the type of competition.
                        </p>

                    </div>

                </div>


                <div class="row g-4">


                    <!-- TOURNAMENT TYPE -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Tournament Type *
                        </label>

                        <select
                            name="tournament_type"
                            id="tournamentType"
                            class="form-select inferno-input"
                            required>

                            <option value="">
                                Select Type
                            </option>

                            <option value="Full Map">
                                Full Map
                            </option>

                            <option value="Clash Squad">
                                Clash Squad
                            </option>

                            <option value="Competitive">
                                Competitive
                            </option>

                            <option value="Custom">
                                Custom
                            </option>

                        </select>

                    </div>


                    <!-- CLASH SQUAD FORMAT -->

                    <div
                        class="col-md-6"
                        id="clashFormatContainer"
                        style="display:none;">

                        <label class="form-label">

                            Clash Squad Format

                        </label>

                        <select
                            name="clash_squad_format"
                            id="clashSquadFormat"
                            class="form-select inferno-input">

                            <option value="">
                                Select Format
                            </option>

                            <option value="1v1">
                                1v1
                            </option>

                            <option value="2v2">
                                2v2
                            </option>

                            <option value="3v3">
                                3v3
                            </option>

                            <option value="4v4">
                                4v4
                            </option>

                        </select>

                    </div>

                </div>

            </div>



            <!-- =================================================
                 TEAM CAPACITY
                 ================================================= -->

            <div class="admin-form-card mt-4">

                <div class="form-card-title">

                    <i class="bi bi-people-fill"></i>

                    <div>

                        <h3>
                            Team & Player Capacity
                        </h3>

                        <p>
                            Decide how many teams and players
                            can participate.
                        </p>

                    </div>

                </div>


                <div class="row g-4">


                    <!-- MAX TEAMS -->

                    <div class="col-md-3">

                        <label class="form-label">
                            Maximum Teams *
                        </label>

                        <input
                            type="number"
                            name="max_teams"
                            id="maxTeams"
                            class="form-control inferno-input"
                            min="1"
                            value="25"
                            required>

                    </div>


                    <!-- PLAYERS PER TEAM -->

                    <div class="col-md-3">

                        <label class="form-label">
                            Players Per Team *
                        </label>

                        <input
                            type="number"
                            name="players_per_team"
                            id="playersPerTeam"
                            class="form-control inferno-input"
                            min="1"
                            value="4"
                            required>

                    </div>


                    <!-- SUBSTITUTE -->

                    <div class="col-md-3">

                        <label class="form-label">
                            Substitutes
                        </label>

                        <input
                            type="number"
                            name="substitutes_per_team"
                            id="substitutes"
                            class="form-control inferno-input"
                            min="0"
                            value="1">

                    </div>


                    <!-- MAX PLAYERS -->

                    <div class="col-md-3">

                        <label class="form-label">
                            Active Players
                        </label>

                        <input
                            type="number"
                            name="max_players"
                            id="maxPlayers"
                            class="form-control inferno-input"
                            min="1"
                            value="100"
                            readonly>

                    </div>


                </div>


                <!-- CAPACITY INFO -->

                <div
                    class="capacity-preview"
                    id="capacityPreview">

                    <i class="bi bi-calculator"></i>

                    <span>
                        25 Teams × 4 Players = 100 Active Players
                    </span>

                </div>

            </div>



            <!-- =================================================
                 PRIZE & ENTRY
                 ================================================= -->

            <div class="admin-form-card mt-4">

                <div class="form-card-title">

                    <i class="bi bi-cash-stack"></i>

                    <div>

                        <h3>
                            Entry & Prize
                        </h3>

                        <p>
                            Configure tournament financial details.
                        </p>

                    </div>

                </div>


                <div class="row g-4">


                    <div class="col-md-6">

                        <label class="form-label">
                            Entry Fee (₹)
                        </label>

                        <input
                            type="number"
                            name="entry_fee"
                            class="form-control inferno-input"
                            min="0"
                            step="0.01"
                            value="0">

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Prize Pool (₹)
                        </label>

                        <input
                            type="number"
                            name="prize_pool"
                            class="form-control inferno-input"
                            min="0"
                            step="0.01"
                            value="0">

                    </div>


                </div>

            </div>



            <!-- =================================================
                 DATES
                 ================================================= -->

            <div class="admin-form-card mt-4">

                <div class="form-card-title">

                    <i class="bi bi-calendar-event"></i>

                    <div>

                        <h3>
                            Tournament Dates
                        </h3>

                        <p>
                            Set registration and event dates.
                        </p>

                    </div>

                </div>


                <div class="row g-4">


                    <div class="col-md-6">

                        <label class="form-label">
                            Registration Start
                        </label>

                        <input
                            type="datetime-local"
                            name="registration_start"
                            class="form-control inferno-input">

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Registration End
                        </label>

                        <input
                            type="datetime-local"
                            name="registration_end"
                            class="form-control inferno-input">

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Tournament Start
                        </label>

                        <input
                            type="datetime-local"
                            name="tournament_start"
                            class="form-control inferno-input">

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Tournament End
                        </label>

                        <input
                            type="datetime-local"
                            name="tournament_end"
                            class="form-control inferno-input">

                    </div>


                </div>

            </div>



            <!-- =================================================
                 STATUS
                 ================================================= -->

            <div class="admin-form-card mt-4">

                <div class="form-card-title">

                    <i class="bi bi-toggle-on"></i>

                    <div>

                        <h3>
                            Tournament Status
                        </h3>

                        <p>
                            Decide whether players can register.
                        </p>

                    </div>

                </div>


                <select
                    name="status"
                    class="form-select inferno-input">

                    <option value="draft">
                        Draft
                    </option>

                    <option value="registration_open">
                        Registration Open
                    </option>

                    <option value="registration_closed">
                        Registration Closed
                    </option>

                </select>

            </div>



            <!-- =================================================
                 ROADMAP
                 ================================================= -->

            <div class="admin-form-card mt-4">

                <div class="form-card-title">

                    <i class="bi bi-signpost-split-fill"></i>

                    <div>

                        <h3>
                            Tournament Roadmap
                        </h3>

                        <p>
                            The admin decides how the tournament
                            progresses.
                        </p>

                    </div>

                </div>


                <div id="roadmapContainer">


                    <div class="roadmap-row">

                        <div class="roadmap-number">
                            1
                        </div>


                        <input
                            type="text"
                            name="round_name[]"
                            class="form-control inferno-input"
                            placeholder="Example: Registration"
                            required>


                        <select
                            name="round_type[]"
                            class="form-select inferno-input">

                            <option value="registration">
                                Registration
                            </option>

                            <option value="qualification">
                                Qualification
                            </option>

                            <option value="round">
                                Round
                            </option>

                            <option value="quarter_final">
                                Quarter Final
                            </option>

                            <option value="semi_final">
                                Semi Final
                            </option>

                            <option value="grand_final">
                                Grand Final
                            </option>

                            <option value="custom">
                                Custom
                            </option>

                        </select>


                        <button
                            type="button"
                            class="btn btn-outline-danger remove-round"
                            style="display:none;">

                            <i class="bi bi-trash"></i>

                        </button>

                    </div>


                </div>


                <button
                    type="button"
                    id="addRound"
                    class="btn btn-outline-inferno mt-3">

                    <i class="bi bi-plus"></i>

                    Add Roadmap Stage

                </button>

            </div>



            <!-- =================================================
                 SUBMIT
                 ================================================= -->

            <div class="admin-submit-area">

                <a
                    href="tournaments.php"
                    class="btn btn-secondary">

                    Cancel

                </a>


                <button
                    type="submit"
                    class="btn btn-inferno btn-lg">

                    <i class="bi bi-check-circle"></i>

                    Create Tournament

                </button>

            </div>


        </form>

    </div>

</main>


<script>

/*
=========================================================
TOURNAMENT DYNAMIC FORM
=========================================================
*/

const gameSelect =
    document.getElementById("gameSelect");

const tournamentType =
    document.getElementById("tournamentType");

const clashContainer =
    document.getElementById("clashFormatContainer");

const clashFormat =
    document.getElementById("clashSquadFormat");

const maxTeams =
    document.getElementById("maxTeams");

const playersPerTeam =
    document.getElementById("playersPerTeam");

const substitutes =
    document.getElementById("substitutes");

const maxPlayers =
    document.getElementById("maxPlayers");

const capacityPreview =
    document.getElementById("capacityPreview");

const tournamentForm =
    document.getElementById("tournamentForm");

const registrationStart =
    document.querySelector('[name="registration_start"]');

const registrationEnd =
    document.querySelector('[name="registration_end"]');

const tournamentStart =
    document.querySelector('[name="tournament_start"]');

const tournamentEnd =
    document.querySelector('[name="tournament_end"]');


/*
=========================================================
GAME / FORMAT DEFAULTS
=========================================================
*/

function applyGameDefaults() {

    const selectedGame =
        gameSelect.options[
            gameSelect.selectedIndex
        ];

    const gameCode =
        selectedGame
            ? selectedGame.dataset.code
            : "";

    const type =
        tournamentType.value;

    /*
    BGMI Full Map
    25 teams × 4 active players = 100
    */

    if (
        gameCode === "BGMI" &&
        type === "Full Map"
    ) {

        maxTeams.value = 25;
        playersPerTeam.value = 4;
        substitutes.value = 1;

    }

    /*
    Free Fire Full Map
    12 teams × 4 active players = 48
    */

    else if (
        gameCode === "FREE_FIRE" &&
        type === "Full Map"
    ) {

        maxTeams.value = 12;
        playersPerTeam.value = 4;
        substitutes.value = 1;

    }

    /*
    Free Fire Clash Squad
    Tournament capacity is kept at 8 teams.
    The match-side active player count is derived
    from the selected 1v1 / 2v2 / 3v3 / 4v4 format.
    */

    else if (
        gameCode === "FREE_FIRE" &&
        type === "Clash Squad"
    ) {

        maxTeams.value = 8;
        substitutes.value = 1;

        updateClashPlayerCount();

    }

    /*
    Valorant Competitive
    Keep a practical default of 5 active players/team.
    Admin can still change it.
    */

    else if (
        gameCode === "VALORANT" &&
        type === "Competitive"
    ) {

        maxTeams.value = 8;
        playersPerTeam.value = 5;
        substitutes.value = 1;

    }

    updateCapacity();

}


/*
=========================================================
SHOW / HIDE CLASH SQUAD
=========================================================
*/

function updateTournamentType() {

    const selectedGame =
        gameSelect.options[
            gameSelect.selectedIndex
        ];

    const gameCode =
        selectedGame
            ? selectedGame.dataset.code
            : "";

    if (
        gameCode === "FREE_FIRE" &&
        tournamentType.value === "Clash Squad"
    ) {

        clashContainer.style.display = "block";

        if (!["1v1", "2v2", "3v3", "4v4"].includes(clashFormat.value)) {
            clashFormat.value = "4v4";
        }

    } else {

        clashContainer.style.display = "none";
        clashFormat.value = "";

    }

    applyGameDefaults();

}


/*
=========================================================
CLASH SQUAD PLAYER COUNT
=========================================================
*/

function updateClashPlayerCount() {

    if (
        tournamentType.value !== "Clash Squad"
    ) {
        return;
    }

    const format =
        clashFormat.value || "4v4";

    const matchPlayers =
        parseInt(
            format.split("v")[0],
            10
        ) || 4;

    // Clash Squad is played by two opposing sides.
    maxPlayers.value =
        matchPlayers * 2;

    capacityPreview.innerHTML = `
        <i class="bi bi-calculator"></i>
        <span>
            ${format} Clash Squad =
            ${matchPlayers * 2} Active Players Per Match
        </span>
    `;

}


/*
=========================================================
UPDATE ACTIVE PLAYER COUNT
=========================================================
*/

function updateCapacity() {

    if (
        tournamentType.value === "Clash Squad"
    ) {
        updateClashPlayerCount();
        return;
    }

    const teams =
        Math.max(
            parseInt(maxTeams.value, 10) || 0,
            0
        );

    const players =
        Math.max(
            parseInt(playersPerTeam.value, 10) || 0,
            0
        );

    const total =
        teams * players;

    maxPlayers.value = total;

    capacityPreview.innerHTML = `
        <i class="bi bi-calculator"></i>
        <span>
            ${teams} Teams ×
            ${players} Players =
            ${total} Active Players
        </span>
    `;

}


/*
=========================================================
EVENTS
=========================================================
*/

gameSelect.addEventListener(
    "change",
    updateTournamentType
);

tournamentType.addEventListener(
    "change",
    updateTournamentType
);

clashFormat.addEventListener(
    "change",
    updateClashPlayerCount
);

maxTeams.addEventListener(
    "input",
    updateCapacity
);

playersPerTeam.addEventListener(
    "input",
    updateCapacity
);


/*
=========================================================
ROADMAP
=========================================================
*/

const roadmapContainer =
    document.getElementById(
        "roadmapContainer"
    );

const addRoundButton =
    document.getElementById(
        "addRound"
    );

let roundNumber =
    roadmapContainer.querySelectorAll(
        ".roadmap-row"
    ).length || 1;


function updateRemoveButtons() {

    const rows =
        roadmapContainer.querySelectorAll(
            ".roadmap-row"
        );

    rows.forEach(
        function(row) {

            const button =
                row.querySelector(
                    ".remove-round"
                );

            if (!button) {
                return;
            }

            button.style.display =
                rows.length === 1
                    ? "none"
                    : "block";

            button.onclick =
                function() {

                    row.remove();
                    renumberRoadmap();

                };

        }
    );

}


function renumberRoadmap() {

    const rows =
        roadmapContainer.querySelectorAll(
            ".roadmap-row"
        );

    rows.forEach(
        function(row, index) {

            const number =
                row.querySelector(
                    ".roadmap-number"
                );

            if (number) {
                number.textContent =
                    index + 1;
            }

        }
    );

    roundNumber =
        rows.length;

    updateRemoveButtons();

}


addRoundButton.addEventListener(
    "click",
    function() {

        roundNumber++;

        const row =
            document.createElement("div");

        row.className =
            "roadmap-row";

        row.innerHTML = `
            <div class="roadmap-number">
                ${roundNumber}
            </div>

            <input
                type="text"
                name="round_name[]"
                class="form-control inferno-input"
                placeholder="Roadmap Stage"
                maxlength="150"
                required
            >

            <select
                name="round_type[]"
                class="form-select inferno-input"
            >
                <option value="registration">
                    Registration
                </option>

                <option value="qualification">
                    Qualification
                </option>

                <option value="round">
                    Round
                </option>

                <option value="quarter_final">
                    Quarter Final
                </option>

                <option value="semi_final">
                    Semi Final
                </option>

                <option value="grand_final">
                    Grand Final
                </option>

                <option value="custom">
                    Custom
                </option>
            </select>

            <button
                type="button"
                class="btn btn-outline-danger remove-round"
            >
                <i class="bi bi-trash"></i>
            </button>
        `;

        roadmapContainer.appendChild(row);

        updateRemoveButtons();

    }
);


/*
=========================================================
CLIENT-SIDE DATE CHECK
=========================================================
*/

function parseLocalDate(value) {

    if (!value) {
        return null;
    }

    const date =
        new Date(value);

    return Number.isNaN(
        date.getTime()
    )
        ? null
        : date;

}


function validateDateOrder() {

    const regStart =
        parseLocalDate(
            registrationStart.value
        );

    const regEnd =
        parseLocalDate(
            registrationEnd.value
        );

    const eventStart =
        parseLocalDate(
            tournamentStart.value
        );

    const eventEnd =
        parseLocalDate(
            tournamentEnd.value
        );

    registrationEnd.setCustomValidity("");
    tournamentStart.setCustomValidity("");
    tournamentEnd.setCustomValidity("");

    if (regStart && regEnd && regEnd < regStart) {
        registrationEnd.setCustomValidity(
            "Registration End must be after Registration Start."
        );

        return false;
    }

    if (regEnd && eventStart && eventStart < regEnd) {
        tournamentStart.setCustomValidity(
            "Tournament Start must be after Registration End."
        );

        return false;
    }

    if (eventStart && eventEnd && eventEnd < eventStart) {
        tournamentEnd.setCustomValidity(
            "Tournament End must be after Tournament Start."
        );

        return false;
    }

    return true;

}


[
    registrationStart,
    registrationEnd,
    tournamentStart,
    tournamentEnd
].forEach(
    function(field) {

        field.addEventListener(
            "change",
            validateDateOrder
        );

    }
);


/*
=========================================================
FORM SUBMIT
=========================================================
*/

tournamentForm.addEventListener(
    "submit",
    function(event) {

        if (!validateDateOrder()) {
            event.preventDefault();
        }

        // Keep max_players consistent with the selected format.
        updateCapacity();

    }
);


/*
=========================================================
INITIALIZE
=========================================================
*/

updateRemoveButtons();
updateTournamentType();
updateCapacity();

</script>


<?php

require_once "../includes/footer.php";

?>