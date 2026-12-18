<?php

date_default_timezone_set('Asia/Kolkata');

require_once 'auth-check.php';
require_once '../config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_token'];
$message = '';
$error = '';
$edit = null;

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function make_slug($title) {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'announcement';
}

function unique_slug($conn, $slug, $exclude_id = 0) {
    $base = $slug;
    $number = 2;

    while (true) {
        if ($exclude_id > 0) {
            $stmt = $conn->prepare(
                'SELECT id FROM announcements WHERE slug = ? AND id <> ? LIMIT 1'
            );
            $stmt->bind_param('si', $slug, $exclude_id);
        } else {
            $stmt = $conn->prepare(
                'SELECT id FROM announcements WHERE slug = ? LIMIT 1'
            );
            $stmt->bind_param('s', $slug);
        }

        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();

        if (!$exists) {
            return $slug;
        }

        $slug = $base . '-' . $number;
        $number++;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($csrf, $token)) {
        $error = 'Invalid security token. Refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);

        try {
            if ($action === 'save') {
                $title = trim((string)($_POST['title'] ?? ''));
                $content = trim((string)($_POST['content'] ?? ''));
                $image = trim((string)($_POST['featured_image'] ?? ''));
                $status = strtolower(trim((string)($_POST['status'] ?? 'draft')));

                if ($title === '') {
                    throw new Exception('Enter an announcement title.');
                }

                if ($content === '') {
                    throw new Exception('Enter announcement content.');
                }

                if (!in_array($status, ['draft', 'published', 'archived'], true)) {
                    throw new Exception('Invalid announcement status.');
                }

                $slug = unique_slug($conn, make_slug($title), $id);
                $published_at = $status === 'published' ? date('Y-m-d H:i:s') : null;

                if ($id > 0) {
                    $stmt = $conn->prepare(
                        'UPDATE announcements
                         SET title = ?, slug = ?, content = ?, featured_image = ?,
                             status = ?, published_at = ?
                         WHERE id = ?
                         LIMIT 1'
                    );
                    $stmt->bind_param(
                        'ssssssi',
                        $title,
                        $slug,
                        $content,
                        $image,
                        $status,
                        $published_at,
                        $id
                    );
                    $stmt->execute();
                    $stmt->close();
                    $message = 'Announcement updated successfully.';
                } else {
                    $author_id = (int)$_SESSION['user_id'];

                    $stmt = $conn->prepare(
                        'INSERT INTO announcements
                         (title, slug, content, featured_image, author_id, status, published_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->bind_param(
                        'ssssiss',
                        $title,
                        $slug,
                        $content,
                        $image,
                        $author_id,
                        $status,
                        $published_at
                    );
                    $stmt->execute();
                    $stmt->close();
                    $message = 'Announcement created successfully.';
                }
            } elseif ($action === 'status') {
                $status = strtolower(trim((string)($_POST['status'] ?? '')));

                if ($id <= 0 || !in_array($status, ['draft', 'published', 'archived'], true)) {
                    throw new Exception('Invalid announcement request.');
                }

                $published_at = $status === 'published' ? date('Y-m-d H:i:s') : null;

                $stmt = $conn->prepare(
                    'UPDATE announcements
                     SET status = ?, published_at = ?
                     WHERE id = ?
                     LIMIT 1'
                );
                $stmt->bind_param('ssi', $status, $published_at, $id);
                $stmt->execute();
                $stmt->close();

                $message = 'Announcement status updated successfully.';
            } elseif ($action === 'delete') {
                if ($id <= 0) {
                    throw new Exception('Invalid announcement ID.');
                }

                $stmt = $conn->prepare(
                    'DELETE FROM announcements WHERE id = ? LIMIT 1'
                );
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->close();

                $message = 'Announcement deleted successfully.';
            }
        } catch (Throwable $e) {
            error_log('Announcement error: ' . $e->getMessage());
            $error = $e->getMessage();
        }
    }
}

if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];

    if ($edit_id > 0) {
        $stmt = $conn->prepare(
            'SELECT id, title, content, featured_image, status
             FROM announcements
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->bind_param('i', $edit_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $edit = $result->fetch_assoc();
        $stmt->close();
    }
}

$announcements = [];

$list = $conn->query(
    'SELECT a.id, a.title, a.content, a.status, a.published_at, a.created_at,
            u.full_name AS author_name
     FROM announcements a
     LEFT JOIN users u ON u.id = a.author_id
     ORDER BY a.id DESC'
);

if (!$list) {
    exit('Unable to load announcements.');
}

while ($row = $list->fetch_assoc()) {
    $announcements[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements | INFERNO LEGEND</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            margin: 0;
            background: #020617;
            color: #fff;
            font-family: Arial, sans-serif;
        }

        .page {
            padding: 40px 20px 70px;
        }

        .title {
            font-size: 38px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #8fa9c7;
            margin-bottom: 30px;
        }

        .card-dark {
            background: #071426;
            border: 1px solid #1c3d66;
            border-radius: 14px;
        }

        .form-label {
            color: #9bc5ef;
            font-weight: 700;
        }

        .form-control,
        .form-select {
            background: #0b1f3a;
            color: #fff;
            border: 1px solid #1c3d66;
        }

        .form-control:focus,
        .form-select:focus {
            background: #0b1f3a;
            color: #fff;
            border-color: #1677ff;
            box-shadow: 0 0 0 .2rem rgba(22,119,255,.15);
        }

        .form-select option {
            background: #0b1f3a;
            color: #fff;
        }

        textarea.form-control {
            min-height: 180px;
            resize: vertical;
        }

        .btn-main,
        .btn-back {
            background: #1677ff;
            color: #fff;
            border: 1px solid #1677ff;
            border-radius: 9px;
            font-weight: 700;
            text-decoration: none;
        }

        .btn-main:hover,
        .btn-back:hover {
            background: #0d63d8;
            color: #fff;
            border-color: #0d63d8;
        }

        .btn-main { padding: 9px 16px; }
        .btn-back { display: inline-flex; align-items: center; gap: 7px; padding: 11px 18px; margin-top: 25px; }

        .table-box {
            overflow-x: auto;
        }

        .table {
            min-width: 1000px;
            margin: 0;
        }

        .table th {
            background: #102746;
            color: #7db9ff;
            border-color: #1c3d66;
            font-size: 12px;
            padding: 14px;
            white-space: nowrap;
        }

        .table td {
            background: #071426;
            color: #fff;
            border-color: #1c3d66;
            padding: 14px;
            vertical-align: middle;
        }

        .table tbody tr:hover td {
            background: #0b1f3a;
        }

        .preview {
            max-width: 300px;
            color: #8fa9c7;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .badge-custom {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .draft { background: #3a2d08; color: #ffc107; }
        .published { background: #073b25; color: #20e090; }
        .archived { background: #301020; color: #ff9ac7; }

        .btn-small {
            border-radius: 7px;
            padding: 6px 9px;
            font-size: 12px;
            font-weight: 700;
        }

        .edit-btn { background: #102746; color: #9ac8ff; border: 1px solid #315980; }
        .publish-btn { background: #073b25; color: #7df0ba; border: 1px solid #146c45; }
        .archive-btn { background: #301020; color: #ff9ac7; border: 1px solid #6d284b; }
        .delete-btn { background: #3a1010; color: #ff9a9a; border: 1px solid #7f2f2f; }

        .edit-btn:hover,
        .publish-btn:hover,
        .archive-btn:hover,
        .delete-btn:hover {
            filter: brightness(1.2);
            color: #fff;
        }
    </style>
</head>
<body>

<div class="page">
    <div class="container-fluid">

        <h1 class="title">Announcement Management</h1>
        <p class="subtitle">Create and manage INFERNO LEGEND announcements.</p>

        <?php if ($message !== ''): ?>
            <div class="alert alert-success">
                <?= e($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <div class="card-dark p-4 mb-4">
            <h2 class="h4 fw-bold mb-3">
                <?= $edit ? 'Edit Announcement' : 'Create Announcement' ?>
            </h2>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="save">

                <?php if ($edit): ?>
                    <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-lg-8">
                        <label class="form-label">Title</label>
                        <input
                            type="text"
                            name="title"
                            class="form-control"
                            maxlength="200"
                            required
                            value="<?= e($edit['title'] ?? '') ?>"
                            placeholder="Tournament Registration Open"
                        >
                    </div>

                    <div class="col-lg-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <?php foreach (['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $value => $label): ?>
                                <option
                                    value="<?= $value ?>"
                                    <?= (($edit['status'] ?? 'draft') === $value) ? 'selected' : '' ?>
                                >
                                    <?= $label ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Featured Image Path / URL</label>
                        <input
                            type="text"
                            name="featured_image"
                            class="form-control"
                            maxlength="255"
                            value="<?= e($edit['featured_image'] ?? '') ?>"
                            placeholder="assets/images/announcement.jpg"
                        >
                    </div>

                    <div class="col-12">
                        <label class="form-label">Content</label>
                        <textarea
                            name="content"
                            class="form-control"
                            required
                            placeholder="Write your announcement here..."
                        ><?= e($edit['content'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-main">
                        <i class="bi bi-check-circle me-1"></i>
                        <?= $edit ? 'Update Announcement' : 'Create Announcement' ?>
                    </button>

                    <?php if ($edit): ?>
                        <a href="announcement.php" class="btn btn-outline-light">
                            Cancel
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card-dark">
            <div class="p-4 border-bottom border-secondary">
                <h2 class="h4 fw-bold mb-1">All Announcements</h2>
                <div class="text-secondary">Total: <?= count($announcements) ?></div>
            </div>

            <div class="table-box">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Content</th>
                            <th>Status</th>
                            <th>Author</th>
                            <th>Published</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($announcements)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-secondary py-5">
                                No announcements found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($announcements as $announcement): ?>
                            <?php
                            $status = $announcement['status'];
                            $preview = trim(strip_tags($announcement['content']));
                            if (strlen($preview) > 90) {
                                $preview = substr($preview, 0, 90) . '...';
                            }
                            ?>
                            <tr>
                                <td>#<?= (int)$announcement['id'] ?></td>
                                <td class="fw-bold"><?= e($announcement['title']) ?></td>
                                <td><div class="preview"><?= e($preview) ?></div></td>
                                <td>
                                    <span class="badge-custom <?= e($status) ?>">
                                        <?= e(strtoupper($status)) ?>
                                    </span>
                                </td>
                                <td><?= e($announcement['author_name'] ?: 'Unknown') ?></td>
                                <td>
                                    <?= $announcement['published_at']
                                        ? e(date('d M Y, h:i A', strtotime($announcement['published_at'])))
                                        : '—' ?>
                                </td>
                                <td>
                                    <?= e(date('d M Y, h:i A', strtotime($announcement['created_at']))) ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-1 flex-wrap">
                                        <a
                                            href="announcement.php?edit=<?= (int)$announcement['id'] ?>"
                                            class="btn btn-small edit-btn"
                                        >
                                            Edit
                                        </a>

                                        <?php if ($status !== 'published'): ?>
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="action" value="status">
                                                <input type="hidden" name="id" value="<?= (int)$announcement['id'] ?>">
                                                <input type="hidden" name="status" value="published">
                                                <button class="btn btn-small publish-btn">Publish</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($status !== 'archived'): ?>
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="action" value="status">
                                                <input type="hidden" name="id" value="<?= (int)$announcement['id'] ?>">
                                                <input type="hidden" name="status" value="archived">
                                                <button class="btn btn-small archive-btn">Archive</button>
                                            </form>
                                        <?php endif; ?>

                                        <form
                                            method="post"
                                            class="d-inline"
                                            onsubmit="return confirm('Delete this announcement permanently?');"
                                        >
                                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$announcement['id'] ?>">
                                            <button class="btn btn-small delete-btn">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <a class="btn-back" href="index.php">
            <i class="bi bi-arrow-left"></i>
            Back to Admin Dashboard
        </a>

    </div>
</div>

</body>
</html>
