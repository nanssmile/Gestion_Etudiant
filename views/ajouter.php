<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/photo.php';
require_once '../includes/validation.php';

$departements = $pdo->query('SELECT id, nom, prefixe FROM departements ORDER BY nom')->fetchAll();
$d = etudiantVide();
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $d = lireFormulaire($_POST);
    $erreurs = validerEtudiant($pdo, $d);

    if (empty($erreurs)) {
        $photo = null;
        try {
            $photo = enregistrerPhoto($_FILES['photo'] ?? []);   // null si pas de photo
            if ($d['matricule'] === '') $d['matricule'] = genererMatricule($pdo, $d['departement_id']);

            $sql = 'INSERT INTO etudiants
                    (matricule, nom, prenom, email, telephone, date_naissance, lieu_naissance, sexe,
                     nationalite, adresse, ville, niveau, annee_univ, departement_id, parcours_id,
                     photo, contact_urgence, interets, newsletter)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
            $pdo->prepare($sql)->execute([
                $d['matricule'], $d['nom'], $d['prenom'], $d['email'], $d['telephone'] ?: null,
                $d['date_naissance'], $d['lieu_naissance'] ?: null, $d['sexe'],
                $d['nationalite'], $d['adresse'] ?: null, $d['ville'], $d['niveau'], $d['annee_univ'],
                $d['departement_id'], $d['parcours_id'], $photo, $d['contact_urgence'] ?: null,
                $d['interets'] ? implode(',', $d['interets']) : null, $d['newsletter'],
            ]);
            header('Location: liste.php?ok=1');   // Post/Redirect/Get
            exit;
        } catch (RuntimeException $e) {
            $erreurs['global'] = $e->getMessage();
        } catch (PDOException $e) {               // erreur SQL : pas de fichier orphelin
            supprimerPhoto($photo);
            $erreurs['global'] = "Erreur lors de l'enregistrement.";
        }
    }
}

$titre = 'Ajouter un étudiant';
$etudiant = null;
require '../includes/header.php';
?>
<div class="card student-create-card">
  <section class="student-create-heading" aria-labelledby="student-create-title">
    <span class="student-create-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"></circle><path d="M2 21v-2a7 7 0 0 1 14 0v2m4-11v8m-4-4h8"></path></svg>
    </span>
    <div>
      <h1 id="student-create-title">Ajouter un étudiant</h1>
      <p>Remplissez le formulaire ci-dessous pour ajouter un nouvel étudiant.</p>
    </div>
  </section>
  <?php if (isset($erreurs['global'])): ?><div class="alert alert-bad"><?= h($erreurs['global']) ?></div><?php endif; ?>
  <?php if ($erreurs && !isset($erreurs['global'])): ?><div class="alert alert-bad">Le formulaire contient des erreurs.</div><?php endif; ?>
  <?php require '../includes/form.php'; ?>
</div>
<?php require '../includes/footer.php'; ?>
