<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: liste.php'); exit; }
csrf_verifier();
$id = (int) ($_POST['id'] ?? 0);

$pdo->prepare('UPDATE etudiants SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL')
    ->execute([$id]);
header('Location: liste.php?supprime=1');
exit;
