<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../dbconnect.php';

if (!empty($_SESSION['username'])) {
    redirect('index.php');
}

$error = '';
$user = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('login.php');
    $now = time();

    if (!empty($_SESSION['login_lock']) && $_SESSION['login_lock'] > $now) {
        $error = 'Too many attempts. Try again in ' . ($_SESSION['login_lock'] - $now) . ' seconds.';
    } else {
        $user = post_text('username');
        $pass = (isset($_POST['password']) && is_string($_POST['password'])) ? $_POST['password'] : '';
        $ok = false;
        $row = null;

        $stmt = $conn->prepare('SELECT username, password FROM credentials WHERE username = ?');
        $stmt->bind_param('s', $user);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            $hash = $row['password'];
            if (password_verify($pass, $hash)) {
                $ok = true;
            } elseif (strlen($hash) === 32 && ctype_xdigit($hash) && hash_equals(strtolower($hash), md5($pass))) {
                // Old MD5 password: accept it once and upgrade it to a modern hash.
                $ok = true;
                $newHash = password_hash($pass, PASSWORD_DEFAULT);
                $upgrade = $conn->prepare('UPDATE credentials SET password = ? WHERE username = ?');
                $upgrade->bind_param('ss', $newHash, $row['username']);
                $upgrade->execute();
                $upgrade->close();
            }
        }

        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['username'] = $row['username'];
            unset($_SESSION['login_fails'], $_SESSION['login_lock']);
            redirect('index.php');
        }

        $fails = (isset($_SESSION['login_fails']) ? (int)$_SESSION['login_fails'] : 0) + 1;
        $_SESSION['login_fails'] = $fails;
        if ($fails >= 5) {
            $_SESSION['login_lock'] = $now + 30;
            $_SESSION['login_fails'] = 0;
        }
        $error = 'Wrong username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin login | <?= e(SITE_NAME) ?></title>
    <link rel="icon" type="image/png" href="../assets/media/bhokluma-mark.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&amp;family=Figtree:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= (int)filemtime(__DIR__ . '/../assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/admin.css?v=<?= (int)filemtime(__DIR__ . '/assets/admin.css') ?>">
</head>
<body class="login-page">
    <main class="login-card" id="main">
        <a class="brand" href="../index.php" aria-label="<?= e(SITE_NAME) ?> home">
            <img class="brand-mark" src="../assets/media/bhokluma-mark.png" width="52" height="52" alt="">
        </a>
        <h1>Admin login</h1>
        <p class="muted">Sign in to manage orders, the menu and messages.</p>

        <?php foreach (take_flashes() as $f): ?>
            <p class="field-error" role="status"><?= e($f['msg']) ?></p>
        <?php endforeach; ?>
        <?php if ($error): ?><p class="field-error" role="alert"><?= e($error) ?></p><?php endif; ?>

        <form method="post" action="login.php" data-once>
            <?= csrf_field() ?>
            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($user) ?>" autocomplete="username" autocapitalize="none" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Log in</button>
        </form>
        <p class="text-center" style="margin:1.25rem 0 0"><a href="../index.php">Back to the website</a></p>
    </main>
    <script src="../assets/js/main.js" defer></script>
</body>
</html>
