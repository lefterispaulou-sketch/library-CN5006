<?php
/**
 * Authentication and registration service.
 *
 * Handles user registration (with role-specific registration codes),
 * credential verification, password hashing, and PHP session lifecycle.
 */
class Auth
{
    /** @var mysqli Database connection */
    private mysqli $conn;

    /**
     * Initializes the Auth service with an active database connection.
     *
     * @param mysqli $conn Active MySQLi connection
     */
    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Starts a PHP session safely if one is not already active.
     *
     * @return void
     */
    public static function ensureSessionStarted(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Returns all available user roles from the database.
     *
     * @return array<int, array{role_id: int, role_name: string}>
     */
    public function getRoles(): array
    {
        $roles = [];
        $sql = 'SELECT role_id, role_name FROM roles ORDER BY role_id ASC';
        $result = $this->conn->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $roles[] = [
                    'role_id' => (int) $row['role_id'],
                    'role_name' => $row['role_name'],
                ];
            }
        }

        return $roles;
    }

    /**
     * Validates input and registers a new user, assigning the role from the registration code.
     *
     * @param string $username Desired username
     * @param string $email User email address
     * @param string $password Plain-text password from form
     * @param string $regCode Special registration code provided by the library
     * @return array{success: bool, message: string, errors: array<string, string>}
     */
    public function register(
        string $username,
        string $email,
        string $password,
        string $regCode
    ): array {
        $username = trim($username);
        $email = trim($email);
        $regCode = trim($regCode);

        $errors = $this->validateRegistrationInput($username, $email, $password, $regCode);
        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => 'Παρακαλώ διορθώστε τα σφάλματα στη φόρμα εγγραφής.',
                'errors' => $errors,
            ];
        }

        if ($this->userExists($username, $email)) {
            return [
                'success' => false,
                'message' => 'Το username ή το email χρησιμοποιείται ήδη.',
                'errors' => [],
            ];
        }

        $codeCheck = $this->verifyRegistrationCode($regCode, $email);
        if (!$codeCheck['valid']) {
            return [
                'success' => false,
                'message' => $codeCheck['message'],
                'errors' => ['reg_code' => $codeCheck['message']],
            ];
        }

        $roleId = (int) $codeCheck['role_id'];
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->conn->prepare(
            'INSERT INTO users (username, email, password, role_id) VALUES (?, ?, ?, ?)'
        );
        $stmt->bind_param('sssi', $username, $email, $passwordHash, $roleId);
        $stmt->execute();
        $stmt->close();

        // Mark the registration code as used and record the user's email
        $updateStmt = $this->conn->prepare(
            'UPDATE registration_codes SET used = 1, email = ? WHERE id = ?'
        );
        $updateStmt->bind_param('si', $email, $codeCheck['code_id']);
        $updateStmt->execute();
        $updateStmt->close();

        return [
            'success' => true,
            'message' => 'Η εγγραφή ολοκληρώθηκε με επιτυχία! Μπορείτε πλέον να συνδεθείτε.',
            'errors' => [],
        ];
    }

    /**
     * Authenticates a user by email and password and initializes the PHP session.
     *
     * @param string $email User email address
     * @param string $password Plain-text password
     * @return array{success: bool, message: string, errors: array<string, string>}
     */
    public function login(string $email, string $password): array
    {
        $email = trim($email);
        $errors = $this->validateLoginInput($email, $password);

        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => 'Παρακαλώ συμπληρώστε έγκυρα στοιχεία σύνδεσης.',
                'errors' => $errors,
            ];
        }

        $stmt = $this->conn->prepare(
            'SELECT u.user_id, u.username, u.email, u.password, u.role_id, r.role_name
             FROM users u
             INNER JOIN roles r ON u.role_id = r.role_id
             WHERE u.email = ?
             LIMIT 1'
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$user || !password_verify($password, $user['password'])) {
            return [
                'success' => false,
                'message' => 'Λάθος email ή κωδικός πρόσβασης.',
                'errors' => [],
            ];
        }

        self::ensureSessionStarted();
        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role_id'] = (int) $user['role_id'];
        $_SESSION['role_name'] = $user['role_name'];

        return [
            'success' => true,
            'message' => 'Επιτυχής σύνδεση.',
            'errors' => [],
        ];
    }

    /**
     * Checks whether a user currently has an active authenticated session.
     *
     * @return bool True if logged in, false otherwise
     */
    public static function isLoggedIn(): bool
    {
        self::ensureSessionStarted();
        return isset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role_id']);
    }

    /**
     * Destroys the active PHP session and clears the session cookie.
     *
     * @return void
     */
    public static function logout(): void
    {
        self::ensureSessionStarted();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }

    /**
     * Returns a user-friendly Greek label for a role name.
     *
     * @param string $roleName Internal role identifier ('member' or 'librarian')
     * @return string Localized role label
     */
    public static function formatRoleLabel(string $roleName): string
    {
        return match ($roleName) {
            'member' => 'Μέλος',
            'librarian' => 'Βιβλιοθηκονόμος',
            default => htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8'),
        };
    }

    /**
     * Validates server-side registration form fields.
     *
     * @param string $username Username input
     * @param string $email Email input
     * @param string $password Password input
     * @param string $regCode Registration code input
     * @return array<string, string> Map of field name to error message
     */
    private function validateRegistrationInput(
        string $username,
        string $email,
        string $password,
        string $regCode
    ): array {
        $errors = [];

        if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
            $errors['username'] = 'Το username πρέπει να έχει 3–50 λατινικούς χαρακτήρες, αριθμούς ή _.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Εισάγετε μια έγκυρη διεύθυνση email.';
        }

        if (
            strlen($password) < 8
            || !preg_match('/\p{Lu}/u', $password)
            || !preg_match('/\d/', $password)
        ) {
            $errors['password'] = 'Ο κωδικός πρέπει να έχει τουλάχιστον 8 χαρακτήρες, 1 κεφαλαίο γράμμα και 1 αριθμό.';
        }

        if ($regCode === '') {
            $errors['reg_code'] = 'Ο ειδικός κωδικός εγγραφής είναι υποχρεωτικός.';
        }

        return $errors;
    }

    /**
     * Validates server-side login form fields.
     *
     * @param string $email Email input
     * @param string $password Password input
     * @return array<string, string> Map of field name to error message
     */
    private function validateLoginInput(string $email, string $password): array
    {
        $errors = [];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Εισάγετε μια έγκυρη διεύθυνση email.';
        }

        if ($password === '') {
            $errors['password'] = 'Εισάγετε τον κωδικό πρόσβασης.';
        }

        return $errors;
    }

    /**
     * Checks if the given role ID exists in the roles table.
     *
     * @param int $roleId Role ID to verify
     * @return bool True if role exists
     */
    private function roleExists(int $roleId): bool
    {
        if ($roleId <= 0) {
            return false;
        }

        $stmt = $this->conn->prepare('SELECT role_id FROM roles WHERE role_id = ? LIMIT 1');
        $stmt->bind_param('i', $roleId);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows === 1;
        $stmt->close();

        return $exists;
    }

    /**
     * Checks if a user with the same username or email is already registered.
     *
     * @param string $username Username to check
     * @param string $email Email to check
     * @return bool True if duplicate exists
     */
    private function userExists(string $username, string $email): bool
    {
        $stmt = $this->conn->prepare(
            'SELECT user_id FROM users WHERE username = ? OR email = ? LIMIT 1'
        );
        $stmt->bind_param('ss', $username, $email);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();

        return $exists;
    }

    /**
     * Verifies that the registration code is active, not expired, and (if email is set)
     * matches the user's email. Returns the associated role_id.
     *
     * @param string $regCode Submitted registration code
     * @param string $email Submitted user email
     * @return array{valid: bool, message: string, code_id: int|null, role_id: int|null}
     */
    private function verifyRegistrationCode(string $regCode, string $email): array
    {
        $stmt = $this->conn->prepare(
            'SELECT id, role_id, email, expires_at, used
             FROM registration_codes
             WHERE reg_code = ?
               AND used = 0
               AND expires_at > NOW()
             LIMIT 1'
        );
        $stmt->bind_param('s', $regCode);
        $stmt->execute();
        $result = $stmt->get_result();
        $codeRow = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$codeRow) {
            return [
                'valid' => false,
                'message' => 'Μη έγκυρος, χρησιμοποιημένος ή ληγμένος κωδικός εγγραφής.',
                'code_id' => null,
                'role_id' => null,
            ];
        }

        $assignedEmail = trim((string) ($codeRow['email'] ?? ''));
        if ($assignedEmail !== '' && strcasecmp($assignedEmail, $email) !== 0) {
            return [
                'valid' => false,
                'message' => 'Αυτός ο κωδικός εγγραφής αντιστοιχεί σε διαφορετικό email.',
                'code_id' => null,
                'role_id' => null,
            ];
        }

        return [
            'valid' => true,
            'message' => '',
            'code_id' => (int) $codeRow['id'],
            'role_id' => (int) $codeRow['role_id'],
        ];
    }
}
