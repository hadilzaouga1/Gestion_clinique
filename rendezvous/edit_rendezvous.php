<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM rendezvous WHERE id=?');
$stmt->execute([$id]);
$rdv = $stmt->fetch();

if(!$rdv){ 
    echo '<div class="alert alert-danger">Rendez-vous introuvable</div>'; 
    exit; 
}

$patients = $pdo->query('SELECT id, nom, prenom FROM patients ORDER BY nom')->fetchAll();
$medecins = $pdo->query('SELECT id, nom, specialite FROM medecins ORDER BY nom')->fetchAll();

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $patient_id = intval($_POST['patient_id']);
    $medecin_id = intval($_POST['medecin_id']);
    $date = $_POST['date'];
    $heure = $_POST['heure'];
    $motif = $_POST['motif'] ?? '';
    
    $stmt = $pdo->prepare('UPDATE rendezvous SET patient_id=?, medecin_id=?, date=?, heure=?, motif=? WHERE id=?');
    $stmt->execute([$patient_id, $medecin_id, $date, $heure, $motif, $id]);
    header('Location: list_rendezvous.php');
    exit;
}

require '../includes/header.php';
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/mon_projet/gestion_clinique1/index.php">Accueil</a></li>
                    <li class="breadcrumb-item"><a href="list_rendezvous.php">Rendez-vous</a></li>
                    <li class="breadcrumb-item active">Modifier Rendez-vous</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow edit-form-card">
                <div class="card-header bg-warning text-dark">
                    <h3 class="mb-0">
                        <i class="bi bi-calendar-event"></i> Modifier Rendez-vous
                    </h3>
                </div>
                <div class="card-body">
                    <form method="post">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-person"></i> Patient
                                    </label>
                                    <select name="patient_id" class="form-select" required>
                                        <?php foreach($patients as $p): ?>
                                            <option value="<?= $p['id'] ?>" <?= $p['id']==$rdv['patient_id']?'selected':'' ?>>
                                                <?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-person-badge"></i> Médecin
                                    </label>
                                    <select name="medecin_id" class="form-select" required>
                                        <?php foreach($medecins as $m): ?>
                                            <option value="<?= $m['id'] ?>" <?= $m['id']==$rdv['medecin_id']?'selected':'' ?>>
                                                Dr. <?= htmlspecialchars($m['nom']) ?> (<?= htmlspecialchars($m['specialite']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-calendar3"></i> Date
                                    </label>
                                    <input type="date" class="form-control" name="date" 
                                           value="<?= date('Y-m-d', strtotime($rdv['date'])) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">
                                        <i class="bi bi-clock"></i> Heure
                                    </label>
                                    <input type="time" class="form-control" name="heure" 
                                           value="<?= date('H:i', strtotime($rdv['heure'])) ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                <i class="bi bi-chat-left-text"></i> Motif
                            </label>
                            <textarea class="form-control" name="motif" rows="3" placeholder="Raison de la consultation..."><?= htmlspecialchars($rdv['motif']) ?></textarea>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="list_rendezvous.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Annuler
                            </a>
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-check-circle"></i> Enregistrer les modifications
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>