<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$patients = $pdo->query('SELECT id, nom, prenom FROM patients ORDER BY nom')->fetchAll();
$medecins = $pdo->query('SELECT id, nom, specialite FROM medecins ORDER BY nom')->fetchAll();

$error = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $patient_id = intval($_POST['patient_id']);
    $medecin_id = intval($_POST['medecin_id']);
    $date = $_POST['date'];
    $motif = $_POST['motif'] ?? '';
    
    if($patient_id && $medecin_id && $date){
        $stmt = $pdo->prepare('INSERT INTO rendezvous (patient_id, medecin_id, date, motif) VALUES (?,?,?,?)');
        $stmt->execute([$patient_id, $medecin_id, $date, $motif]);
        header('Location: list_rendezvous.php');
        exit;
    } else {
        $error = 'Veuillez remplir tous les champs obligatoires';
    }
}

require '../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-8">
    <div class="card">
      <div class="card-header">
        <h4 class="card-title mb-0">Nouveau Rendez-vous</h4>
      </div>
      <div class="card-body">
        <?php if($error): ?>
          <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <form method="post">
          <div class="row">
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Patient</label>
                <select name="patient_id" class="form-select" required>
                  <option value="">Choisir un patient</option>
                  <?php foreach($patients as $p): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="mb-3">
                <label class="form-label">Médecin</label>
                <select name="medecin_id" class="form-select" required>
                  <option value="">Choisir un médecin</option>
                  <?php foreach($medecins as $m): ?>
                    <option value="<?= $m['id'] ?>">Dr. <?= htmlspecialchars($m['nom']) ?> (<?= htmlspecialchars($m['specialite']) ?>)</option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>
          
          <div class="mb-3">
            <label class="form-label">Date et heure</label>
            <input type="datetime-local" class="form-control" name="date" required>
          </div>
          
          <div class="mb-3">
            <label class="form-label">Motif</label>
            <textarea class="form-control" name="motif" rows="3" placeholder="Raison de la consultation..."></textarea>
          </div>
          
          <button type="submit" class="btn btn-success">Créer le rendez-vous</button>
          <a href="list_rendezvous.php" class="btn btn-secondary">Annuler</a>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require '../includes/footer.php'; ?>