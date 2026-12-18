<?php
/** Public contact form. Messages are saved to the existing contacts table. */
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/public-functions.php';

$page_title = 'Contact';
$page_description = 'Contact the INFERNO LEGEND team about tournaments, registration or partnerships.';

// Create a per-session CSRF token before processing the form.
if (empty($_SESSION['contact_csrf'])) {
    $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
}
$errorMessage = '';
$successMessage = '';
$formValues = ['name' => '', 'email' => '', 'mobile' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($formValues as $field => $unused) {
        $formValues[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    $submittedToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['contact_csrf'], $submittedToken)) {
        $errorMessage = 'Your form session expired. Refresh the page and try again.';
    } elseif ($formValues['name'] === '' || $formValues['email'] === '' || $formValues['subject'] === '' || $formValues['message'] === '') {
        $errorMessage = 'Please complete all required fields.';
    } elseif (!filter_var($formValues['email'], FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Enter a valid email address.';
    } elseif (strlen($formValues['name']) > 100 || strlen($formValues['email']) > 150 || strlen($formValues['mobile']) > 20 || strlen($formValues['subject']) > 200 || strlen($formValues['message']) > 5000) {
        $errorMessage = 'One or more fields exceed the allowed length.';
    } else {
        // Use a prepared statement so form content is never inserted into SQL directly.
        $insert = $conn->prepare("INSERT INTO contacts (name, email, mobile, subject, message, status) VALUES (?, ?, ?, ?, ?, 'unread')");
        $insert->bind_param('sssss', $formValues['name'], $formValues['email'], $formValues['mobile'], $formValues['subject'], $formValues['message']);

        if ($insert->execute()) {
            $successMessage = 'Your message has been sent. Thank you for contacting INFERNO LEGEND.';
            $formValues = ['name' => '', 'email' => '', 'mobile' => '', 'subject' => '', 'message' => ''];
            $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
        } else {
            $errorMessage = 'We could not send your message right now. Please try again.';
        }
        $insert->close();
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<main class="public-page">
    <section class="public-hero">
        <div class="container public-hero-inner">
            <span class="public-eyebrow"><i class="bi bi-headset" aria-hidden="true"></i> WE ARE HERE TO HELP</span>
            <h1>CONTACT <span>THE TEAM</span></h1>
            <p>Questions about tournaments, team registration or partnerships? Send us a message and our team will review it.</p>
        </div>
    </section>

    <section class="container public-content">
        <div class="contact-layout">
            <aside class="contact-aside">
                <span class="public-section-kicker">LET'S TALK ESPORTS</span>
                <h2>How can we help?</h2>
                <p>Use this form for questions about the INFERNO LEGEND platform. Your message is securely saved for the team to review.</p>
                <div class="contact-detail"><span class="contact-icon"><i class="bi bi-controller" aria-hidden="true"></i></span><div><strong>Game support</strong><span>BGMI · FREE FIRE · VALORANT</span></div></div>
                <div class="contact-detail"><span class="contact-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span><div><strong>Response time</strong><span>We will respond as soon as possible.</span></div></div>
                <div class="contact-detail"><span class="contact-icon"><i class="bi bi-shield-check" aria-hidden="true"></i></span><div><strong>Your information</strong><span>Contact details are used to follow up on your message.</span></div></div>
            </aside>

            <form class="contact-form" method="post" action="/inferno-legend/pages/contact.php" novalidate>
                <div class="contact-form-heading"><span class="public-section-kicker">SEND A MESSAGE</span><h2>Write to our team</h2><p>Fields marked with * are required.</p></div>
                <?php if ($errorMessage !== ''): ?><div class="form-feedback form-feedback-error" role="alert"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i> <?= il_escape($errorMessage) ?></div><?php endif; ?>
                <?php if ($successMessage !== ''): ?><div class="form-feedback form-feedback-success" role="status"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> <?= il_escape($successMessage) ?></div><?php endif; ?>
                <input type="hidden" name="csrf_token" value="<?= il_escape($_SESSION['contact_csrf']) ?>">

                <div class="contact-form-grid">
                    <div class="form-field"><label for="contact-name">Full name <span>*</span></label><input id="contact-name" name="name" autocomplete="name" maxlength="100" required value="<?= il_escape($formValues['name']) ?>" placeholder="Your full name"></div>
                    <div class="form-field"><label for="contact-email">Email address <span>*</span></label><input id="contact-email" type="email" name="email" autocomplete="email" maxlength="150" required value="<?= il_escape($formValues['email']) ?>" placeholder="you@example.com"></div>
                    <div class="form-field"><label for="contact-mobile">Mobile <small>Optional</small></label><input id="contact-mobile" name="mobile" autocomplete="tel" maxlength="20" value="<?= il_escape($formValues['mobile']) ?>" placeholder="Phone number"></div>
                    <div class="form-field"><label for="contact-subject">Subject <span>*</span></label><input id="contact-subject" name="subject" maxlength="200" required value="<?= il_escape($formValues['subject']) ?>" placeholder="How can we help?"></div>
                    <div class="form-field form-field-full"><label for="contact-message">Message <span>*</span></label><textarea id="contact-message" name="message" rows="6" maxlength="5000" required placeholder="Tell us a little more about your question..."><?= il_escape($formValues['message']) ?></textarea><small class="field-hint">Maximum 5,000 characters.</small></div>
                </div>
                <button class="btn btn-inferno contact-submit" type="submit"><i class="bi bi-send-fill" aria-hidden="true"></i> Send message</button>
            </form>
        </div>
    </section>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
