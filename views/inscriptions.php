<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $matricule = (int) ($_POST['matricule'] ?? 0);
    $annee = trim($_POST['annee_academique'] ?? '');
    $statut = $_POST['statut'] ?? 'en_attente';
    $check = $pdo->prepare('SELECT COUNT(*) FROM etudiants WHERE matricule=? AND deleted_at IS NULL');
    $check->execute([$matricule]);
    if ($matricule && $check->fetchColumn() && preg_match('/^\d{4}-\d{4}$/', $annee)) {
        $previous = $pdo->prepare('SELECT COUNT(*) FROM inscriptions WHERE student_id=?');
        $previous->execute([$matricule]);
        $type = (int) $previous->fetchColumn() ? 'reinscription' : 'inscription';
        try {
            $pdo->prepare('INSERT INTO inscriptions (student_id,annee_academique,type,statut) VALUES (?,?,?,?)
                ON DUPLICATE KEY UPDATE statut=VALUES(statut), type=VALUES(type)')
                ->execute([$matricule,$annee,$type,$statut]);
            $message = 'Inscription enregistrée.';
        } catch (PDOException $e) { $erreur = 'Erreur lors de l’inscription.'; }
    } else {
        $erreur = 'Matricule ou année académique invalide.';
    }
}

$etudiants = $pdo->query("SELECT matricule, nom, prenom FROM etudiants WHERE deleted_at IS NULL ORDER BY nom,prenom")->fetchAll();
$titre = 'Inscriptions';
require '../includes/header.php';
?>
<section class="card inscriptions-card">
  <div class="inscriptions-card-heading">
    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"></circle><path d="M2 21v-2a7 7 0 0 1 14 0v2m4-11v8m-4-4h8"></path></svg>
    <h2>Inscrire ou réinscrire</h2>
  </div>
  <?php if (!empty($message)): ?><div class="alert alert-ok"><?= h($message) ?></div><?php endif; ?>
  <?php if (!empty($erreur)): ?><div class="alert alert-bad"><?= h($erreur) ?></div><?php endif; ?>
  <form method="post" class="form-grid inscriptions-form">
    <?= csrf_field() ?>
    <label>
      <span class="inscriptions-field-label"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"></circle><path d="M2 21v-2a7 7 0 0 1 14 0v2m1-13a3 3 0 0 1 4 3m-2 5a5 5 0 0 1 3 5"></path></svg>Étudiant</span>
      <select name="matricule" required><option value="">— Choisir —</option><?php foreach ($etudiants as $e): ?><option value="<?= (int)$e['matricule'] ?>"><?= h($e['matricule'].' - '.$e['nom'].' '.$e['prenom']) ?></option><?php endforeach; ?></select>
    </label>
    <label>
      <span class="inscriptions-field-label"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18m-14 4h3m-3 3h7"></path></svg>Année académique</span>
      <input name="annee_academique" placeholder="2026-2027" required>
    </label>
    <label>
      <span class="inscriptions-field-label"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="m7 12 3 3 7-7"></path></svg>Statut</span>
      <select name="statut" id="inscription-status" class="status-en_attente"><option value="en_attente">En attente</option><option value="validee">Validée</option><option value="refusee">Refusée</option></select>
    </label>
    <button class="btn" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h12l4 4v14H3V3h2Zm2 0v6h10V3M7 21v-8h10v8"></path></svg>Enregistrer</button>
  </form>
</section>
<script>
const inscriptionStatus = document.getElementById('inscription-status');
if (inscriptionStatus) {
  const mettreCouleurInscription = () => {
    inscriptionStatus.classList.remove('status-validee', 'status-en_attente', 'status-refusee');
    inscriptionStatus.classList.add('status-' + inscriptionStatus.value);
  };
  inscriptionStatus.addEventListener('change', mettreCouleurInscription);
  mettreCouleurInscription();
}
</script>
<?php require '../includes/footer.php'; ?>
