<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/photo.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false]);
    exit;
}

csrf_verifier();

$id = (int) ($_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT photo FROM etudiants WHERE id = ? AND deleted_at IS NULL');
$st->execute([$id]);
$photo = $st->fetchColumn();

if ($photo === false) {
    http_response_code(404);
    echo json_encode(['success' => false]);
    exit;
}

if ($photo !== null) {
    $st = $pdo->prepare('UPDATE etudiants SET photo = NULL WHERE id = ? AND photo = ? AND deleted_at IS NULL');
    $st->execute([$id, $photo]);
    if ($st->rowCount() !== 1) {
        http_response_code(409);
        echo json_encode(['success' => false]);
        exit;
    }

    if (!supprimerPhoto($photo)) {
        $pdo->prepare('UPDATE etudiants SET photo = ? WHERE id = ? AND photo IS NULL AND deleted_at IS NULL')
            ->execute([$photo, $id]);
        http_response_code(500);
        echo json_encode(['success' => false]);
        exit;
    }
}

echo json_encode(['success' => true]);
