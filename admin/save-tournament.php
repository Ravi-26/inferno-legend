<?php

date_default_timezone_set('Asia/Kolkata');

require_once "auth-check.php";
require_once "../config/database.php";

// auth-check.php should establish the authenticated session.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================================
// ONLY ACCEPT POST REQUEST
// =====================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: tournaments.php");
    exit;
}

// =====================================================
// CSRF VALIDATION
// =====================================================

$session_token = $_SESSION['csrf_token'] ?? '';
$posted_token = $_POST['csrf_token'] ?? '';

if (
    empty($session_token) ||
    empty($posted_token) ||
    !hash_equals($session_token, $posted_token)
) {
    http_response_code(403);
    die("Invalid security token. Please go back and try again.");
}

// =====================================================
// HELPER
// =====================================================

function clean_string($value, int $max_length = 0): string
{
    $value = trim((string) ($value ?? ''));

    if ($max_length > 0) {
        $value = mb_substr($value, 0, $max_length);
    }

    return $value;
}

function nullable_datetime($value): ?string
{
    $value = trim((string) ($value ?? ''));

    if ($value === '') {
        return null;
    }

    $date = DateTime::createFromFormat(
        'Y-m-d\TH:i',
        $value
    );

    $errors = DateTime::getLastErrors();

    if (
        $date === false ||
        (
            is_array($errors) &&
            (
                $errors['warning_count'] > 0 ||
                $errors['error_count'] > 0
            )
        )
    ) {
        return null;
    }

    return $date->format('Y-m-d H:i:s');
}

function delete_uploaded_file(?string $relative_path): void
{
    if (empty($relative_path)) {
        return;
    }

    $full_path =
        dirname(__DIR__) .
        DIRECTORY_SEPARATOR .
        str_replace(
            ['/', '\\'],
            DIRECTORY_SEPARATOR,
            $relative_path
        );

    if (is_file($full_path)) {
        @unlink($full_path);
    }
}

// =====================================================
// GET FORM DATA
// =====================================================

$tournament_name =
    clean_string(
        $_POST['tournament_name'] ?? '',
        150
    );

$game_id =
    filter_var(
        $_POST['game_id'] ?? 0,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1
            ]
        ]
    );

$tournament_type =
    clean_string(
        $_POST['tournament_type'] ?? '',
        50
    );

$description =
    clean_string(
        $_POST['description'] ?? '',
        5000
    );

$rules =
    clean_string(
        $_POST['rules'] ?? '',
        10000
    );

$entry_fee =
    is_numeric($_POST['entry_fee'] ?? null)
        ? (float) $_POST['entry_fee']
        : -1;

$prize_pool =
    is_numeric($_POST['prize_pool'] ?? null)
        ? (float) $_POST['prize_pool']
        : -1;

$max_teams =
    filter_var(
        $_POST['max_teams'] ?? 0,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1
            ]
        ]
    );

$players_per_team =
    filter_var(
        $_POST['players_per_team'] ?? 0,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1
            ]
        ]
    );

$substitutes_per_team =
    filter_var(
        $_POST['substitutes_per_team'] ?? 0,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 0
            ]
        ]
    );

$submitted_max_players =
    filter_var(
        $_POST['max_players'] ?? 0,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1
            ]
        ]
    );

$status =
    strtolower(
        clean_string(
            $_POST['status'] ?? 'draft',
            30
        )
    );

$clash_squad_format =
    clean_string(
        $_POST['clash_squad_format'] ?? '',
        10
    );

$registration_start =
    nullable_datetime(
        $_POST['registration_start'] ?? ''
    );

$registration_end =
    nullable_datetime(
        $_POST['registration_end'] ?? ''
    );

$tournament_start =
    nullable_datetime(
        $_POST['tournament_start'] ?? ''
    );

$tournament_end =
    nullable_datetime(
        $_POST['tournament_end'] ?? ''
    );

// =====================================================
// BASIC VALIDATION
// =====================================================

$allowed_tournament_types = [
    'Full Map',
    'Clash Squad',
    'Competitive',
    'Custom'
];

