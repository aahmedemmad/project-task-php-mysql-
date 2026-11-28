<?php


mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// Local dev settings for this machine (MariaDB on 127.0.0.1:3307).
// The course version of this file uses the ecommerce_app user on port 3306;
// that user does not exist on this machine, so the working local settings are used here.
$host = '127.0.0.1';

$username = 'root';

$password = '';

$database = 'ecommerce';

$port = 3307;


try {

    $conn = new mysqli($host, $username, $password, $database, $port);

    $conn->set_charset('utf8mb4');

} catch (mysqli_sql_exception $e) {

    http_response_code(500);

    exit('Database connection failed. Check config/db.php and the MySQL setup instructions. Details: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));

}
