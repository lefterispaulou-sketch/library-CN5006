<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';

Auth::ensureSessionStarted();

$message = '';
$messageType = '';
$fieldErrors = [];
$emailValue = '';

if (isset($_GET['logged_out']) && $_GET['logged_out'] === '1') {
    $message = 'Αποσυνδεθήκατε με επιτυχία.';
    $messageType = 'success';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Auth::isLoggedIn()) {
    $emailValue = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $db = new Database();
        $auth = new Auth($db->getConnection());
        $result = $auth->login($emailValue, $password);
        $db->close();

        if ($result['success']) {
            // Όταν προστεθεί το dashboard.php, αλλάξτε το redirect σε: header('Location: dashboard.php');
            header('Location: login.php');
            exit;
        }

        $message = $result['message'];
        $messageType = 'error';
        $fieldErrors = $result['errors'];
    } catch (RuntimeException $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

$isLoggedIn = Auth::isLoggedIn();
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Σύνδεση | Δημοτική Βιβλιοθήκη</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="auth-wrapper">
    <section class="auth-card">
        <header class="brand-header">
            <h1 class="brand-title">Δημοτική Βιβλιοθήκη</h1>
            <p class="brand-subtitle">Πρόσβαση στο σύστημα χρηστών</p>
        </header>

        <?php if ($isLoggedIn): ?>
            <div class="alert alert-success" role="status">
                Είστε συνδεδεμένος/η στο σύστημα.
            </div>

            <div class="session-box">
                <p><strong>User ID:</strong> <?php echo (int) $_SESSION['user_id']; ?></p>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?></p>
                <p>
                    <strong>Role ID:</strong> <?php echo (int) $_SESSION['role_id']; ?>
                    (<?php echo Auth::formatRoleLabel($_SESSION['role_name'] ?? ''); ?>)
                </p>
            </div>

            <a href="logout.php" class="btn-danger">Αποσύνδεση (Logout)</a>
        <?php else: ?>
            <nav class="auth-tabs" aria-label="Επιλογή φόρμας">
                <a href="login.php" class="auth-tab active">Σύνδεση</a>
                <a href="register.php" class="auth-tab">Εγγραφή</a>
            </nav>

            <?php if ($message !== ''): ?>
                <div class="alert <?php echo $messageType === 'success' ? 'alert-success' : 'alert-error'; ?>" role="alert">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form id="loginForm" method="POST" action="login.php" novalidate>
                <div class="form-group">
                    <label for="login_email">Email</label>
                    <input
                        type="email"
                        id="login_email"
                        name="email"
                        autocomplete="email"
                        required
                        value="<?php echo htmlspecialchars($emailValue, ENT_QUOTES, 'UTF-8'); ?>"
                        class="<?php echo isset($fieldErrors['email']) ? 'is-invalid' : ''; ?>"
                        placeholder="name@example.com"
                    >
                    <span class="field-error" id="login_email_error">
                        <?php echo htmlspecialchars($fieldErrors['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </div>

                <div class="form-group">
                    <label for="login_password">Κωδικός Πρόσβασης</label>
                    <div class="input-wrapper">
                        <input
                            type="password"
                            id="login_password"
                            name="password"
                            autocomplete="current-password"
                            required
                            class="<?php echo isset($fieldErrors['password']) ? 'is-invalid' : ''; ?>"
                            placeholder="Εισάγετε τον κωδικό σας"
                        >
                        <button type="button" class="toggle-password" data-target="login_password">Προβολή</button>
                    </div>
                    <span class="field-error" id="login_password_error">
                        <?php echo htmlspecialchars($fieldErrors['password'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </div>

                <button type="submit" class="btn-primary">Σύνδεση</button>
            </form>

            <p class="auth-footer">
                Δεν έχετε λογαριασμό; <a href="register.php">Εγγραφείτε εδώ</a>
            </p>
        <?php endif; ?>
    </section>
</main>

<script src="assets/js/auth-validation.js"></script>
</body>
</html>
