<?php
// db.php - connexion à la base de données

if (!defined('BASE_URL')) {
    $projectRoot  = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $documentRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
    define('BASE_URL', rtrim(str_replace($documentRoot, '', $projectRoot), '/'));
}

// infos de connexion MySQL
define('DB_HOST', 'localhost');
define('DB_NAME', 'shaynar_clinic');
define('DB_USER', 'root');
define('DB_PASS', '');

// activer les exceptions mysqli pour pouvoir utiliser try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $mysqli->set_charset('utf8mb4');

    // var_dump($mysqli); // test connexion - ok

} catch (Exception $connectionError) {
    die('<div style="font-family:sans-serif;padding:40px;color:#c0392b;">
           <h2>Database Connection Failed</h2>
           <p>Make sure MySQL is running and the <strong>' . DB_NAME . '</strong> database exists.</p>
           <pre>' . htmlspecialchars($connectionError->getMessage()) . '</pre>
         </div>');
}
