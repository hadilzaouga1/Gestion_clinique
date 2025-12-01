<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM medecins WHERE id=?');
$stmt->execute([$id]);
$medecin = $stmt->fetch();

if(!$medecin){ 
    echo 'Médecin introuvable'; 
    exit; 
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $nom = $_POST['nom'] ?? '';
    $specialite = $_POST['specialite'] ?? '';
    
    $stmt = $pdo->prepare('UPDATE medecins SET nom=?, specialite=? WHERE id=?');
    $stmt->execute([$nom, $specialite, $id]);
    header('Location: list_medecins.php');
    exit;
}

require '../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card edit-form-card">
      <div class="card-header">
        <h4 class="card-title mb-0">Modifier le médecin</h4>
      </div>
      <div class="card-body">
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Nom</label>
            <input type="text" class="form-control" name="nom" value="<?= htmlspecialchars($medecin['nom']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Spécialité</label>
            <input type="text" class="form-control" name="specialite" value="<?= htmlspecialchars($medecin['specialite']) ?>">
          </div>
          <button type="submit" class="btn btn-primary">Enregistrer</button>
          <a href="list_medecins.php" class="btn btn-secondary">Annuler</a>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require '../includes/footer.php'; ?>