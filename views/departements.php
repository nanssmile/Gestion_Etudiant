<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $section = $_POST['section'] ?? 'departement';
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $nom = trim($_POST['nom'] ?? '');
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $prefixe = (int) ($_POST['prefixe'] ?? 0);
    $departement_id = (int) ($_POST['departement_id'] ?? 0);
    try {
        if ($section === 'departement' && $action === 'create') {
            $pdo->prepare('INSERT INTO departements (nom, code, prefixe) VALUES (?, ?, ?)')->execute([$nom, $code, $prefixe]);
        } elseif ($section === 'departement' && $action === 'update' && $id) {
            $pdo->prepare('UPDATE departements SET nom=?, code=?, prefixe=? WHERE id=?')->execute([$nom, $code, $prefixe, $id]);
        } elseif ($section === 'departement' && $action === 'delete' && $id) {
            $check = $pdo->prepare('SELECT COUNT(*) FROM etudiants WHERE departement_id=? AND deleted_at IS NULL');
            $check->execute([$id]);
            if ((int) $check->fetchColumn() === 0) {
                $pdo->prepare('DELETE FROM departements WHERE id=?')->execute([$id]);
            }
        } elseif ($section === 'parcours' && $action === 'create' && $nom !== '' && $departement_id) {
            $pdo->prepare('INSERT INTO parcours (nom, departement_id) VALUES (?, ?)')->execute([$nom, $departement_id]);
        } elseif ($section === 'parcours' && $action === 'update' && $id && $nom !== '' && $departement_id) {
            $pdo->prepare('UPDATE parcours SET nom=?, departement_id=? WHERE id=?')->execute([$nom, $departement_id, $id]);
        } elseif ($section === 'parcours' && $action === 'delete' && $id) {
            $check = $pdo->prepare('SELECT COUNT(*) FROM etudiants WHERE parcours_id=? AND deleted_at IS NULL');
            $check->execute([$id]);
            if ((int) $check->fetchColumn() === 0) {
                $pdo->prepare('DELETE FROM parcours WHERE id=?')->execute([$id]);
            } else {
                $erreur = 'Ce parcours contient des étudiants et ne peut pas être supprimé.';
            }
        }
    } catch (PDOException $e) {
        $erreur = 'Impossible d’enregistrer ce département.';
    }
    $ancre = $section === 'parcours' ? '#parcours' : '';
    header('Location: departements.php' . $ancre);
    exit;
}

