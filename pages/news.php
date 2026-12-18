<?php
/** Published announcements listing and individual announcement view. */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/public-functions.php';

$articleId = max(0, (int) ($_GET['id'] ?? 0));
$article = null;
if ($articleId > 0) {
    // Only published announcements that are ready to be public may be opened.
    $articleStatement = $conn->prepare("SELECT a.id, a.title, a.content, a.featured_image, a.published_at, a.created_at, u.full_name AS author
        FROM announcements a LEFT JOIN users u ON u.id = a.author_id
        WHERE a.id = ? AND a.status = 'published' AND (a.published_at IS NULL OR a.published_at <= NOW()) LIMIT 1");
    $articleStatement->bind_param('i', $articleId);
    $articleStatement->execute();
    $article = $articleStatement->get_result()->fetch_assoc();
}
$page_title = $article ? $article['title'] : 'News & Announcements';
$page_description = $article ? il_excerpt($article['content'], 155) : 'Official tournament notices, community news and announcements from INFERNO LEGEND.';

// Recent announcements are shown on the index and below an article.
$newsStatement = $conn->prepare("SELECT a.id, a.title, a.content, a.featured_image, a.published_at, a.created_at, u.full_name AS author
    FROM announcements a LEFT JOIN users u ON u.id = a.author_id
    WHERE a.status = 'published' AND (a.published_at IS NULL OR a.published_at <= NOW())
    ORDER BY COALESCE(a.published_at, a.created_at) DESC");
$newsStatement->execute();
$announcements = $newsStatement->get_result();

require_once __DIR__ . '/../includes/header.php';
?>
<main class="public-page">
    <section class="public-hero">
        <div class="container public-hero-inner">
            <span class="public-eyebrow"><i class="bi bi-megaphone-fill" aria-hidden="true"></i> DISPATCHES FROM THE ARENA</span>
            <h1>NEWS & <span>UPDATES</span></h1>
            <p>Official tournament announcements, important notices and updates from the INFERNO LEGEND community.</p>
        </div>
    </section>

    <section class="container public-content">
        <?php if ($article): ?>
            <?php $articleImage = il_public_image_url($article['featured_image']); ?>
            <article class="news-article">
                <a class="back-link" href="/inferno-legend/pages/news.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> All announcements</a>
                <?php if ($articleImage !== ''): ?><img class="news-article-image" src="<?= il_escape($articleImage) ?>" alt="" loading="lazy"><?php endif; ?>
                <div class="news-article-meta"><span class="public-game-tag">OFFICIAL ANNOUNCEMENT</span><span><?= il_escape(il_format_date($article['published_at'] ?: $article['created_at'], 'd M Y')) ?></span></div>
                <h2><?= il_escape($article['title']) ?></h2>
                <p class="news-byline"><?= $article['author'] ? 'Posted by ' . il_escape($article['author']) : 'INFERNO LEGEND team' ?></p>
                <div class="news-article-content"><?= nl2br(il_escape($article['content'])) ?></div>
            </article>
        <?php endif; ?>

        <div class="section-heading-row"><div><span class="public-section-kicker">LATEST DISPATCHES</span><h2><?= $article ? 'More announcements' : 'From the team' ?></h2></div><span class="result-count"><?= (int) $announcements->num_rows ?> update<?= $announcements->num_rows === 1 ? '' : 's' ?></span></div>
        <div class="public-card-grid news-grid">
            <?php $visibleCount = 0; while ($announcement = $announcements->fetch_assoc()): ?>
                <?php if ($article && (int) $announcement['id'] === $articleId) continue; $visibleCount++; $imageUrl = il_public_image_url($announcement['featured_image']); ?>
                <article class="public-card news-card">
                    <div class="news-card-art<?= $imageUrl === '' ? ' image-placeholder' : '' ?>">
                        <?php if ($imageUrl !== ''): ?><img src="<?= il_escape($imageUrl) ?>" alt="" loading="lazy" onerror="this.hidden=true; this.nextElementSibling.hidden=false;"><i class="bi bi-megaphone-fill" aria-hidden="true" hidden></i><?php else: ?><i class="bi bi-megaphone-fill" aria-hidden="true"></i><?php endif; ?>
                    </div>
                    <div class="public-card-body"><div class="public-card-meta"><span>OFFICIAL UPDATE</span><small><?= il_escape(il_format_date($announcement['published_at'] ?: $announcement['created_at'], 'd M Y')) ?></small></div><h3><?= il_escape($announcement['title']) ?></h3><p><?= il_escape(il_excerpt($announcement['content'], 145)) ?></p><a class="text-link" href="/inferno-legend/pages/news.php?id=<?= (int) $announcement['id'] ?>">Read announcement <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                </article>
            <?php endwhile; ?>
            <?php if ($visibleCount === 0): ?><div class="public-empty"><i class="bi bi-newspaper" aria-hidden="true"></i><h2>No announcements yet</h2><p>Published tournament news and community updates will appear here.</p></div><?php endif; ?>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
