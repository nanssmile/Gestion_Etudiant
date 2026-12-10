<?php
require_once '../includes/auth.php';
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $nom = trim($_POST['nom'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $role = $_POST['role'] ?? 'secretaire';
    try {
        if ($action === 'create') {
            $password = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);
            $pdo->prepare('INSERT INTO users (nom,email,password,role) VALUES (?,?,?,?)')->execute([$nom,$email,$password,$role]);
        } elseif ($action === 'update' && $id) {
            $pdo->prepare('UPDATE users SET nom=?, email=?, role=? WHERE id=?')->execute([$nom,$email,$role,$id]);
        } elseif ($action === 'delete' && $id) $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
    } catch (PDOException $e) { $erreur = 'Impossible d’enregistrer cet utilisateur.'; }
    header('Location: users.php');
    exit;
}
$users = $pdo->query('SELECT id,nom,email,role,created_at FROM users ORDER BY nom,email')->fetchAll();
$titre = 'Utilisateurs';
require '../includes/header.php';
?>
<div class="card"><h1>Utilisateurs</h1>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="create">
<label>Nom<input name="nom" required></label><label>E-mail<input type="email" name="email" required></label>
<label>Mot de passe<input type="password" name="password" minlength="6" required></label>
<label>Rôle<select name="role"><option value="secretaire">Secrétaire</option><option value="admin">Administrateur</option></select></label>
<button class="btn">Ajouter</button></form></div>
<div class="card table-wrap"><table class="liste"><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Actions</th></tr>
<?php foreach ($users as $u): ?><tr><td><?= h($u['nom']) ?></td><td><?= h($u['email']) ?></td><td><?= h($u['role']) ?></td><td><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-sm btn-bad" type="button" onclick="if(confirm('Supprimer cet utilisateur ?'))this.form.submit()">Supprimer</button></form></td></tr><?php endforeach; ?>
</table></div>
<?php require '../includes/footer.php'; ?>
