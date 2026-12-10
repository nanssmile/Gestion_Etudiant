<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

$etudiants = $pdo->query('
    SELECT e.*, d.nom AS departement, p.nom AS parcours
    FROM etudiants e
    JOIN departements d ON d.id = e.departement_id
    JOIN parcours     p ON p.id = e.parcours_id
    WHERE e.deleted_at IS NOT NULL
    ORDER BY e.deleted_at DESC')->fetchAll();

$titre = 'Corbeille des étudiants';
require '../includes/header.php';
?>
<div class="trash-page-content">
  <header class="trash-heading">
    <span class="trash-heading-icon" aria-hidden="true">
      <svg viewBox="0 0 32 32"><path d="M5 8h22M12 8V5h8v3m-16 0 2 20h20l2-20M13 13v10m6-10v10"></path></svg>
    </span>
    <div>
      <h1><span>Corbeille</span> <strong>des étudiants</strong></h1>

    </div>
  </header>
  <?php if (isset($_GET['restaure'])): ?><div class="alert alert-ok">Étudiant restauré.</div><?php endif; ?>
  <?php if (isset($_GET['supprime'])): ?><div class="alert alert-ok">Étudiant supprimé définitivement.</div><?php endif; ?>
  <?php if (isset($_GET['vide'])): ?><div class="alert alert-ok">La corbeille a été vidée.</div><?php endif; ?>

  <section class="trash-summary" aria-label="Nombre d'étudiants dans la corbeille">
    <p><strong><?= count($etudiants) ?></strong> étudiant<?= count($etudiants) === 1 ? '' : 's' ?> dans la corbeille</p>
  </section>

  <?php if ($etudiants): ?>
    <form id="vider-corbeille" class="trash-empty-form" method="post" action="vider_corbeille.php">
      <?= csrf_field() ?>
      <button type="button" class="btn trash-empty-button" onclick="confirmerVidage()">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V3h8v3m-11 0 1 15h12l1-15"></path></svg>
        Vider la corbeille
      </button>
    </form>
  <?php endif; ?>
  <div class="card trash-table-card">
    <div class="table-wrap">
      <table class="liste trash-table">
        <thead><tr>
          <th><svg class="trash-table-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>Matricule</th>
          <th><svg class="trash-table-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>Nom</th>
          <th><svg class="trash-table-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21V5l9-3 9 3v16M7 8h2m6 0h2M7 12h2m6 0h2M10 21v-3h4v3"></path></svg>Département</th>
          <th><svg class="trash-table-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A3.5 3.5 0 0 1 7.5 2H20v17H7.5A3.5 3.5 0 0 0 4 22zM4 5.5v16.5"></path></svg>Parcours</th>
          <th><svg class="trash-table-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18M6 17v-6m6 6V7m6 10V3"></path></svg>Niveau</th>
          <th><svg class="trash-table-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path></svg>Supprimé le</th>
          <th><svg class="trash-table-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.7-1.4-2.4L7.3 15a8 8 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.7-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.7 1l1.7-.7 1.4 2.4-1.4 1.1a8 8 0 0 1-.1 2z"></path></svg>Actions</th>
        </tr></thead>
        <tbody>
          <?php foreach ($etudiants as $e): ?>
          <tr>
            <td><span class="trash-student-id"><img class="trash-student-avatar" src="<?= $e['photo'] ? '../uploads/' . h($e['photo']) : '../assets/avatar.svg' ?>" alt=""><span><?= h($e['matricule']) ?></span></span></td>
            <td><?= h($e['nom'] . ' ' . $e['prenom']) ?></td>
            <td><?= h($e['departement']) ?></td>
            <td><?= h($e['parcours']) ?></td>
            <td><?= h($e['niveau']) ?></td>
            <td><?= h(date('d/m/Y H:i', strtotime($e['deleted_at']))) ?></td>
            <td class="actions">
              <form method="post" action="restaurer.php">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
                <button class="btn btn-sm trash-restore-button" type="submit">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11a8 8 0 1 1 2.3 5.7M4 5v6h6"></path></svg>
                  Restaurer
                </button>
              </form>
              <form id="del<?= (int) $e['id'] ?>" method="post" action="supprimer_definitivement.php">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $e['id'] ?>">
                <button type="button" class="btn btn-sm trash-delete-button" onclick="confirmerSuppression(<?= (int) $e['id'] ?>)">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V3h8v3m-11 0 1 15h12l1-15"></path></svg>
                  Supprimer
                </button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$etudiants): ?><tr><td colspan="7" class="trash-empty-state">La corbeille est vide.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
function confirmerSuppression(id) {
  Swal.fire({title:'Suppression définitive', text:'Cette action est irréversible et supprimera aussi la photo.', icon:'warning',
             showCancelButton:true, confirmButtonText:'Supprimer définitivement', cancelButtonText:'Annuler'})
      .then(r => { if (r.isConfirmed) document.getElementById('del' + id).submit(); });
}
function confirmerVidage() {
  Swal.fire({title:'Vider la corbeille ?', text:'Tous les étudiants de la corbeille et leurs photos seront supprimés définitivement.', icon:'warning',
             showCancelButton:true, confirmButtonText:'Vider la corbeille', cancelButtonText:'Annuler'})
      .then(r => { if (r.isConfirmed) document.getElementById('vider-corbeille').submit(); });
}
</script>
<?php require '../includes/footer.php'; ?>