$departements = $pdo->query('SELECT d.*, COUNT(DISTINCT p.id) AS nb_parcours, COUNT(DISTINCT e.id) AS nb_etudiants
    FROM departements d
    LEFT JOIN parcours p ON p.departement_id=d.id
    LEFT JOIN etudiants e ON e.departement_id=d.id AND e.deleted_at IS NULL
    GROUP BY d.id ORDER BY d.nom')->fetchAll();
$parcours = $pdo->query('SELECT p.*, d.nom AS departement
    FROM parcours p
    JOIN departements d ON d.id=p.departement_id
    ORDER BY d.nom, p.nom')->fetchAll();
$titre = 'Départements';
require '../includes/header.php';
?>
<div class="card department-create-card">
  <div class="department-card-heading">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5a2 2 0 0 1 2-2h6l2 2h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5Z"/></svg>
    <h2>Départements</h2>
  </div>
  <?php if (!empty($erreur)): ?><div class="alert alert-bad"><?= h($erreur) ?></div><?php endif; ?>
  <form method="post" class="form-grid department-form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <label>Nom *<input name="nom" placeholder="Entrez le nom..." required></label>
    <label>Code *<input name="code" maxlength="10" placeholder="Entrez le code..." required></label>
    <label>Préfixe <input type="number" name="prefixe" min="10" max="99" placeholder="Ex: 40" required></label>
    <button class="btn">Ajouter</button>
  </form>
</div>
<div class="card table-wrap department-table-card">
  <table class="liste department-table"><tr><th>Nom</th><th>Code</th><th>Préfixe</th><th>Plage</th><th>Parcours</th><th>Étudiants</th><th>Actions</th></tr>
  <?php foreach ($departements as $d): ?>
  <tr>
    <td><?= h($d['nom']) ?></td><td><?= h($d['code']) ?></td><td><?= h($d['prefixe']) ?></td>
    <td><?= (int)$d['prefixe'] ?>000-<?= (int)$d['prefixe'] ?>999</td>
    <td><?= (int)$d['nb_parcours'] ?></td><td><?= (int)$d['nb_etudiants'] ?></td>
    <td>
      <div class="department-row-actions">
        <button class="btn btn-sm department-edit-button" type="button" onclick="afficherModificationDepartement(<?= (int) $d['id'] ?>)">Modifier</button>
        <button class="btn btn-sm btn-sec" type="button" onclick="afficherParcours()">Parcours</button>
        <form method="post" style="display:inline">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
          <button class="btn btn-sm btn-bad" type="button" onclick="if(confirm('Supprimer ce département ?')) this.form.submit()">Supprimer</button>
        </form>
      </div>
    </td>
  </tr>
  <tr id="modifier-departement-<?= (int) $d['id'] ?>" class="department-edit-row" hidden>
    <td colspan="7">
      <form method="post" class="department-update-form">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="departement">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
        <label>Nom du département
          <input name="nom" value="<?= h($d['nom']) ?>" required>
        </label>
        <label>Code
          <input name="code" maxlength="10" value="<?= h($d['code']) ?>" required>
        </label>
        <label>Préfixe
          <input type="number" name="prefixe" min="10" max="99" value="<?= (int) $d['prefixe'] ?>" required>
        </label>
        <button class="btn btn-sm department-save-button" type="submit">Enregistrer</button>
        <button class="btn btn-sm department-cancel-button" type="button" onclick="fermerModificationDepartement(<?= (int) $d['id'] ?>)">Annuler</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  </table>
</div>
<section id="parcours" class="department-parcours-section" style="display:none">
  <div class="card department-create-card">
    <div class="department-card-heading">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5a2 2 0 0 1 2-2h6l2 2h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5Z"/></svg>
      <h2>Parcours</h2>
    </div>
    <form method="post" class="form-grid department-form">
      <?= csrf_field() ?>
      <input type="hidden" name="section" value="parcours">
      <input type="hidden" name="action" value="create">
      <label>Nom *<input name="nom" required></label>
      <label>Département *
        <select name="departement_id" required>
          <?php foreach ($departements as $d): ?>
            <option value="<?= (int)$d['id'] ?>"><?= h($d['nom']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn">Ajouter</button>
    </form>
  </div>
  <div class="card table-wrap department-table-card">
    <table class="liste department-table">
      <tr><th>Nom</th><th>Département</th><th>Actions</th></tr>
      <?php foreach ($parcours as $p): ?>
        <tr>
          <td><?= h($p['nom']) ?></td>
          <td><?= h($p['departement']) ?></td>
          <td>
            <div class="department-parcours-actions">
              <button class="btn btn-sm department-edit-button" type="button" onclick="afficherModificationParcours(<?= (int) $p['id'] ?>)">Modifier</button>
              <form method="post" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="parcours">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <button class="btn btn-sm btn-bad" type="button" onclick="if(confirm('Supprimer ce parcours ?')) this.form.submit()">Supprimer</button>
              </form>
            </div>
          </td>
        </tr>
        <tr id="modifier-parcours-<?= (int) $p['id'] ?>" class="department-parcours-edit-row" hidden>
          <td colspan="3">
            <form method="post" class="department-parcours-update-form">
              <?= csrf_field() ?>
              <input type="hidden" name="section" value="parcours">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <label>Nom du parcours
                <input name="nom" value="<?= h($p['nom']) ?>" required>
              </label>
              <label>Département
                <select name="departement_id" required>
                  <?php foreach ($departements as $d): ?>
                    <option value="<?= (int) $d['id'] ?>"<?= (int) $d['id'] === (int) $p['departement_id'] ? ' selected' : '' ?>><?= h($d['nom']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <button class="btn btn-sm department-save-button" type="submit">Enregistrer</button>
              <button class="btn btn-sm department-cancel-button" type="button" onclick="fermerModificationParcours(<?= (int) $p['id'] ?>)">Annuler</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</section>
<script>
function afficherParcours() {
  const section = document.getElementById('parcours');
  section.style.display = 'block';
  section.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
function afficherModificationDepartement(id) {
  const ligne = document.getElementById('modifier-departement-' + id);
  ligne.hidden = !ligne.hidden;
  if (!ligne.hidden) ligne.querySelector('input[name="nom"]').focus();
}
function fermerModificationDepartement(id) {
  document.getElementById('modifier-departement-' + id).hidden = true;
}
function afficherModificationParcours(id) {
  afficherParcours();
  const ligne = document.getElementById('modifier-parcours-' + id);
  ligne.hidden = !ligne.hidden;
  if (!ligne.hidden) ligne.querySelector('input[name="nom"]').focus();
}
function fermerModificationParcours(id) {
  document.getElementById('modifier-parcours-' + id).hidden = true;
}
if (window.location.hash === '#parcours') afficherParcours();
</script>
<?php require '../includes/footer.php'; ?>
