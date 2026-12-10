<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: corbeille.php'); exit; }
csrf_verifier();
$id = (int) ($_POST['id'] ?? 0);

$pdo->prepare('UPDATE etudiants SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL')
    ->execute([$id]);
header('Location: corbeille.php?restaure=1');
exit;
