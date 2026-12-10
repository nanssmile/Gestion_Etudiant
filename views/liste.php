<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$q = trim($_GET['q'] ?? '');
$niveauxDisponibles = ['L1', 'L2', 'L3', 'M1', 'M2'];
$statutsDisponibles = ['validee', 'refusee', 'en_attente'];
$niveau = $_GET['niveau'] ?? '';
$statut = $_GET['statut'] ?? '';
if (!in_array($niveau, $niveauxDisponibles, true)) $niveau = '';
if (!in_array($statut, $statutsDisponibles, true)) $statut = '';
$jointures = '
    FROM etudiants e
    JOIN departements d ON d.id = e.departement_id
    JOIN parcours     p ON p.id = e.parcours_id
    LEFT JOIN inscriptions i ON i.id = (
        SELECT i2.id
        FROM inscriptions i2
        WHERE i2.student_id = e.matricule
        ORDER BY i2.annee_academique DESC, i2.id DESC
        LIMIT 1
    )';
$conditions = ['e.deleted_at IS NULL'];
$parametres = [];
if ($q !== '') {
    $terme = '%' . $q . '%';
    $conditions[] = '(e.nom LIKE :q
        OR e.prenom LIKE :q
        OR CONCAT(e.nom, " ", e.prenom) LIKE :q
        OR CONCAT(e.prenom, " ", e.nom) LIKE :q
        OR e.email LIKE :q
        OR e.ville LIKE :q
        OR CAST(e.matricule AS CHAR) LIKE :q
        OR d.nom LIKE :q
        OR p.nom LIKE :q)';
    $parametres['q'] = $terme;
}
if ($niveau !== '') {
    $conditions[] = 'e.niveau = :niveau';
    $parametres['niveau'] = $niveau;
}
if ($statut !== '') {
    $conditions[] = 'COALESCE(i.statut, "en_attente") = :statut';
    $parametres['statut'] = $statut;
}
$where = ' WHERE ' . implode(' AND ', $conditions);
$statistiques = $pdo->query('SELECT COUNT(*) AS etudiants, COUNT(DISTINCT niveau) AS niveaux
    FROM etudiants WHERE deleted_at IS NULL')->fetch();
$nombreParcours = (int) $pdo->query('SELECT COUNT(*) FROM parcours')->fetchColumn();
$stCompte = $pdo->prepare('SELECT COUNT(*)' . $jointures . $where);
$stCompte->execute($parametres);
$compteFiltres = (int) $stCompte->fetchColumn();
$sql = 'SELECT e.*, d.nom AS departement, p.nom AS parcours,
               COALESCE(i.statut, "en_attente") AS statut_inscription'
    . $jointures . $where . ' ORDER BY e.id DESC';
$st = $pdo->prepare($sql);
$st->execute($parametres);
$etudiants = $st->fetchAll();

$parametresExport = array_filter([
    'q' => $q,
    'niveau' => $niveau,
    'statut' => $statut,
], static fn ($valeur) => $valeur !== '');
$urlExportCsv = 'liste.php?' . http_build_query($parametresExport + ['export' => 'csv']);

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="etudiants-' . date('Y-m-d') . '.csv"');
    header('X-Content-Type-Options: nosniff');

    $sortie = fopen('php://output', 'w');
    if ($sortie === false) {
        throw new RuntimeException('Impossible de générer le fichier CSV.');
    }

    fwrite($sortie, "\xEF\xBB\xBF");
    fputcsv($sortie, ['Matricule', 'Nom', 'Prénom', 'Département', 'Parcours', 'Niveau', 'Statut'], ';', '"', '');
    foreach ($etudiants as $etudiant) {
        $ligne = [
            $etudiant['matricule'],
            $etudiant['nom'],
            $etudiant['prenom'],
            $etudiant['departement'],
            $etudiant['parcours'],
            $etudiant['niveau'],
            match ($etudiant['statut_inscription']) {
                'validee' => 'Validée',
                'refusee' => 'Refusée',
                default => 'En attente',
            },
        ];
        $ligne = array_map(static function ($valeur): string {
            $valeur = (string) $valeur;
            return preg_match('/^[\x00-\x20]*[=+\-@]/', $valeur) === 1 ? "'" . $valeur : $valeur;
        }, $ligne);
        fputcsv($sortie, $ligne, ';', '"', '');
    }
    fclose($sortie);
    exit;
}

