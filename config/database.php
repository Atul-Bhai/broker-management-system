<?php
/*
|--------------------------------------------------------------------------
| PRIMENEST REALTY - DATABASE CONFIGURATION
|--------------------------------------------------------------------------
| File: config/database.php
| Partners: Atul Baghel (9638350798) | Sumit Sharma (8140189202) | Kanhaiya Patel (88662 57719)
|--------------------------------------------------------------------------
*/

if (!defined('PN_DB_CONFIG_LOADED')) {
    define('PN_DB_CONFIG_LOADED', true);

    $host     = "localhost";
    $username = "root";
    $password = "";
    $database = "broker_management";
    $port     = 3306;

    mysqli_report(MYSQLI_REPORT_OFF);

    $conn = @new mysqli($host, $username, $password, $database, $port);

    if ($conn->connect_errno) {
        $fallbackConn = @new mysqli("127.0.0.1", $username, $password, $database, $port);
        if ($fallbackConn && !$fallbackConn->connect_errno) {
            $conn = $fallbackConn;
        } else {
            die("Database Connection Failed: " . htmlspecialchars($conn->connect_error, ENT_QUOTES, "UTF-8"));
        }
    }

    $conn->set_charset("utf8mb4");
    $mysqli = $conn;

    $helpersPath = __DIR__ . '/helpers.php';
    if (file_exists($helpersPath)) {
        require_once $helpersPath;
    }
}