<?php
// Adapter ces paramètres à votre environnement 
$host = 'localhost';
$base = 'gestion_etudiants';
$user = 'root';
$pass = '12345678';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$base;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    exit('Connexion à la base impossible.');
}