$titre = 'Liste des étudiants';
require '../includes/header.php';
?>
<?php if (isset($_GET['ok'])): ?><div class="alert alert-ok">Étudiant inscrit avec succès.</div><?php endif; ?>
<?php if (isset($_GET['modifie'])): ?><div class="alert alert-ok">Étudiant modifié avec succès.</div><?php endif; ?>
<?php if (isset($_GET['supprime'])): ?><div class="alert alert-ok">Étudiant déplacé dans la corbeille.</div><?php endif; ?>

<section class="students-welcome-banner" aria-labelledby="students-welcome-title">
  <svg class="students-welcome-icon" viewBox="0 0 48 48" aria-hidden="true">
    <circle cx="17" cy="16" r="8"></circle>
    <circle cx="33" cy="18" r="6"></circle>
    <path d="M2 42c0-9 6-14 15-14s15 5 15 14M29 30c8-1 15 3 17 10"></path>
  </svg>
  <div>
    <h1 id="students-welcome-title">Bienvenue&nbsp;!</h1>
    <p>Gérez facilement la liste des étudiants</p>
  </div>
</section>
<section class="students-metrics" aria-label="Résumé">
  <article class="students-metric-card metric-students">
    <span class="students-metric-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2m1-13a3 3 0 0 1 4 3m-2 5a5 5 0 0 1 3 5"/></svg></span>
    <span class="students-metric-label">Liste des étudiants</span>
    <strong><?= (int) $statistiques['etudiants'] ?></strong>
  </article>
  <article class="students-metric-card metric-levels">
    <span class="students-metric-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m2 8 10-5 10 5-10 5L2 8Zm4 2v5c3 3 9 3 12 0v-5M22 8v7"/></svg></span>
    <span class="students-metric-label">Niveaux</span>
    <strong><?= (int) $statistiques['niveaux'] ?></strong>
  </article>
  <article class="students-metric-card metric-programs">
    <span class="students-metric-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4c4-1 7 0 8 2 1-2 4-3 8-2v15c-4-1-7 0-8 2-1-2-4-3-8-2V4Zm8 2v15"/></svg></span>
    <span class="students-metric-label">Parcours</span>
    <strong><?= $nombreParcours ?></strong>
  </article>
  <a class="students-metric-card metric-quick-action" href="ajouter.php">
    <span class="students-metric-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 17 9 11l4 4 8-9M15 6h6v6"/></svg></span>
    <span class="students-metric-label">Actions rapides</span>
    <small>Ajouter un étudiant</small>
    <span class="students-quick-arrow" aria-hidden="true">›</span>
  </a>
