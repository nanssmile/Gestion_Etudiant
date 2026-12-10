<?php
/* Variables attendues : $pdo, $d (valeurs), $erreurs, $departements, $etudiant (null en ajout) */
$err = fn($k) => isset($erreurs[$k]) ? '<span class="err">' . h($erreurs[$k]) . '</span>' : '';
?>
<form method="post" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <fieldset class="photo-box student-photo-box">
    <legend>Photo</legend>
    <div class="student-photo-picker">
      <div class="student-photo-avatar">
        <?php if (!empty($etudiant['photo'])): ?>
          <img id="photo-actuelle" src="../uploads/<?= h($etudiant['photo']) ?>" alt="Photo actuelle">
        <?php else: ?>
          <svg id="photo-placeholder" class="student-photo-placeholder" viewBox="0 0 72 72" aria-hidden="true">
            <circle cx="36" cy="25" r="13"></circle>
            <path d="M12 66c1-16 10-25 24-25s23 9 24 25H12Z"></path>
          </svg>
        <?php endif; ?>
        <img id="apercu" class="student-photo-preview" alt="">
        <label for="student-photo" class="student-photo-action" title="Ajouter ou modifier la photo">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M4 8h3l1.5-2h7L17 8h3v11H4z"></path>
            <circle cx="12" cy="13" r="3"></circle>
            <path d="M19 2v5m-2.5-2.5h5"></path>
          </svg>
        </label>
      </div>
      <input type="hidden" name="MAX_FILE_SIZE" value="2097152">
      <input id="student-photo" class="student-photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" data-student-id="<?= (int) ($etudiant['id'] ?? 0) ?>" aria-label="Choisir une photo">
      <?php if (!empty($etudiant['photo'])): ?>
        <label class="inline"><input type="checkbox" name="retirer_photo"> Supprimer la photo actuelle</label>
        <small>Laisser vide pour conserver la photo actuelle.</small>
      <?php endif; ?>
      <?= $err('photo') ?>
      <span id="photo-status" role="status" aria-live="polite"></span>
    </div>
  </fieldset>
  <div class="form-grid">

    <label>Matricule 
      <input id="matricule-affiche" name="matricule_affiche" value="<?= $etudiant ? h($d['matricule']) : 'Généré à l\'inscription' ?>" disabled></label>

    <label>Nom *
      <input name="nom" value="<?= h($d['nom']) ?>"><?= $err('nom') ?></label>

    <label>Prénom *
      <input name="prenom" value="<?= h($d['prenom']) ?>"><?= $err('prenom') ?></label>

    <label>E-mail 
      <input type="email" name="email" value="<?= h($d['email']) ?>"><?= $err('email') ?></label>

    <label>Téléphone
      <input type="tel" name="telephone" value="<?= h($d['telephone']) ?>"><?= $err('telephone') ?></label>

    <label>Date de naissance * 
      <input type="date" name="date_naissance" max="2015-12-31" value="<?= h($d['date_naissance']) ?>"><?= $err('date_naissance') ?></label>

    <label>Lieu de naissance
      <input name="lieu_naissance" value="<?= h($d['lieu_naissance']) ?>"></label>

    <fieldset class="student-sex-field">
      <legend>Sexe </legend>
      <label class="inline"><input type="radio" name="sexe" value="M" <?= $d['sexe'] === 'M' ? 'checked' : '' ?>> Masculin</label>
      <label class="inline"><input type="radio" name="sexe" value="F" <?= $d['sexe'] === 'F' ? 'checked' : '' ?>> Féminin</label>
      <?= $err('sexe') ?>
    </fieldset>

    <label>Nationalité 
      <input name="nationalite" value="<?= h($d['nationalite']) ?>"><?= $err('nationalite') ?></label>

    <label>Adresse
      <input name="adresse" value="<?= h($d['adresse']) ?>"></label>

    <label>Ville 
      <input name="ville" value="<?= h($d['ville']) ?>"><?= $err('ville') ?></label>

    <label>Département 
      <select name="departement_id" id="dep">
        <option value="0">— Choisir —</option>
        <?php foreach ($departements as $dep): ?>
          <option value="<?= (int) $dep['id'] ?>" data-prefixe="<?= isset($dep['prefixe']) ? (int) $dep['prefixe'] : 0 ?>" <?= (int) $d['departement_id'] === (int) $dep['id'] ? 'selected' : '' ?>><?= h($dep['nom']) ?></option>
        <?php endforeach; ?>
      </select><?= $err('departement_id') ?></label>

    <label>Parcours 
      <select name="parcours_id" id="par"></select><?= $err('parcours_id') ?></label>

    <label>Niveau 
      <select name="niveau">
        <option value="">— Choisir —</option>
        <?php foreach (NIVEAUX as $n): ?>
          <option <?= $d['niveau'] === $n ? 'selected' : '' ?>><?= h($n) ?></option>
        <?php endforeach; ?>
      </select><?= $err('niveau') ?></label>

    <label>Année universitaire 
      <input name="annee_univ" placeholder="2026-2027" value="<?= h($d['annee_univ']) ?>"><?= $err('annee_univ') ?></label>

    <label>Contact d'urgence
      <input name="contact_urgence" value="<?= h($d['contact_urgence']) ?>"></label>

    <label class="inline"><input type="checkbox" name="newsletter" <?= $d['newsletter'] ? 'checked' : '' ?>> Recevoir les actualités</label>
  </div>

  <button type="submit" class="btn"><?= $etudiant ? 'Enregistrer les modifications' : "Ajouter l'étudiant" ?></button>
  <a class="btn btn-sec" href="liste.php">Annuler</a>
