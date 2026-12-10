<?php
const UPLOAD_DIR = __DIR__ . '/../uploads/';

/** Enregistre la photo envoyée et retourne le nom du fichier (ou null si aucun envoi). */
function enregistrerPhoto(array $f): ?string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('Photo trop lourde (2 Mo max).');
    }
    if ($f['error'] !== UPLOAD_ERR_OK)  throw new RuntimeException("Échec de l'envoi.");
    if ($f['size'] > 2 * 1024 * 1024)   throw new RuntimeException('Photo trop lourde (2 Mo max).');

    // Vérifier le vrai type du fichier (et non son extension)
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null) throw new RuntimeException('Format accepté : JPG, PNG ou WEBP.');

    $nom = bin2hex(random_bytes(16)) . '.' . $ext;   // nom unique, jamais celui de l'utilisateur
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $nom)) {
        throw new RuntimeException("Impossible d'enregistrer la photo.");
    }
    return $nom;
}

/** Supprime un fichier photo du disque (sans risque si absent). */
function supprimerPhoto(?string $nom): bool
{
    if (!$nom) return true;
    $chemin = UPLOAD_DIR . basename($nom);          // basename() empêche ../../
    return !is_file($chemin) || unlink($chemin);
}