</section>
<section class="students-content-card card">
  <div class="students-list-heading">
    <h2>Liste des étudiants</h2>
    <span class="students-count"><?= $compteFiltres ?></span>
  </div>
  <form method="get" class="students-search">
    <div class="students-filter-controls">
      <details class="students-filter"<?= $niveau !== '' || $statut !== '' ? ' open' : '' ?>>
        <summary>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18l-7 8v6l-4 2v-8L3 5Z"/></svg>
          Filtrer
        </summary>
        <div class="students-filter-panel">
          <label>Niveau
            <select name="niveau">
              <option value="">Tous</option>
              <?php foreach ($niveauxDisponibles as $optionNiveau): ?>
                <option value="<?= h($optionNiveau) ?>"<?= $niveau === $optionNiveau ? ' selected' : '' ?>><?= h($optionNiveau) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Statut
            <select name="statut" id="status-filter" class="students-status-select<?= $statut !== '' ? ' status-' . h($statut) : '' ?>">
              <option value="">Tous</option>
              <option value="validee"<?= $statut === 'validee' ? ' selected' : '' ?>>Validée</option>
              <option value="refusee"<?= $statut === 'refusee' ? ' selected' : '' ?>>Refusée</option>
              <option value="en_attente"<?= $statut === 'en_attente' ? ' selected' : '' ?>>En attente</option>
            </select>
          </label>
          <button class="btn" type="submit">Appliquer</button>
        </div>
      </details>
      <a class="students-export" href="<?= h($urlExportCsv) ?>" aria-label="Exporter la liste des étudiants en CSV">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M4 17v4h16v-4"></path></svg>
        Exporter en CSV
      </a>
    </div>
  </form>
  <div class="table-wrap students-table-wrap">
  <table class="liste students-table">
    <tr><th></th><th>Matricule</th><th>Nom</th><th>Prénom</th><th>Département</th><th>Parcours</th><th>Niveau</th><th>Statut</th><th>Actions</th></tr>
    <?php foreach ($etudiants as $e): ?>
    <tr>
      <td><img class="students-avatar" src="<?= $e['photo'] ? '../uploads/' . h($e['photo']) : '../assets/avatar.svg' ?>" alt=""></td>
      <td data-label="Matricule"><?= h($e['matricule']) ?></td>
      <td data-label="Nom"><a href="detail.php?id=<?= (int) $e['id'] ?>"><?= h($e['nom']) ?></a></td>
      <td data-label="Prénom"><?= h($e['prenom']) ?></td>
      <td data-label="Département"><?= h($e['departement']) ?></td>
      <td data-label="Parcours"><?= h($e['parcours']) ?></td>
      <td data-label="Niveau"><?= h($e['niveau']) ?></td>
      <td data-label="Statut"><span class="students-status status-<?= h($e['statut_inscription']) ?>">
        <?php if ($e['statut_inscription'] === 'validee'): ?><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m3 8 3 3 7-7"></path></svg><?php endif; ?>
        <?php if ($e['statut_inscription'] === 'refusee'): ?><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4 4 8 8m0-8-8 8"></path></svg><?php endif; ?>
        <?php if ($e['statut_inscription'] !== 'validee' && $e['statut_inscription'] !== 'refusee'): ?><svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="6"></circle><path d="M8 4.5V8l2.5 1.5"></path></svg><?php endif; ?>
        <?= h(match ($e['statut_inscription']) {
          'validee' => 'Validée',
          'refusee' => 'Refusée',
          default => 'En attente',
        }) ?>
      </span></td>
      <td data-label="Actions" class="actions students-actions">
        <div class="students-action-group">
          <a class="btn btn-sm students-edit" href="modifier.php?id=<?= (int) $e['id'] ?>" title="Modifier" aria-label="Modifier <?= h($e['nom'] . ' ' . $e['prenom']) ?>"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m3 11-.7 3.7L6 14l7.8-7.8-3-3L3 11ZM9.7 4.3l3 3"></path></svg>Modifier</a>
          <a class="btn btn-sm btn-sec students-detail" href="detail.php?id=<?= (int) $e['id'] ?>" title="Voir le détail" aria-label="Voir le détail de <?= h($e['nom'] . ' ' . $e['prenom']) ?>"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M1 8s2.5-4 7-4 7 4 7 4-2.5 4-7 4-7-4-7-4Z"></path><circle cx="8" cy="8" r="1.8"></circle></svg>Détail</a>
          <form id="del<?= (int) $e['id'] ?>" method="post" action="supprimer.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
            <button type="button" class="btn btn-sm btn-bad students-delete" title="Supprimer" aria-label="Supprimer <?= h($e['nom'] . ' ' . $e['prenom']) ?>" onclick="confirmerSuppression(<?= (int) $e['id'] ?>)"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2 4h12M6 4V2h4v2m-7 0 1 10h8l1-10M6.5 7v4m3-4v4"></path></svg>Supprimer</button>
          </form>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$etudiants): ?><tr><td colspan="9" class="muted">Aucun étudiant.</td></tr><?php endif; ?>
  </table>
  </div>
</section>
<script>
function confirmerSuppression(id) {
  Swal.fire({title:'Êtes-vous sûr ?', text:'L’étudiant sera déplacé dans la corbeille.', icon:'warning',
             showCancelButton:true, confirmButtonText:'Oui, déplacer', cancelButtonText:'Annuler'})
      .then(r => { if (r.isConfirmed) document.getElementById('del' + id).submit(); });
}

const statusFilter = document.getElementById('status-filter');
if (statusFilter) {
  const mettreCouleurStatut = () => {
    statusFilter.classList.remove('status-validee', 'status-en_attente', 'status-refusee');
    if (statusFilter.value) statusFilter.classList.add('status-' + statusFilter.value);
  };
  statusFilter.addEventListener('change', mettreCouleurStatut);
  mettreCouleurStatut();
}
</script>
<footer class="students-footer">
  <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m2 8 10-5 10 5-10 5L2 8Zm4 2v5c3 3 9 3 12 0v-5M22 8v7"/></svg> Gestion Étudiants</span>
  <span>© <?= date('Y') ?> · Tous droits réservés</span>
</footer>
<?php require '../includes/footer.php'; ?>