$allowed_statuses = [
    'draft',
    'registration_open',
    'registration_closed'
];

$allowed_round_types = [
    'registration',
    'qualification',
    'round',
    'quarter_final',
    'semi_final',
    'grand_final',
    'custom'
];

$errors = [];

if ($tournament_name === '') {
    $errors[] = "Tournament name is required.";
}

if ($game_id === false || $game_id === null) {
    $errors[] = "Please select a valid game.";
}

if (
    !in_array(
        $tournament_type,
        $allowed_tournament_types,
        true
    )
) {
    $errors[] = "Invalid tournament type.";
}

if ($max_teams === false || $max_teams === null) {
    $errors[] = "Maximum teams must be greater than 0.";
}

if (
    $players_per_team === false ||
    $players_per_team === null
) {
    $errors[] = "Players per team must be greater than 0.";
}

if (
    $substitutes_per_team === false ||
    $substitutes_per_team === null
) {
    $errors[] = "Invalid substitute count.";
}

if ($entry_fee < 0) {
    $errors[] = "Entry fee cannot be negative.";
}

if ($prize_pool < 0) {
    $errors[] = "Prize pool cannot be negative.";
}

if (
    !in_array(
        $status,
        $allowed_statuses,
        true
    )
) {
    $errors[] = "Invalid tournament status.";
}

// Date values are optional, but invalid input must not be silently converted to null.
$date_fields = [
    'registration_start' => $_POST['registration_start'] ?? '',
    'registration_end' => $_POST['registration_end'] ?? '',
    'tournament_start' => $_POST['tournament_start'] ?? '',
    'tournament_end' => $_POST['tournament_end'] ?? ''
];

foreach ($date_fields as $label => $raw_value) {

    if (trim((string) $raw_value) === '') {
        continue;
    }

    if (nullable_datetime($raw_value) === null) {

        $errors[] =
            ucwords(
                str_replace('_', ' ', $label)
            ) .
            " is invalid.";

    }

}

if (
    $registration_start !== null &&
    $registration_end !== null &&
    $registration_end < $registration_start
) {
    $errors[] =
        "Registration End must be after Registration Start.";
}

if (
    $registration_end !== null &&
    $tournament_start !== null &&
    $tournament_start < $registration_end
) {
    $errors[] =
        "Tournament Start must be after Registration End.";
}

if (
    $tournament_start !== null &&
    $tournament_end !== null &&
    $tournament_end < $tournament_start
) {
    $errors[] =
        "Tournament End must be after Tournament Start.";
}

// =====================================================
// ROADMAP INPUT
// =====================================================

$round_names =
    is_array($_POST['round_name'] ?? null)
        ? $_POST['round_name']
        : [];

$round_types =
    is_array($_POST['round_type'] ?? null)
        ? $_POST['round_type']
        : [];

$roadmap_rows = [];

foreach ($round_names as $index => $raw_name) {

    $round_name =
        clean_string(
            $raw_name,
            150
        );

    if ($round_name === '') {
        $errors[] =
            "Roadmap stage " .
            ((int) $index + 1) .
            " cannot be empty.";

        continue;
    }

    $round_type =
        clean_string(
            $round_types[$index] ?? 'custom',
            30
        );

    if (
        !in_array(
            $round_type,
            $allowed_round_types,
            true
        )
    ) {
        $errors[] =
            "Invalid roadmap type for stage " .
            ((int) $index + 1) .
            ".";
        continue;
    }

    $roadmap_rows[] = [
        'round_name' => $round_name,
        'round_type' => $round_type
    ];
}

if (empty($roadmap_rows)) {
    $errors[] = "At least one roadmap stage is required.";
}

// =====================================================
// VALIDATE GAME
// =====================================================

$game = null;

