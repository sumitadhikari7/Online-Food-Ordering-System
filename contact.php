<?php
require_once __DIR__ . '/includes/storefront.php';
require_once __DIR__ . '/dbconnect.php';
require_once __DIR__ . '/includes/location.php';
$location = storefront_location($conn);

$errors = [];
$old = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('contact.php');

    // Hidden "website" field: real people leave it empty, spam bots fill it in.
    if (post_text('website') !== '') {
        flash('success', t('Thanks! Your message has been sent.'));
        redirect('contact.php');
    }

    $old['name']    = post_text('name');
    $old['email']   = post_text('email');
    $old['subject'] = post_text('subject');
    $old['message'] = post_text('message');

    if (string_length($old['name']) < 2 || string_length($old['name']) > 100) {
        $errors['name'] = t('Enter your name (2 to 100 characters).');
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || string_length($old['email']) > 255) {
        $errors['email'] = t('Enter a valid email address.');
    }
    if (string_length($old['subject']) < 3 || string_length($old['subject']) > 255) {
        $errors['subject'] = t('Enter a subject (3 to 255 characters).');
    }
    if (string_length($old['message']) < 5 || string_length($old['message']) > 255) {
        $errors['message'] = t('Write a message between 5 and 255 characters.');
    }

    if (!$errors) {
        try {
            $stmt = $conn->prepare('INSERT INTO contact (name, email, subject, message) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $old['name'], $old['email'], $old['subject'], $old['message']);
            $stmt->execute();
            $stmt->close();
            flash('success', t('Thanks! Your message has been sent.'));
            redirect('contact.php');
        } catch (mysqli_sql_exception $ex) {
            $errors['form'] = t('We could not send your message. Please try again in a moment.');
        }
    }
}

$pageTitle = t('Contact');
$active = 'contact';
$metaDescription = t('Contact us') . ' - ' . SITE_NAME;
include __DIR__ . '/includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1><?= te('Contact us') ?></h1>
        <p><?= te('Questions, feedback or a problem with an order? We read every message.') ?></p>
    </div>
</section>

<div class="wrap section">
    <div class="two-col contact-grid">
        <section class="card">
            <h2><?= te('Reach us') ?></h2>
            <ul class="info-list">
                <li>
                    <span class="info-icon"><?= icon('pin') ?></span>
                    <div><strong><?= te('Address') ?></strong><?= $location ? e($location['address']) : te(SITE_ADDRESS) ?></div>
                </li>
                <li>
                    <span class="info-icon"><?= icon('phone') ?></span>
                    <div><strong><?= te('Phone') ?></strong><a href="tel:<?= e(preg_replace('/[^+0-9]/', '', SITE_PHONE)) ?>"><?= e(SITE_PHONE) ?></a></div>
                </li>
                <li>
                    <span class="info-icon"><?= icon('mail') ?></span>
                    <div><strong><?= te('Email') ?></strong><a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></div>
                </li>
            </ul>
        </section>

        <form class="card" method="post" action="contact.php" data-once>
            <h2><?= te('Send us a message') ?></h2>
            <?= csrf_field() ?>
            <div class="trap" aria-hidden="true">
                <label for="website"><?= te('Leave this field empty') ?></label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <?php if (isset($errors['form'])): ?><p class="field-error" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>

            <div class="field-row">
                <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
                    <label for="c-name"><?= te('Your name') ?></label>
                    <input type="text" id="c-name" name="name" value="<?= e($old['name']) ?>" maxlength="100" autocomplete="name" required<?= isset($errors['name']) ? ' aria-invalid="true" aria-describedby="c-name-error"' : '' ?>>
                    <?php if (isset($errors['name'])): ?><span class="field-error" id="c-name-error"><?= e($errors['name']) ?></span><?php endif; ?>
                </div>
                <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>">
                    <label for="c-email"><?= te('Email') ?></label>
                    <input type="email" id="c-email" name="email" value="<?= e($old['email']) ?>" maxlength="255" autocomplete="email" required<?= isset($errors['email']) ? ' aria-invalid="true" aria-describedby="c-email-error"' : '' ?>>
                    <?php if (isset($errors['email'])): ?><span class="field-error" id="c-email-error"><?= e($errors['email']) ?></span><?php endif; ?>
                </div>
            </div>

            <div class="field<?= isset($errors['subject']) ? ' has-error' : '' ?>">
                <label for="c-subject"><?= te('Subject') ?></label>
                <input type="text" id="c-subject" name="subject" value="<?= e($old['subject']) ?>" maxlength="255" required<?= isset($errors['subject']) ? ' aria-invalid="true" aria-describedby="c-subject-error"' : '' ?>>
                <?php if (isset($errors['subject'])): ?><span class="field-error" id="c-subject-error"><?= e($errors['subject']) ?></span><?php endif; ?>
            </div>

            <div class="field<?= isset($errors['message']) ? ' has-error' : '' ?>">
                <label for="c-message"><?= te('Message') ?></label>
                <textarea id="c-message" name="message" rows="5" maxlength="255" data-counter="c-count" required<?= isset($errors['message']) ? ' aria-invalid="true" aria-describedby="c-message-error"' : '' ?>><?= e($old['message']) ?></textarea>
                <span class="counter" id="c-count" aria-hidden="true"></span>
                <?php if (isset($errors['message'])): ?><span class="field-error" id="c-message-error"><?= e($errors['message']) ?></span><?php endif; ?>
            </div>

            <button class="btn btn-primary" type="submit"><?= icon('send') ?> <?= te('Send message') ?></button>
        </form>
    </div>
    <?php include __DIR__ . '/includes/location_card.php'; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
