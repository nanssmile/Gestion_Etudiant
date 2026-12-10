<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/photo.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: corbeille.php'); exit; }
csrf_verifier();

$pdo->beginTransaction();
try {
    $photos = $pdo->query('SELECT photo FROM etudiants WHERE deleted_at IS NOT NULL FOR UPDATE')
        ->fetchAll(PDO::FETCH_COLUMN);
    $pdo->exec('DELETE FROM etudiants WHERE deleted_at IS NOT NULL');
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}

foreach ($photos as $photo) supprimerPhoto($photo ?: null);

header('Location: corbeille.php?vide=1');
exit;