if (empty($errors)) {

    $game_stmt = $conn->prepare("
        SELECT id, game_code
        FROM games
        WHERE id = ?
          AND status = 'active'
        LIMIT 1
    ");

    if (!$game_stmt) {
        $errors[] =
            "Unable to validate the selected game.";
    } else {

        $game_stmt->bind_param(
            "i",
            $game_id
        );

        if (!$game_stmt->execute()) {

            $errors[] =
                "Unable to validate the selected game.";

        } else {

            $game_result =
                $game_stmt->get_result();

            $game =
                $game_result->fetch_assoc();

            if (!$game) {
                $errors[] =
                    "Invalid game selected.";
            }

        }

        $game_stmt->close();
    }
}

// =====================================================
// GAME-SPECIFIC VALIDATION
// =====================================================

if (
    empty($errors) &&
    $game
) {

    $game_code =
        $game['game_code'];

    if (
        $game_code === 'FREE_FIRE' &&
        $tournament_type === 'Clash Squad'
    ) {

        $allowed_formats = [
            '1v1',
            '2v2',
            '3v3',
            '4v4'
        ];

        if (
            !in_array(
                $clash_squad_format,
                $allowed_formats,
                true
            )
        ) {

            $errors[] =
                "Invalid Clash Squad format.";

        } else {

            $players_per_team =
                (int) explode(
                    'v',
                    $clash_squad_format
                )[0];

            $submitted_max_players =
                $players_per_team * 2;

        }

    } else {

        // Ignore a client-modified readonly value.
        $submitted_max_players =
            $max_teams *
            $players_per_team;

    }
}

// =====================================================
// BANNER UPLOAD
// =====================================================

$banner_path = null;
$uploaded_full_path = null;

if (
    empty($errors) &&
    isset($_FILES['banner']) &&
    $_FILES['banner']['error'] !== UPLOAD_ERR_NO_FILE
) {

    if (
        $_FILES['banner']['error'] !== UPLOAD_ERR_OK
    ) {

        $errors[] =
            "Banner upload failed.";

    } else {

        $max_banner_size =
            5 * 1024 * 1024;

        if (
            (int) $_FILES['banner']['size'] >
            $max_banner_size
        ) {

            $errors[] =
                "Banner image must be 5 MB or smaller.";

        } else {

            $tmp_name =
                $_FILES['banner']['tmp_name'];

            $finfo =
                new finfo(FILEINFO_MIME_TYPE);

            $mime =
                $finfo->file($tmp_name);

            $allowed_mimes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            if (
                !isset(
                    $allowed_mimes[$mime]
                )
            ) {

                $errors[] =
                    "Invalid banner image format.";

            } else {

                $extension =
                    $allowed_mimes[$mime];

                $upload_directory =
                    dirname(__DIR__) .
                    DIRECTORY_SEPARATOR .
                    'assets' .
                    DIRECTORY_SEPARATOR .
                    'uploads' .
                    DIRECTORY_SEPARATOR .
                    'tournaments' .
                    DIRECTORY_SEPARATOR;

                if (
                    !is_dir(
                        $upload_directory
                    ) &&
                    !mkdir(
                        $upload_directory,
                        0755,
                        true
                    ) &&
                    !is_dir(
                        $upload_directory
                    )
                ) {

                    $errors[] =
                        "Unable to create tournament upload directory.";

                } else {

                    $new_name =
                        'tournament_' .
                        date('Ymd_His') .
                        '_' .
                        bin2hex(
                            random_bytes(8)
                        ) .
                        '.' .
                        $extension;

                    $uploaded_full_path =
                        $upload_directory .
                        $new_name;

                    if (
                        !move_uploaded_file(
                            $tmp_name,
                            $uploaded_full_path
                        )
                    ) {

                        $errors[] =
                            "Unable to save the tournament banner.";

                    } else {

                        $banner_path =
                            'assets/uploads/tournaments/' .
                            $new_name;

                    }

                }

            }

        }

    }

}

// =====================================================
// INSERT ALL TOURNAMENT DATA AS ONE TRANSACTION
// =====================================================

if (empty($errors)) {

    try {

        $conn->begin_transaction();

        $created_by =
            isset($_SESSION['user_id'])
                ? (int) $_SESSION['user_id']
                : null;

        $sql = "
            INSERT INTO tournaments
            (
                game_id,
                tournament_name,
                tournament_type,
                description,
                rules,
                banner,
                entry_fee,
                prize_pool,
                max_teams,
                players_per_team,
                substitutes_per_team,
                max_players,
                match_format,
                registration_start,
                registration_end,
                tournament_start,
                tournament_end,
                status,
                created_by
            )
            VALUES
            (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $stmt =
            $conn->prepare($sql);

        if (!$stmt) {
            throw new Exception(
                "Unable to prepare tournament creation query."
            );
        }

        $match_format =
            (
                $game['game_code'] === 'FREE_FIRE' &&
                $tournament_type === 'Clash Squad'
            )
                ? $clash_squad_format
                : '';

        $stmt->bind_param(
            "isssssddiiiissssssi",
            $game_id,
            $tournament_name,
            $tournament_type,
            $description,
            $rules,
            $banner_path,
            $entry_fee,
            $prize_pool,
            $max_teams,
            $players_per_team,
            $substitutes_per_team,
            $submitted_max_players,
            $match_format,
            $registration_start,
            $registration_end,
            $tournament_start,
            $tournament_end,
            $status,
            $created_by
        );

        if (!$stmt->execute()) {
            $stmt->close();

            throw new Exception(
                "Tournament creation failed."
            );
        }

        $tournament_id =
            (int) $conn->insert_id;

        $stmt->close();

        // ---------------------------------------------
        // SETTINGS
        // ---------------------------------------------

        $settings_stmt =
            $conn->prepare("
                INSERT INTO tournament_settings
                (
                    tournament_id,
                    clash_squad_format
                )
                VALUES (?, ?)
            ");

        if (!$settings_stmt) {
            throw new Exception(
                "Unable to prepare tournament settings."
            );
        }

        $settings_stmt->bind_param(
            "is",
            $tournament_id,
            $clash_squad_format
        );

        if (!$settings_stmt->execute()) {
            $settings_stmt->close();

            throw new Exception(
                "Unable to save tournament settings."
            );
        }

        $settings_stmt->close();

        // ---------------------------------------------
        // ROADMAP
        // ---------------------------------------------

        $round_stmt =
            $conn->prepare("
                INSERT INTO tournament_rounds
                (
                    tournament_id,
                    round_name,
                    round_number,
                    round_type
                )
                VALUES (?, ?, ?, ?)
            ");

        if (!$round_stmt) {
            throw new Exception(
                "Unable to prepare tournament roadmap."
            );
        }

        foreach (
            $roadmap_rows as $index => $row
        ) {

            $round_number =
                $index + 1;

            $round_name =
                $row['round_name'];

            $round_type =
                $row['round_type'];

            $round_stmt->bind_param(
                "isis",
                $tournament_id,
                $round_name,
                $round_number,
                $round_type
            );

            if (!$round_stmt->execute()) {
                $round_stmt->close();

                throw new Exception(
                    "Unable to save tournament roadmap."
                );
            }

        }

        $round_stmt->close();

        // ---------------------------------------------
        // COMMIT
        // ---------------------------------------------

        $conn->commit();

        header(
            "Location: tournaments.php?created=1"
        );

        exit;

    } catch (Throwable $e) {

        try {
            $conn->rollback();
        } catch (Throwable $rollback_error) {
            // Ignore rollback errors.
        }

        delete_uploaded_file(
            $banner_path
        );

        error_log(
            "Tournament creation error: " .
            $e->getMessage()
        );

        http_response_code(500);

        die(
            htmlspecialchars(
                $e->getMessage(),
                ENT_QUOTES,
                'UTF-8'
            )
        );
    }

}

// =====================================================
// CLEAN UP BANNER WHEN VALIDATION FAILS
// =====================================================

delete_uploaded_file(
    $banner_path
);

if (!empty($errors)) {

    http_response_code(422);

    echo "<h2>Tournament creation could not be completed.</h2>";
    echo "<ul>";

    foreach ($errors as $error) {

        echo "<li>" .
            htmlspecialchars(
                $error,
                ENT_QUOTES,
                'UTF-8'
            ) .
            "</li>";

    }

    echo "</ul>";
    echo '<p><a href="create-tournament.php">Go back</a></p>';
    exit;

}

?>
