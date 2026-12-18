<?php
// Start the session before any HTML is sent so the shared navbar can show the correct account actions.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Shared document head and navigation for public-facing pages. */
$page_title = $page_title ?? 'INFERNO LEGEND';
$page_description = $page_description ?? 'Explore INFERNO LEGEND esports tournaments, teams, results and announcements.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($page_description, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="theme-color" content="#070d1b">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | INFERNO LEGEND</title>

    <!-- Brand typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap and icon set used by the existing project -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Shared site styling. Public-page styles are isolated in their own file. -->
    <link rel="stylesheet" href="/inferno-legend/assets/css/style.css">
    <link rel="stylesheet" href="/inferno-legend/assets/css/public-pages.css">
    <?php if ($page_title === 'Home'): ?>
        <link rel="stylesheet" href="/inferno-legend/assets/css/homepage.css">
    <?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
