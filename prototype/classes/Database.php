<?php
/**
 * Database connection wrapper using MySQLi.
 *
 * Encapsulates connection creation, charset configuration, and safe shutdown.
 */
class Database
{
    /** @var mysqli|null Active MySQLi connection instance */
    private ?mysqli $conn = null;

    /**
     * Opens and returns a configured MySQLi database connection.
     *
     * @return mysqli Active database connection
     * @throws RuntimeException If the connection or charset setup fails
     */
    public function getConnection(): mysqli
    {
        if ($this->conn instanceof mysqli) {
            return $this->conn;
        }

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
            $connection->set_charset(DB_CHARSET);
            $this->conn = $connection;
        } catch (mysqli_sql_exception $e) {
            throw new RuntimeException('Αποτυχία σύνδεσης με τη βάση δεδομένων: ' . $e->getMessage());
        }

        return $this->conn;
    }

    /**
     * Closes the active database connection if open.
     *
     * @return void
     */
    public function close(): void
    {
        if ($this->conn instanceof mysqli) {
            $this->conn->close();
            $this->conn = null;
        }
    }
}
