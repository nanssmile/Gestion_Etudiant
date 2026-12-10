<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/photo.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: corbeille.php'); exit; }
csrf_verifier();
$id = (int) ($_POST['id'] ?? 0);

$st = $pdo->prepare('SELECT photo FROM etudiants WHERE id = ? AND deleted_at IS NOT NULL');
$st->execute([$id]);
$photo = $st->fetchColumn();

if ($photo !== false) {
    $st = $pdo->prepare('DELETE FROM etudiants WHERE id = ? AND deleted_at IS NOT NULL');
    $st->execute([$id]);
    if ($st->rowCount() > 0) supprimerPhoto($photo ?: null);
}
header('Location: corbeille.php?supprime=1');
exit;
