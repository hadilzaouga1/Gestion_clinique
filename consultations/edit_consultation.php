<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM consultations WHERE id=?');
$stmt->execute([$id]);
$consultation = $stmt->fetch();

if(!$consultation){ 
    echo '<div class="alert alert-danger">Consultation introuvable</div>'; 
    exit; 
}

$message = '';

// Liste des patients et médecins
$patients = $pdo->query('SELECT id, nom, prenom FROM patients ORDER BY nom, prenom')->fetchAll();
$medecins = $pdo->query('SELECT id, nom, prenom, specialite FROM medecins ORDER BY nom, prenom')->fetchAll();

if($_SERVER['REQUEST_METHOD']==='POST'){
    $patient_id = intval($_POST['patient_id']);
    $medecin_id = intval($_POST['medecin_id']);
    $date_consultation = $_POST['date_consultation'];
    $motif = trim($_POST['motif'] ?? '');
    $diagnostic = trim($_POST['diagnostic'] ?? '');
    $traitement = trim($_POST['traitement'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $montant = floatval($_POST['montant'] ?? 0);
    
    try {
        $stmt = $pdo->prepare('
            UPDATE consultations 
            SET patient_id=?, medecin_id=?, date=?, heure=?, motif=?, 
                diagnostic=?, traitement=?, notes=?, montant=?
            WHERE id=?
        ');
        $stmt->execute([
            $patient_id, $medecin_id, $date_consultation, '00:00:00', 
            $motif, $diagnostic, $traitement, $notes, $montant, $id
        ]);
        
        header('Location: view_consultation.php?id=' . $id);
        exit;
    } catch(PDOException $e) {
        $message = '<div class="alert alert-danger">Erreur : ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

require '../includes/header.php';
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/index.php">Accueil</a></li>
                    <li class="breadcrumb-item"><a href="list_consultations.php">Consultations</a></li>
                    <li class="breadcrumb-item"><a href="view_consultation.php?id=<?= $id ?>">Détails</a></li>
                    <li class="breadcrumb-item active">Modifier</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-10 mx-auto">
            <div class="card edit-form-card">
                <div class="card-header bg-warning text-dark">
                    <h3 class="mb-0">
                        <i class="bi bi-pencil-square"></i> Modifier la Consultation
                    </h3>
                </div>
                <div class="card-body p-4">
                    <?= $message ?>
                    
                    <form method="post">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">
                                    <i class="bi bi-person"></i> Patient <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" name="patient_id" required>
                                    <?php foreach($patients as $p): ?>
                                        <option value="<?= $p['id'] ?>" <?= $consultation['patient_id'] == $p['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">
                                    <i class="bi bi-person-badge"></i> Médecin <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" name="medecin_id" required>
                                    <?php foreach($medecins as $m): ?>
                                        <option value="<?= $m['id'] ?>" <?= $consultation['medecin_id'] == $m['id'] ? 'selected' : '' ?>>
                                            Dr. <?= htmlspecialchars($m['prenom'] . ' ' . $m['nom']) ?> 
                                            (<?= htmlspecialchars($m['specialite']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">
                                    <i class="bi bi-calendar-event"></i> Date <span class="text-danger">*</span>
                                </label>
                                <input type="date" class="form-control" name="date_consultation" 
                                       value="<?= htmlspecialchars($consultation['date']) ?>" 
                                       max="<?= date('Y-m-d') ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">
                                    <i class="bi bi-cash-coin"></i> Montant (TND)
                                </label>
                                <input type="number" class="form-control" name="montant" 
                                       step="0.01" min="0" value="<?= $consultation['montant'] ?>">
                            </div>
                        </div>

                        <hr>

                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                <i class="bi bi-chat-left-text"></i> Motif de consultation
                            </label>
                            <textarea class="form-control" name="motif" rows="2"><?= htmlspecialchars($consultation['motif'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-primary">
                                <i class="bi bi-clipboard-pulse"></i> Diagnostic <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control" name="diagnostic" rows="4" required><?= htmlspecialchars($consultation['diagnostic']) ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-success">
                                <i class="bi bi-capsule"></i> Traitement prescrit
                            </label>
                            <textarea class="form-control" name="traitement" rows="5"><?= htmlspecialchars($consultation['traitement'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                <i class="bi bi-journal-medical"></i> Notes complémentaires
                            </label>
                            <textarea class="form-control" name="notes" rows="3"><?= htmlspecialchars($consultation['notes'] ?? '') ?></textarea>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="list_consultations.php" class="btn btn-secondary btn-lg">
                                <i class="bi bi-x-circle"></i> Annuler
                            </a>
                            <button type="submit" class="btn btn-warning btn-lg">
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