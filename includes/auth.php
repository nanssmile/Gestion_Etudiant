<?php
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['user_id'])) {
    // Les pages protégées sont dans views/ ; index.php (connexion) est un niveau au-dessus
    $racine = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
    header('Location: ' . $racine . '/index.php');
    exit;
}
