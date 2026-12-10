<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$st = $pdo->prepare('SELECT id, nom FROM parcours WHERE departement_id = ? ORDER BY nom');
$st->execute([(int) ($_GET['departement_id'] ?? 0)]);
header('Content-Type: application/json; charset=utf-8');
echo json_encode($st->fetchAll());
