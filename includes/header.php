<?php /* $titre doit être défini avant l'inclusion */ ?>
<?php
$pageActuelle = basename($_SERVER['SCRIPT_NAME'] ?? '');
$estListeEtudiants = $pageActuelle === 'liste.php';
$estAjoutEtudiant = $pageActuelle === 'ajouter.php';
$estDetailEtudiant = $pageActuelle === 'detail.php';
$estDepartements = $pageActuelle === 'departements.php';
$estInscriptions = $pageActuelle === 'inscriptions.php';
$estCompte = $pageActuelle === 'compte.php';
$estUtilisateurs = $pageActuelle === 'users.php';
$estCorbeille = $pageActuelle === 'corbeille.php';
$navigation = [
    ['Étudiants', 'liste.php', ['liste.php', 'detail.php', 'modifier.php', 'supprimer.php']],
    ['Ajouter', 'ajouter.php', ['ajouter.php']],
    ['Départements', 'departements.php', ['departements.php', 'parcours_crud.php']],
    ['Inscriptions', 'inscriptions.php', ['inscriptions.php']],
    ['Corbeille', 'corbeille.php', ['corbeille.php', 'restaurer.php', 'supprimer_definitivement.php', 'vider_corbeille.php']],
];
$iconesNavigation = [
    'liste.php' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M16 4a4 4 0 0 1 0 8m2 3a6 6 0 0 1 4 6"/></svg>',
    'ajouter.php' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0M19 8v8m-4-4h8"/></svg>',
    'departements.php' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21V5l9-3 9 3v16M7 8h2m6 0h2M7 12h2m6 0h2M7 16h2m6 0h2M10 21v-3h4v3"/></svg>',
    'inscriptions.php' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3H5a2 2 0 0 0-2 2v16h18V5a2 2 0 0 0-2-2h-2M8 2h8v4H8zM7 12h10M7 16h10"/></svg>',
    'corbeille.php' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V3h8v3m-11 0 1 15h12l1-15M10 11v6m4-6v6"/></svg>',
];
$utilisateurNav = null;
if (isset($_SESSION['user_id'], $pdo)) {
    $stUtilisateurNav = $pdo->prepare('SELECT nom, role, photo FROM users WHERE id=?');
    $stUtilisateurNav->execute([(int) $_SESSION['user_id']]);
    $utilisateurNav = $stUtilisateurNav->fetch();
}
$nomCompteNav = trim((string) ($utilisateurNav['nom'] ?? ''));
if ($nomCompteNav === '') {
    $nomCompteNav = ($utilisateurNav['role'] ?? '') === 'secretaire' ? 'Secrétaire' : 'Administrateur';
}
?>
<!DOCTYPE html>
<html lang="fr"<?= $estCorbeille ? ' class="trash-document"' : ($estListeEtudiants ? ' class="students-document"' : ($estDepartements ? ' class="department-document"' : ($estInscriptions ? ' class="inscriptions-document"' : (($estCompte || $estUtilisateurs) ? ' class="account-document"' : '')))) ?>>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titre ?? 'Gestion des étudiants') ?></title>
<link rel="stylesheet" href="../assets/style.css?v=<?= (int) filemtime(__DIR__ . '/../assets/style.css') ?>">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="app-page blue-app-page<?= $estListeEtudiants ? ' students-list-page' : '' ?><?= $estAjoutEtudiant ? ' add-student-page' : '' ?><?= $estDetailEtudiant ? ' detail-student-page' : '' ?><?= $estDepartements ? ' department-page' : '' ?><?= $estInscriptions ? ' inscriptions-page' : '' ?><?= $estCompte ? ' account-page' : '' ?><?= $estCorbeille ? ' trash-page' : '' ?>">
<div class="app-layout">
  <aside class="dashboard-sidebar app-sidebar students-sidebar blue-sidebar" aria-label="Navigation principale">
    <a class="students-brand" href="liste.php">
      <svg viewBox="0 0 48 48" aria-hidden="true"><path d="M3 17 24 7l21 10-21 10L3 17Zm9 5v10c7 6 17 6 24 0V22M45 17v13"/></svg>
      <span>Gestion<br>Étudiants</span>
    </a>
    <nav class="students-side-nav">
        <?php foreach ($navigation as [$label, $url, $pages]): ?>
          <a href="<?= h($url) ?>" class="<?= in_array($pageActuelle, $pages, true) ? 'active' : '' ?>"<?= in_array($pageActuelle, $pages, true) ? ' aria-current="page"' : '' ?>>
            <?= $iconesNavigation[$url] ?? '' ?><span><?= h($label) ?></span>
          </a>
        <?php endforeach; ?>
    </nav>
  </aside>
  <script>
  (() => {
    document.addEventListener('DOMContentLoaded', () => {
    const profile = document.querySelector('.sidebar-profile');
    const toggle = profile && profile.querySelector('.sidebar-profile-toggle');
    const menu = profile && profile.querySelector('.sidebar-profile-menu');
    if (toggle && menu) toggle.addEventListener('click', () => {
      menu.hidden = !menu.hidden;
      toggle.setAttribute('aria-expanded', String(!menu.hidden));
    });
    document.addEventListener('click', event => {
      if (profile && toggle && menu && !profile.contains(event.target)) {
        menu.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
      }
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && menu && !menu.hidden) {
        menu.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
      }
    });
    });
  })();
  </script>
  <main class="app-content">
    <header class="students-topbar">
      <div class="students-topbar-brand">
        <svg viewBox="0 0 48 48" aria-hidden="true"><path d="M3 17 24 7l21 10-21 10L3 17Zm9 5v10c7 6 17 6 24 0V22M45 17v13"/></svg>
        <strong>Gestion des <span>Étudiants</span></strong>
      </div>
      <div class="students-topbar-spacer"></div>
      <div class="sidebar-profile students-account">
        <div id="sidebar-profile-menu" class="sidebar-profile-menu" hidden>
          <a href="compte.php"<?= $pageActuelle === 'compte.php' ? ' aria-current="page"' : '' ?>>Compte</a>
          <a href="users.php"<?= $pageActuelle === 'users.php' ? ' aria-current="page"' : '' ?>>Utilisateurs</a>
          <a href="logout.php">Déconnexion</a>
        </div>
        <button class="sidebar-profile-toggle students-account-toggle" type="button" aria-label="Ouvrir le menu du compte" aria-expanded="false" aria-controls="sidebar-profile-menu">
          <?php if (!empty($utilisateurNav['photo'])): ?>
            <img class="students-account-photo" src="../uploads/<?= h(basename((string) $utilisateurNav['photo'])) ?>" alt="">
          <?php else: ?>
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
              <circle class="profile-icon-background" cx="12" cy="12" r="11" fill="#087bdc"/>
              <circle class="profile-icon-foreground" cx="12" cy="9" r="4" fill="#fff"/>
              <path class="profile-icon-foreground" d="M4.5 20a7.5 7.5 0 0 1 15 0" fill="#fff"/>
            </svg>
          <?php endif; ?>
          <span><?= h($nomCompteNav) ?></span>
          <svg class="students-account-chevron" viewBox="0 0 16 16" aria-hidden="true"><path d="m3 6 5 5 5-5"/></svg>
        </button>
      </div>
    </header>
    <div class="container">