</form>

<script>
// Aperçu immédiat et suppression de l'ancienne photo dès le choix d'un remplacement
document.querySelector('[name=photo]').addEventListener('change', async e => {
  const input = e.target, f = input.files[0], img = document.getElementById('apercu');
  if (!f) return;

  img.src = URL.createObjectURL(f);
  img.style.display = 'block';

  const ancienne = document.getElementById('photo-actuelle');
  const placeholder = document.getElementById('photo-placeholder');
  if (ancienne) ancienne.style.display = 'none';
  if (placeholder) placeholder.style.display = 'none';
  if (!ancienne) return;

  const form = input.form;
  const submit = form.querySelector('[type=submit]');
  const status = document.getElementById('photo-status');
  const retirer = form.querySelector('[name=retirer_photo]');
  const body = new FormData();
  body.append('id', input.dataset.studentId);
  body.append('csrf', form.querySelector('[name=csrf]').value);
  input.disabled = true;
  submit.disabled = true;
  status.textContent = "Suppression de l'ancienne photo...";

  try {
    const response = await fetch('supprimer_photo.php', { method: 'POST', body });
    const result = await response.json();
    if (!response.ok || !result.success) throw new Error();
    ancienne.remove();
    if (retirer) retirer.checked = true;
    status.textContent = "L'ancienne photo a été supprimée.";
  } catch {
    input.value = '';
    img.removeAttribute('src');
    img.style.display = 'none';
    ancienne.style.display = '';
    status.textContent = "Impossible de supprimer l'ancienne photo. Rechargez la page et réessayez.";
  } finally {
    input.disabled = false;
    submit.disabled = false;
  }
});

// Parcours dépendants du département
const dep = document.getElementById('dep'), par = document.getElementById('par');
async function chargerParcours(selection = null) {
  par.innerHTML = '';
  if (!parseInt(dep.value)) { par.innerHTML = '<option value="0">— Choisir un département —</option>'; return; }
  const r = await fetch('parcours.php?departement_id=' + encodeURIComponent(dep.value));
  (await r.json()).forEach(p => {
    const o = document.createElement('option');   // textContent : pas d'injection HTML
    o.value = p.id; o.textContent = p.nom;
    if (p.id == selection) o.selected = true;
    par.appendChild(o);
  });
}
dep.addEventListener('change', () => chargerParcours());
chargerParcours(<?= (int) $d['parcours_id'] ?>);

// Apercu du changement de prefixe du matricule
if (dep) {
  const matriculeAffiche = document.getElementById('matricule-affiche');
  const matriculeInitial = matriculeAffiche ? matriculeAffiche.value : '';
  const departementInitial = <?= (int) $d['departement_id'] ?>;

  dep.addEventListener('change', () => {
    if (!matriculeAffiche) return;
    const option = dep.options[dep.selectedIndex];
    const prefixe = option ? parseInt(option.dataset.prefixe || '0', 10) : 0;
    if (<?= $etudiant ? 'true' : 'false' ?> && parseInt(dep.value, 10) !== departementInitial) {
      matriculeAffiche.value = prefixe ? prefixe + 'xxx (nouveau préfixe)' : 'Généré à l\'inscription';
    } else if (<?= $etudiant ? 'false' : 'true' ?>) {
      matriculeAffiche.value = prefixe ? 'Généré avec préfixe ' + prefixe + 'xxx' : 'Généré à l\'inscription';
    } else {
      matriculeAffiche.value = matriculeInitial;
    }
  });
}
</script>
