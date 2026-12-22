<?php
/**
 * Database configuration settings for ServBay (MySQL / MariaDB).
 *
 * ServBay generates a root password automatically:
 * Open ServBay -> Databases -> MySQL/MariaDB -> click the eye icon
 * next to the password to copy it into DB_PASS below, and verify DB_PORT.
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_USER', 'root');
define('DB_PASS', 'ServBay.dev');
define('DB_NAME', 'library_db');
define('DB_CHARSET', 'utf8mb4');
