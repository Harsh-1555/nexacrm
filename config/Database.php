<?php
// ============================================================
//  NEXACRM Multi-Tenant - Database Configuration
// ============================================================
class Database {
    private $host     = 'localhost';
    private $user     = 'root';
    private $password = '';
    private $database = 'nexacrm';

    public function getConnection() {
        $conn = new mysqli($this->host, $this->user, $this->password, $this->database);
        if ($conn->connect_error) {
            die("<div style='font-family:sans-serif;padding:30px;color:#c00'>
                 <h2>Database Connection Failed</h2>
                 <p>" . $conn->connect_error . "</p>
                 <p>Make sure XAMPP MySQL is running and you imported <code>database/nexacrm.sql</code></p>
                 </div>");
        }
        return $conn;
    }
}
?>
