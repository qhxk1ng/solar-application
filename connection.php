<?php
require_once __DIR__ . '/db_config.php';

$servername = DB_HOST;
$username   = DB_USER;
$password   = DB_PASS;
$dbname     = DB_NAME;

$conn = getDbConnection();
?>
