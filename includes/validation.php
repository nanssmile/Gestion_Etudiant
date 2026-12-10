<?php
const NIVEAUX  = ['L1', 'L2', 'L3', 'M1', 'M2'];
const INTERETS = ['Sport', 'Musique', 'Lecture', 'Informatique', 'Voyage', 'Art'];

/** Valeurs par défaut d'un formulaire vide. */
function etudiantVide(): array
{
    return [
        'matricule' => '', 'nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '',
        'date_naissance' => '', 'lieu_naissance' => '', 'sexe' => '', 'nationalite' => 'Malagasy',
        'adresse' => '', 'ville' => '', 'niveau' => '', 'annee_univ' => '',
        'departement_id' => 0, 'parcours_id' => 0, 'contact_urgence' => '',
        'interets' => [], 'newsletter' => 0,
    ];
}

/** Nettoie $_POST : retourne un tableau de valeurs propres. */
function lireFormulaire(array $p): array
{
    $t = fn($k) => trim((string) ($p[$k] ?? ''));
    return [
        'matricule'       => strtoupper($t('matricule')),
        'nom'             => $t('nom'),
        'prenom'          => $t('prenom'),
        'email'           => $t('email'),
        'telephone'       => preg_replace('/[\s.\-]/', '', $t('telephone')),
        'date_naissance'  => $t('date_naissance'),
        'lieu_naissance'  => $t('lieu_naissance'),
        'sexe'            => $t('sexe'),
        'nationalite'     => $t('nationalite'),
        'adresse'         => $t('adresse'),
        'ville'           => $t('ville'),
        'niveau'          => $t('niveau'),
        'annee_univ'      => $t('annee_univ'),
        'departement_id'  => (int) ($p['departement_id'] ?? 0),
        'parcours_id'     => (int) ($p['parcours_id'] ?? 0),
        'contact_urgence' => $t('contact_urgence'),
        'interets'        => array_values(array_intersect(INTERETS, (array) ($p['interets'] ?? []))),
        'newsletter'      => isset($p['newsletter']) ? 1 : 0,
    ];
}

/** Retourne le tableau $erreurs (vide si tout est valide). $idExclu = étudiant en cours de modification. */
function validerEtudiant(PDO $pdo, array $d, ?int $idExclu = null): array
{
    $e = [];
    $exclu = $idExclu ?? 0;

    // Le matricule est toujours attribué par le serveur.

    if ($d['nom'] === '' || mb_strlen($d['nom']) > 80)       $e['nom']    = 'Nom obligatoire (80 caractères max).';
    if ($d['prenom'] === '' || mb_strlen($d['prenom']) > 80) $e['prenom'] = 'Prénom obligatoire (80 caractères max).';

    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 150) {
        $e['email'] = 'Adresse e-mail invalide.';
    } else {
        $st = $pdo->prepare('SELECT COUNT(*) FROM etudiants WHERE email = ? AND id <> ?');
        $st->execute([$d['email'], $exclu]);
        if ($st->fetchColumn()) $e['email'] = 'Cet e-mail est déjà utilisé.';
    }

    if ($d['telephone'] !== '' && !preg_match('/^\+?\d{8,15}$/', $d['telephone'])) {
        $e['telephone'] = 'Téléphone : 8 à 15 chiffres.';
    }

    $dn = DateTime::createFromFormat('Y-m-d', $d['date_naissance']);
    if (!$dn || $dn->format('Y-m-d') !== $d['date_naissance']) {
        $e['date_naissance'] = 'Date de naissance invalide.';
    } elseif ($dn > new DateTime('today')) {
        $e['date_naissance'] = 'La date ne peut pas être dans le futur.';
    } elseif ($dn > new DateTime('2015-12-31')) {
        $e['date_naissance'] = 'La date doit être au plus tard le 31/12/2015.';
    }

    if (!in_array($d['sexe'], ['M', 'F'], true)) $e['sexe'] = 'Choisissez M ou F.';
    if ($d['nationalite'] === '')                $e['nationalite'] = 'Nationalité obligatoire.';
    if ($d['ville'] === '')                      $e['ville'] = 'Ville obligatoire.';
    if (!in_array($d['niveau'], NIVEAUX, true))  $e['niveau'] = 'Niveau invalide.';

    if (!preg_match('/^(\d{4})-(\d{4})$/', $d['annee_univ'], $m) || (int) $m[2] !== (int) $m[1] + 1) {
        $e['annee_univ'] = 'Format attendu : 2026-2027.';
    }

    // Département existant
    $st = $pdo->prepare('SELECT COUNT(*) FROM departements WHERE id = ?');
    $st->execute([$d['departement_id']]);
    if (!$st->fetchColumn()) {
        $e['departement_id'] = 'Département invalide.';
    } else {
        // Cohérence parcours / département (le JavaScript ne suffit jamais)
        $st = $pdo->prepare('SELECT COUNT(*) FROM parcours WHERE id = ? AND departement_id = ?');
        $st->execute([$d['parcours_id'], $d['departement_id']]);
        if (!$st->fetchColumn()) $e['parcours_id'] = 'Parcours invalide pour ce département.';
    }

    return $e;
}

/** Génère un matricule numérique de 5 chiffres : préfixe département + numéro d'ordre. */
function genererMatricule(PDO $pdo, int $departementId): int
{
    $st = $pdo->prepare('SELECT prefixe FROM departements WHERE id = ?');
    $st->execute([$departementId]);
    $prefixe = $st->fetchColumn();
    if ($prefixe === false) throw new RuntimeException('Département introuvable.');

    $debut = ((int) $prefixe) * 1000;
    $fin = $debut + 999;

    $st = $pdo->prepare('SELECT MAX(matricule) FROM etudiants WHERE departement_id = ?');
    $st->execute([$departementId]);
    $dernier = $st->fetchColumn();

    if ($dernier === null) return $debut;
    $dernier = (int) $dernier;
    if ($dernier >= $fin) throw new RuntimeException('Ce département a atteint sa capacité de matricules.');
    if ($dernier < $debut) throw new RuntimeException('Le matricule existant est hors de la plage du département.');
    return $dernier + 1;
}

/** Recalcule le matricule lorsqu'un étudiant change de département. */
function recalculerMatriculeDepartement(
    PDO $pdo,
    int $etudiantId,
    int $ancienMatricule,
    int $ancienDepartementId,
    int $nouveauDepartementId
): int {
    if ($ancienDepartementId === $nouveauDepartementId) {
        return $ancienMatricule;
    }

    $matricule = genererMatricule($pdo, $nouveauDepartementId);
    $pdo->prepare('UPDATE etudiants SET matricule=? WHERE id=?')
        ->execute([$matricule, $etudiantId]);
    $pdo->prepare('UPDATE inscriptions SET student_id=? WHERE student_id=?')
        ->execute([$matricule, $ancienMatricule]);

    return $matricule;
}
