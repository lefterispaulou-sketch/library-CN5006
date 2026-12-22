<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';

Auth::ensureSessionStarted();

if (Auth::isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$message = '';
$messageType = '';
$fieldErrors = [];

$oldInput = [
    'username' => '',
    'email' => '',
];

try {
    $db = new Database();
    $auth = new Auth($db->getConnection());

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $oldInput['username'] = trim($_POST['username'] ?? '');
        $oldInput['email'] = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $regCode = trim($_POST['reg_code'] ?? '');

        $result = $auth->register(
            $oldInput['username'],
            $oldInput['email'],
            $password,
            $regCode
        );

        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
        $fieldErrors = $result['errors'];

        if ($result['success']) {
            $oldInput = ['username' => '', 'email' => ''];
        }
    }

    $db->close();
} catch (RuntimeException $e) {
    $message = $e->getMessage();
    $messageType = 'error';
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Εγγραφή | Δημοτική Βιβλιοθήκη</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="auth-wrapper">
    <section class="auth-card">
        <header class="brand-header">
            <h1 class="brand-title">Δημοτική Βιβλιοθήκη</h1>
            <p class="brand-subtitle">Δημιουργία νέου λογαριασμού</p>
        </header>

        <nav class="auth-tabs" aria-label="Επιλογή φόρμας">
            <a href="login.php" class="auth-tab">Σύνδεση</a>
            <a href="register.php" class="auth-tab active">Εγγραφή</a>
        </nav>

        <?php if ($message !== ''): ?>
            <div class="alert <?php echo $messageType === 'success' ? 'alert-success' : 'alert-error'; ?>" role="alert">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                <?php if ($messageType === 'success'): ?>
                    <a href="login.php">Μετάβαση στη Σύνδεση</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <form id="registerForm" method="POST" action="register.php" novalidate>
            <div class="form-group">
                <label for="reg_username">Username</label>
                <input
                    type="text"
                    id="reg_username"
                    name="username"
                    autocomplete="username"
                    required
                    value="<?php echo htmlspecialchars($oldInput['username'], ENT_QUOTES, 'UTF-8'); ?>"
                    class="<?php echo isset($fieldErrors['username']) ? 'is-invalid' : ''; ?>"
                    placeholder="π.χ. maria_pap"
                >
                <span class="field-hint">3–50 λατινικοί χαρακτήρες, αριθμοί ή _</span>
                <span class="field-error" id="reg_username_error">
                    <?php echo htmlspecialchars($fieldErrors['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </div>

            <div class="form-group">
                <label for="reg_email">Email</label>
                <input
                    type="email"
                    id="reg_email"
                    name="email"
                    autocomplete="email"
                    required
                    value="<?php echo htmlspecialchars($oldInput['email'], ENT_QUOTES, 'UTF-8'); ?>"
                    class="<?php echo isset($fieldErrors['email']) ? 'is-invalid' : ''; ?>"
                    placeholder="name@example.com"
                >
                <span class="field-error" id="reg_email_error">
                    <?php echo htmlspecialchars($fieldErrors['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </div>

            <div class="form-group">
                <label for="reg_password">Κωδικός Πρόσβασης</label>
                <div class="input-wrapper">
                    <input
                        type="password"
                        id="reg_password"
                        name="password"
                        autocomplete="new-password"
                        required
                        class="<?php echo isset($fieldErrors['password']) ? 'is-invalid' : ''; ?>"
                        placeholder="Τουλάχιστον 8 χαρακτήρες, 1 κεφαλαίο, 1 αριθμός"
                    >
                    <button type="button" class="toggle-password" data-target="reg_password">Προβολή</button>
                </div>
                <span class="field-hint">Τουλάχιστον 8 χαρακτήρες, 1 κεφαλαίο γράμμα &amp; 1 αριθμό</span>
                <span class="field-error" id="reg_password_error">
                    <?php echo htmlspecialchars($fieldErrors['password'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </div>

            <div class="form-group">
                <label for="reg_code">Ειδικός Κωδικός Εγγραφής</label>
                <input
                    type="text"
                    id="reg_code"
                    name="reg_code"
                    required
                    class="<?php echo isset($fieldErrors['reg_code']) ? 'is-invalid' : ''; ?>"
                    placeholder="Εισάγετε τον κωδικό από τη διεύθυνση"
                >
                <span class="field-error" id="reg_code_error">
                    <?php echo htmlspecialchars($fieldErrors['reg_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </div>

            <button type="submit" class="btn-primary">Ολοκλήρωση Εγγραφής</button>
        </form>

        <p class="auth-footer">
            Έχετε ήδη λογαριασμό; <a href="login.php">Συνδεθείτε εδώ</a>
        </p>
    </section>
</main>

<script src="assets/js/auth-validation.js"></script>
</body>
</html>
