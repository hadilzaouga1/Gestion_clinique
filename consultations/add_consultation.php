<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$message = '';
$error = '';

// Récupérer les patients et médecins
$patients = $pdo->query('SELECT id, nom, prenom, cin FROM patients ORDER BY nom, prenom')->fetchAll();
$medecins = $pdo->query('SELECT id, nom, prenom, specialite FROM medecins ORDER BY nom, prenom')->fetchAll();

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $patient_id = intval($_POST['patient_id']);
    $medecin_id = intval($_POST['medecin_id']);
    $date_consultation = $_POST['date_consultation'];
    
    // Séparer date et heure
    $datetime = new DateTime($date_consultation);
    $date = $datetime->format('Y-m-d');
    $heure = $datetime->format('H:i:s');
    
    $motif = trim($_POST['motif'] ?? '');
    $diagnostic = trim($_POST['diagnostic'] ?? '');
    $traitement = trim($_POST['traitement'] ?? '');
    $observations = trim($_POST['observations'] ?? ''); 
    $montant = floatval($_POST['montant'] ?? 0);
    
    try {
        $stmt = $pdo->prepare('
            INSERT INTO consultations 
            (patient_id, medecin_id, date, heure, motif, diagnostic, traitement, observations, montant) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $patient_id, $medecin_id, $date, $heure,
            $motif, $diagnostic, $traitement, $observations, $montant
        ]);
        
        $_SESSION['success'] = 'Consultation ajoutée avec succès !';
        header('Location: list_consultations.php');
        exit;
    } catch(PDOException $e) {
        $error = 'Erreur lors de l\'ajout : ' . $e->getMessage();
    }
}

require '../includes/header.php';
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/mon_projet/gestion_clinique1/index.php">Accueil</a></li>
                    <li class="breadcrumb-item"><a href="list_consultations.php">Consultations</a></li>
                    <li class="breadcrumb-item active">Nouvelle Consultation</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-10 mx-auto">
            <div class="card consultation-card">
                <div class="card-header bg-primary text-white">
                    <h3 class="mb-0">
                        <i class="bi bi-file-medical"></i> Nouvelle Consultation
                    </h3>
                </div>
                <div class="card-body p-4">
                    <?php if($error): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle"></i> <?= $error ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="post">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">
                                    <i class="bi bi-person"></i> Patient <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" name="patient_id" required>
                                    <option value="">Sélectionner un patient...</option>
                                    <?php foreach($patients as $p): ?>
                                        <option value="<?= $p['id'] ?>">
                                            <?= htmlspecialchars($p['prenom'] . ' ' . $p['nom'] . ' (' . $p['cin'] . ')') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">
                                    <i class="bi bi-person-badge"></i> Médecin <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" name="medecin_id" required>
                                    <option value="">Sélectionner un médecin...</option>
                                    <?php foreach($medecins as $m): ?>
                                        <option value="<?= $m['id'] ?>">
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
                                    <i class="bi bi-calendar-event"></i> Date de consultation <span class="text-danger">*</span>
                                </label>
                                <input type="datetime-local" class="form-control" name="date_consultation" 
                                       value="<?= date('Y-m-d\TH:i') ?>" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">
                                    <i class="bi bi-cash-coin"></i> Montant (TND)
                                </label>
                                <input type="number" class="form-control" name="montant" 
                                       step="0.01" min="0" value="0">
                            </div>
                        </div>

                        <hr>

                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                <i class="bi bi-chat-left-text"></i> Motif de consultation
                            </label>
                            <textarea class="form-control" name="motif" rows="3" placeholder="Raison de la consultation..."></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-primary">
                                <i class="bi bi-clipboard-pulse"></i> Diagnostic <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control" name="diagnostic" rows="4" required placeholder="Diagnostic établi..."></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-success">
                                <i class="bi bi-capsule"></i> Traitement prescrit
                            </label>
                            <textarea class="form-control" name="traitement" rows="5" placeholder="Traitement médicamenteux, posologie..."></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                <i class="bi bi-journal-medical"></i> Observations complémentaires
                            </label>
                            <textarea class="form-control" name="observations" rows="3" placeholder="Observations supplémentaires..."></textarea>
                        </div>

                        <div class="d-flex justify-content-between mt-4">
                            <a href="list_consultations.php" class="btn btn-secondary btn-lg">
                                <i class="bi bi-x-circle"></i> Annuler
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-check-circle"></i> Enregistrer la consultation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>