<?php
require_once '../includes/auth.php';
require_once '../config/database.php';
require_once '../includes/photo.php';
require_once '../includes/validation.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM etudiants WHERE id = ? AND deleted_at IS NULL');
$st->execute([$id]);
$etudiant = $st->fetch();
if (!$etudiant) { header('Location: liste.php'); exit; }

$departements = $pdo->query('SELECT id, nom, prefixe FROM departements ORDER BY nom')->fetchAll();
$d = $etudiant;
$d['interets'] = $etudiant['interets'] ? explode(',', $etudiant['interets']) : [];
foreach (['telephone', 'lieu_naissance', 'adresse', 'contact_urgence'] as $k) $d[$k] = (string) $d[$k];
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $d = lireFormulaire($_POST);
    $d['matricule'] = (int) $etudiant['matricule'];
    $erreurs = validerEtudiant($pdo, $d, $id);

    if (empty($erreurs)) {
        $ancienne = $etudiant['photo'];
        $nouvelle = null;
        try {
            // 1) enregistrer la nouvelle photo  2) mettre à jour la base  3) supprimer l'ancienne
            $nouvelle = enregistrerPhoto($_FILES['photo'] ?? []);   // null si aucun nouveau fichier
            $retirer  = isset($_POST['retirer_photo']);

            if ($nouvelle !== null) $photoFinale = $nouvelle;   // remplacement
            elseif ($retirer)       $photoFinale = null;        // suppression simple
            else                    $photoFinale = $ancienne;   // inchangée

            $pdo->beginTransaction();
            try {
                $d['matricule'] = recalculerMatriculeDepartement(
                    $pdo,
                    $id,
                    (int) $etudiant['matricule'],
                    (int) $etudiant['departement_id'],
                    $d['departement_id']
                );

                $pdo->prepare('UPDATE etudiants SET matricule=?, nom=?, prenom=?, email=?, telephone=?,
                        date_naissance=?, lieu_naissance=?, sexe=?, nationalite=?, adresse=?, ville=?,
                        niveau=?, annee_univ=?, departement_id=?, parcours_id=?, photo=?,
                        contact_urgence=?, interets=?, newsletter=? WHERE id=?')
                    ->execute([
                        $d['matricule'], $d['nom'], $d['prenom'], $d['email'], $d['telephone'] ?: null,
                        $d['date_naissance'], $d['lieu_naissance'] ?: null, $d['sexe'], $d['nationalite'],
                        $d['adresse'] ?: null, $d['ville'], $d['niveau'], $d['annee_univ'],
                        $d['departement_id'], $d['parcours_id'], $photoFinale, $d['contact_urgence'] ?: null,
                        $d['interets'] ? implode(',', $d['interets']) : null, $d['newsletter'], $id,
                    ]);
                $pdo->commit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $e;
            }

            if ($photoFinale !== $ancienne) supprimerPhoto($ancienne);   // l'ancienne n'est plus utile

            header('Location: liste.php?modifie=1');
            exit;
        } catch (RuntimeException $e) {
            if (in_array($e->getMessage(), [
                'Département introuvable.',
                'Ce département a atteint sa capacité de matricules.',
                'Le matricule existant est hors de la plage du département.',
            ], true)) {
                $erreurs['global'] = $e->getMessage();
            } else {
                $erreurs['photo'] = $e->getMessage();
            }
        } catch (PDOException $e) {
            supprimerPhoto($nouvelle);                       // annuler le nouvel upload
            $erreurs['global'] = 'Erreur lors de la modification.';
        }
    }
}

$titre = 'Modifier un étudiant';
require '../includes/header.php';
?>
<div class="card">
  <h1>Modifier : <?= h($etudiant['nom'] . ' ' . $etudiant['prenom']) ?></h1>
  <?php if (isset($erreurs['global'])): ?><div class="alert alert-bad"><?= h($erreurs['global']) ?></div><?php endif; ?>
  <?php if ($erreurs && !isset($erreurs['global'])): ?><div class="alert alert-bad">Le formulaire contient des erreurs.</div><?php endif; ?>
  <?php require '../includes/form.php'; ?>
</div>
<?php require '../includes/footer.php'; ?>
