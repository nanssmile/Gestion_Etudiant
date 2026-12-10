<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$st = $pdo->prepare('SELECT e.*, d.nom AS departement, p.nom AS parcours
    FROM etudiants e
    JOIN departements d ON d.id = e.departement_id
    JOIN parcours p ON p.id = e.parcours_id
    WHERE e.id = ? AND e.deleted_at IS NULL');
$st->execute([(int) ($_GET['id'] ?? 0)]);
$e = $st->fetch();
if (!$e) { header('Location: liste.php'); exit; }

$stStatut = $pdo->prepare('SELECT statut
    FROM inscriptions
    WHERE student_id = ?
    ORDER BY annee_academique DESC, id DESC
    LIMIT 1');
$stStatut->execute([$e['matricule']]);
$statutInscription = (string) ($stStatut->fetchColumn() ?: 'en_attente');
$libellesStatut = [
    'validee' => 'Validée',
    'refusee' => 'Refusée',
    'en_attente' => 'En attente',
];
$statutAffiche = $libellesStatut[$statutInscription] ?? 'En attente';

$titre = 'Détails Étudiant Inscrit';
require '../includes/header.php';
?>
<section class="student-detail-card">
  <header class="student-detail-title">
    <span class="student-detail-title-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"></circle><path d="M2 21v-2a7 7 0 0 1 14 0v2M16 5a4 4 0 0 1 4 4m-1 4a5 5 0 0 1 3 5"></path></svg>
    </span>
    <h1>Détails Étudiant Inscrit</h1>
  </header>

  <div class="student-detail-body">
    <div class="student-detail-profile">
      <div class="student-detail-avatar">
        <?php if ($e['photo']): ?>
          <img src="../uploads/<?= h($e['photo']) ?>" alt="Photo de <?= h($e['nom'] . ' ' . $e['prenom']) ?>">
        <?php else: ?>
          <svg viewBox="0 0 160 160" aria-hidden="true">
            <circle cx="80" cy="55" r="32"></circle>
            <path d="M27 143c4-40 24-61 53-61s49 21 53 61"></path>
          </svg>
        <?php endif; ?>
      </div>
      <h2><?= h($e['nom'] . ' ' . $e['prenom']) ?></h2>
      <div class="student-detail-badges">
        <span class="student-detail-matricule">Matricule : <?= h($e['matricule']) ?></span>
        <span class="student-detail-status status-<?= h($statutInscription) ?>">Statut : <?= h($statutAffiche) ?></span>
      </div>
    </div>

    <div class="student-detail-grid">
      <article class="student-detail-section">
        <h3>
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="4"></circle><path d="M4 21v-2a8 8 0 0 1 16 0v2"></path></svg>
          Informations personnelles
        </h3>
        <dl>
          <div><dt>Date de naissance</dt><dd><?= h(date('d/m/Y', strtotime($e['date_naissance']))); ?></dd></div>
          <div><dt>Sexe</dt><dd><?= $e['sexe'] === 'M' ? 'Masculin' : 'Féminin' ?></dd></div>
          <div><dt>Nationalité</dt><dd><?= h($e['nationalite'] ?: '—') ?></dd></div>
        </dl>
      </article>

      <article class="student-detail-section">
        <h3>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m2 8 10-5 10 5-10 5L2 8Zm4 3v6c3 3 9 3 12 0v-6M22 8v8"></path></svg>
          Informations académiques
        </h3>
        <dl>
          <div><dt>Parcours</dt><dd><?= h($e['parcours']) ?></dd></div>
          <div><dt>Niveau</dt><dd><?= h($e['niveau']) ?></dd></div>
          <div><dt>Année universitaire</dt><dd><?= h($e['annee_univ']) ?></dd></div>
        </dl>
      </article>

      <article class="student-detail-section">
        <h3>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-7 8-12a8 8 0 1 0-16 0c0 5 8 12 8 12Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg>
          Coordonnées
        </h3>
        <dl>
          <div><dt>Téléphone</dt><dd><?= h($e['telephone'] ?: '—') ?></dd></div>
          <div><dt>E-mail</dt><dd><?= h($e['email'] ?: '—') ?></dd></div>
          <div><dt>Adresse</dt><dd><?= h($e['adresse'] ?: '—') ?></dd></div>
          <div><dt>Ville</dt><dd><?= h($e['ville'] ?: '—') ?></dd></div>
        </dl>
      </article>

      <article class="student-detail-section">
        <h3>
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v6M12 7v.01"></path></svg>
          Autres Informations
        </h3>
        <dl>
          <div><dt>Département</dt><dd><?= h($e['departement']) ?></dd></div>
          <div><dt>Centre d'intérêt</dt><dd><?= h($e['interets'] ? str_replace(',', ', ', $e['interets']) : '—') ?></dd></div>
          <div><dt>Actualité</dt><dd><?= $e['newsletter'] ? 'Oui' : 'Non' ?></dd></div>
          <div><dt>Inscrit le</dt><dd><?= h(date('d/m/Y', strtotime($e['created_at']))); ?></dd></div>
          <div><dt>Contact d'urgence</dt><dd><?= h($e['contact_urgence'] ?: '—') ?></dd></div>
        </dl>
      </article>
    </div>

    <div class="student-detail-actions">
      <a class="student-detail-edit" href="modifier.php?id=<?= (int) $e['id'] ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"></path></svg>
        Modifier
      </a>
      <a class="student-detail-back" href="liste.php">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h11"></path></svg>
        Retour
      </a>
    </div>
  </div>
</section>
<?php require '../includes/footer.php'; ?>
