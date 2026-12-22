# Δημοτική Βιβλιοθήκη — Σύστημα Εγγραφής, Σύνδεσης & Βάσης Δεδομένων (CN5006 — Μέρος Α’)

Διαδικτυακή εφαρμογή σε **PHP**, **MySQL / MariaDB**, **HTML5**, **CSS3** και **JavaScript** για τη διαχείριση χρηστών μιας δημοτικής βιβλιοθήκης με διαχωρισμό ρόλων (Μέλος / Βιβλιοθηκονόμος) μέσω ειδικών κωδικών εγγραφής.

## Δομή Φακέλων

```text
prototype/
├── assets/
│   ├── css/
│   │   └── style.css             # Mobile-first responsive CSS (espresso / cream παλέτα)
│   └── js/
│       └── auth-validation.js    # Client-side έλεγχος φορμών & προβολή/απόκρυψη κωδικού
├── classes/
│   ├── Auth.php                  # Εγγραφή, σύνδεση, έλεγχος κωδικών & διαχείριση sessions
│   └── Database.php              # OOP wrapper σύνδεσης MySQLi (utf8mb4)
├── config/
│   └── config.php                # Ρυθμίσεις σύνδεσης βάσης δεδομένων
├── database/
│   └── library_auth.sql          # SQL schema & αρχικά δεδομένα βάσης
├── index.php                     # Ανακατεύθυνση στη σελίδα σύνδεσης (login.php)
├── login.php                     # Σελίδα σύνδεσης & προβολή ενεργού session
├── register.php                  # Σελίδα εγγραφής με ειδικό κωδικό
└── logout.php                    # Καταστροφή session και αποσύνδεση
```

## Βάση Δεδομένων (`library_db`)

Το αρχείο `prototype/database/library_auth.sql` δημιουργεί τη βάση `library_db` (`utf8mb4_unicode_ci`, `InnoDB`) με τους εξής τρεις πίνακες:

- **`roles`** (`role_id`, `role_name`): Διαθέσιμοι ρόλοι χρηστών (`1`: `member`, `2`: `librarian`).
- **`users`** (`user_id`, `username`, `email`, `password`, `role_id`, `created_at`): Εγγεγραμμένοι χρήστες με `UNIQUE` περιορισμούς στα `username` και `email` και ξένο κλειδί `role_id → roles(role_id)`.
- **`registration_codes`** (`id`, `reg_code`, `role_id`, `email`, `expires_at`, `used`): Ειδικοί κωδικοί εγγραφής συνδεδεμένοι με `role_id → roles(role_id)`.
  - **`MEMB2026`** → Ρόλος **Μέλος** (`role_id = 1`)
  - **`LIBR2026`** → Ρόλος **Βιβλιοθηκονόμος** (`role_id = 2`)
  - Η στήλη `email` επιτρέπει την αντιστοίχιση κωδικού σε συγκεκριμένο χρήστη (`NULL` για οποιοδήποτε email). Κατά την επιτυχή εγγραφή, ο κωδικός ενημερώνεται σε `used = 1` και καταγράφεται το `email` του χρήστη.

## Χαρακτηριστικά & Ασφάλεια

- **Διπλός έλεγχος εγκυρότητας (Client-side & Server-side):**
  - `username`: 3–50 λατινικοί χαρακτήρες, αριθμοί ή `_`.
  - `email`: έγκυρη μορφή email και έλεγχος μοναδικότητας στη βάση.
  - `password`: τουλάχιστον 8 χαρακτήρες, 1 κεφαλαίο γράμμα και 1 αριθμό.
  - `reg_code`: ενεργός (`used = 0`), μη ληγμένος (`expires_at > NOW()`) και συμβατός με το `email` (όταν έχει οριστεί).
- **Αυτόματη ανάθεση ρόλου:** Το `role_id` του χρήστη προκύπτει αυτόματα από τον κωδικό εγγραφής (`MEMB2026` ή `LIBR2026`).
- **Προστασία κωδικών & SQL Injection:** Αποθήκευση κωδικών με `password_hash(..., PASSWORD_DEFAULT)`, επαλήθευση με `password_verify()` και χρήση **prepared statements** σε όλα τα ερωτήματα SQL.
- **Προστασία XSS:** Διαφυγή όλων των εξόδων με `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **PHP Sessions:** Κατά τη σύνδεση καλείται `session_regenerate_id(true)` και αποθηκεύονται τα `user_id`, `username` και `role_id` (καθώς και `role_name`). Στο `logout.php` το session και το cookie του καταστρέφονται πλήρως.
- **Mobile-first UI:** Responsive σχεδιασμός για κινητά (`360px+`), tablet και desktop με κουμπί προβολής/απόκρυψης κωδικού.

## Οδηγίες Εκτέλεσης Τοπικά

1. **Εισαγωγή βάσης δεδομένων:**
   - Μέσω **phpMyAdmin** (π.χ. σε **ServBay** ή **XAMPP**), κάντε **Import** το αρχείο `prototype/database/library_auth.sql`.
2. **Ρύθμιση σύνδεσης:**
   - Ανοίξτε το `prototype/config/config.php` και προσαρμόστε (αν χρειάζεται) τα `DB_HOST`, `DB_PORT`, `DB_USER` και `DB_PASS`:
     - **ServBay:** `DB_HOST = '127.0.0.1'`, `DB_PORT = 3306`, `DB_USER = 'root'`, `DB_PASS` = ο κωδικός του ServBay.
     - **XAMPP:** `DB_HOST = '127.0.0.1'`, `DB_PORT = 3306`, `DB_USER = 'root'`, `DB_PASS = ''`.
3. **Άνοιγμα στον browser:**
   - Ρυθμίστε ως root directory τον φάκελο `prototype/` στο τοπικό σας web server (π.χ. ServBay Website) και επισκεφθείτε το domain σας (θα ανοίξει αυτόματα το `login.php`).

## Δοκιμή Λειτουργιών

1. Μεταβείτε στη σελίδα **Εγγραφή** (`register.php`) και δοκιμάστε εγγραφή με κενά ή λάθος στοιχεία για έλεγχο του client-side validation.
2. Εγγραφείτε ως **Μέλος** με κωδικό `MEMB2026` (ή ως **Βιβλιοθηκονόμος** με `LIBR2026`).
3. Ελέγξτε στο **phpMyAdmin** ότι ο χρήστης αποθηκεύτηκε στον πίνακα `users` με κρυπτογραφημένο κωδικό και ότι στον πίνακα `registration_codes` το `used` έγινε `1` και συμπληρώθηκε το `email`.
4. Συνδεθείτε από τη σελίδα **Σύνδεση** (`login.php`) για να δείτε τα στοιχεία του ενεργού session (`User ID`, `Username`, `Role ID`) και δοκιμάστε την **Αποσύνδεση** (`logout.php`).
