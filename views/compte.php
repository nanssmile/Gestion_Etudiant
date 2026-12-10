<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/photo.php';

$stCompte = $pdo->prepare('SELECT nom, email, role, created_at, photo FROM users WHERE id = ?');
$stCompte->execute([(int) $_SESSION['user_id']]);
$compte = $stCompte->fetch();
if (!$compte) {
    http_response_code(404);
    exit('Compte utilisateur introuvable.');
}

$erreurPhoto = '';
$notificationPhoto = $_SESSION['compte_photo_notification'] ?? '';
unset($_SESSION['compte_photo_notification']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $nouvellePhoto = null;

    try {
        $nouvellePhoto = enregistrerPhoto($_FILES['photo'] ?? []);
        if ($nouvellePhoto === null) {
            throw new RuntimeException('Choisissez une photo à envoyer.');
        }
        $pdo->prepare('UPDATE users SET photo = ? WHERE id = ?')
            ->execute([$nouvellePhoto, (int) $_SESSION['user_id']]);
    } catch (RuntimeException $e) {
        $erreurPhoto = $e->getMessage();
    } catch (PDOException $e) {
        $erreurPhoto = 'Impossible d’enregistrer la photo de profil.';
        if (!supprimerPhoto($nouvellePhoto)) {
            $erreurPhoto .= ' Le fichier envoyé n’a pas pu être supprimé.';
        }
    }

    if ($erreurPhoto === '') {
        if (!supprimerPhoto($compte['photo'] ?? null)) {
            $_SESSION['compte_photo_notification'] = 'Photo mise à jour, mais l’ancienne image n’a pas pu être supprimée.';
        } else {
            $_SESSION['compte_photo_notification'] = 'Photo de profil mise à jour.';
        }
        header('Location: compte.php');
        exit;
    }
}

$nomCompte = trim((string) ($compte['nom'] ?? ''));
if ($nomCompte === '') {
    $nomCompte = $compte['role'] === 'secretaire' ? 'Secrétaire' : 'Administrateur';
}
$roleCompte = $compte['role'] === 'admin' ? 'Administrateur' : 'Secrétaire';
$dateCompte = date_create((string) $compte['created_at']);
$dateCreation = $dateCompte
    ? $dateCompte->format('d/m/Y à H:i:s')
    : (string) $compte['created_at'];

$titre = 'Compte';
require '../includes/header.php';
?>
<section class="account-page-content" aria-labelledby="account-page-title">
  <header class="account-hero">
    <div>
      <h1 id="account-page-title">Compte</h1>
      <p>Voir et gérer vos informations de compte</p>
    </div>
    <svg viewBox="0 0 120 90" aria-hidden="true">
      <path d="m8 31 52-24 52 24-52 25L8 31Zm20 12v20c17 15 37 15 54 0V43M111 32v30" />
    </svg>
  </header>

  <section class="account-card" aria-label="Informations du compte">
    <div class="account-profile">
      <div class="account-avatar">
        <div class="account-avatar-media">
          <?php if (!empty($compte['photo'])): ?>
            <img src="../uploads/<?= h(basename((string) $compte['photo'])) ?>" alt="Photo de profil de <?= h($nomCompte) ?>">
          <?php else: ?>
            <svg viewBox="0 0 72 72" aria-hidden="true">
              <circle cx="36" cy="25" r="13"></circle>
              <path d="M12 66c1-16 10-25 24-25s23 9 24 25H12Z"></path>
            </svg>
          <?php endif; ?>
        </div>
        <form class="account-photo-form" method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
          <input id="account-photo" class="account-photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-label="Choisir une photo de profil">
          <label for="account-photo" class="account-photo-action" title="Ajouter ou modifier la photo">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M4 8h3l1.5-2h7L17 8h3v11H4z"></path>
              <circle cx="12" cy="13" r="3"></circle>
              <path d="M19 2v5m-2.5-2.5h5"></path>
            </svg>
          </label>
        </form>
      </div>
      <h2><?= h($nomCompte) ?></h2>
      <span class="account-role">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
        <?= h($roleCompte) ?>
      </span>
      <?php if ($erreurPhoto !== ''): ?>
        <p class="account-photo-message" role="alert"><?= h($erreurPhoto) ?></p>
      <?php elseif ($notificationPhoto !== ''): ?>
        <p class="account-photo-message" role="status"><?= h($notificationPhoto) ?></p>
      <?php endif; ?>
    </div>

    <div class="account-details">
      <div class="account-detail-row">
        <span class="account-detail-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
        </span>
        <div><span>Nom</span><strong><?= h($nomCompte) ?></strong></div>
      </div>
      <div class="account-detail-row">
        <span class="account-detail-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m4 7 8 6 8-6"></path></svg>
        </span>
        <div><span>Adresse e-mail</span><strong><?= h($compte['email']) ?></strong></div>
      </div>
      <div class="account-detail-row">
        <span class="account-detail-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="m12 2 8 4v6c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6l8-4Z"></path><path d="m8 12 2.5 2.5L16 9"></path></svg>
        </span>
        <div><span>Rôle</span><strong><?= h($roleCompte) ?></strong></div>
      </div>
      <div class="account-detail-row">
        <span class="account-detail-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01"></path></svg>
        </span>
        <div><span>Compte créé le</span><strong><?= h($dateCreation) ?></strong></div>
      </div>
    </div>

    <div class="account-status">
      <span class="account-status-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><path d="M12 11v5m0-8h.01"></path></svg>
      </span>
      <p>Votre compte est actif et sécurisé.</p>
    </div>
  </section>
</section>
<script>
document.getElementById('account-photo').addEventListener('change', function () {
  if (this.files.length) this.form.submit();
});
</script>
<?php require '../includes/footer.php'; ?>
