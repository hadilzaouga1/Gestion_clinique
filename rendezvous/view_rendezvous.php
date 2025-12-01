<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$id = intval($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT r.*, 
           p.nom as patient_nom, p.prenom as patient_prenom, 
           p.telephone as patient_tel, p.email as patient_email,
           m.nom as medecin_nom, m.prenom as medecin_prenom, m.specialite
    FROM rendezvous r
    LEFT JOIN patients p ON r.patient_id = p.id
    LEFT JOIN medecins m ON r.medecin_id = m.id
    WHERE r.id = ?
');
$stmt->execute([$id]);
$rdv = $stmt->fetch();

if(!$rdv){ 
    echo '<div class="alert alert-danger">Rendez-vous introuvable</div>'; 
    exit; 
}

// Changement de statut
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['statut'])){
    $nouveau_statut = $_POST['statut'];
    $stmt = $pdo->prepare('UPDATE rendezvous SET statut=? WHERE id=?');
    $stmt->execute([$nouveau_statut, $id]);
    header('Location: view_rendezvous.php?id=' . $id);
    exit;
}

require '../includes/header.php';

$badges = [
    'En attente' => ['class' => 'warning', 'icon' => 'clock'],
    'Confirmé' => ['class' => 'info', 'icon' => 'check-circle'],
    'Terminé' => ['class' => 'success', 'icon' => 'check-all'],
    'Annulé' => ['class' => 'danger', 'icon' => 'x-circle']
];
$badge = $badges[$rdv['statut']] ?? ['class' => 'secondary', 'icon' => 'question'];
?>

    <!-- En-tête -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2><i class="bi bi-calendar-event text-primary"></i> Rendez-vous</h2>
            <p class="text-muted">RDV N° <?= str_pad($rdv['id'], 6, '0', STR_PAD_LEFT) ?></p>
        </div>
        <div class="col-md-4 text-end">
            <span class="badge bg-<?= $badge['class'] ?> fs-6">
                <i class="bi bi-<?= $badge['icon'] ?>"></i>
                <?= $rdv['statut'] ?>
            </span>
        </div>
    </div>

    <div class="row">
        <!-- Informations du RDV -->
        <div class="col-md-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations du rendez-vous</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Date</label>
                            <h5><i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($rdv['date'])) ?></h5>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Heure</label>
                            <h5><i class="bi bi-clock"></i> <?= date('H:i', strtotime($rdv['heure'])) ?></h5>
                        </div>
                    </div>

                    <?php if($rdv['motif']): ?>
                    <div class="mb-3">
                        <label class="text-muted small">Motif</label>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($rdv['motif'])) ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if($rdv['notes']): ?>
                    <div>
                        <label class="text-muted small">Notes</label>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($rdv['notes'])) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Patient -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-person"></i> Patient</h5>
                </div>
                <div class="card-body">
                    <h5><?= htmlspecialchars($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></h5>
                    <p class="mb-1"><i class="bi bi-telephone"></i> <?= htmlspecialchars($rdv['patient_tel'] ?? '-') ?></p>
                    <p class="mb-0"><i class="bi bi-envelope"></i> <?= htmlspecialchars($rdv['patient_email'] ?? '-') ?></p>
                    <div class="mt-3">
                        <!-- CORRECTION DU LIEN PATIENT -->
                        <a href="../patients/view_patient.php?id=<?= $rdv['patient_id'] ?>" class="btn btn-info">
                            <i class="bi bi-person-lines-fill"></i> Voir dossier patient
                        </a>
                    </div>
                </div>
            </div>

            <!-- Médecin -->
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-person-badge"></i> Médecin</h5>
                </div>
                <div class="card-body">
                    <h5>Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></h5>
                    <p class="mb-0"><span class="badge bg-secondary"><?= htmlspecialchars($rdv['specialite']) ?></span></p>
                    <div class="mt-3">
                        <!-- CORRECTION DU LIEN MÉDECIN -->
                        <a href="../medecins/view_medecin.php?id=<?= $rdv['medecin_id'] ?>" class="btn btn-info">
                            <i class="bi bi-person-badge"></i> Voir profil médecin
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="col-md-4">
            <!-- Changer le statut -->
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-arrow-repeat"></i> Changer le statut</h5>
                </div>
                <div class="card-body">
                    <form method="post">
                        <select class="form-select mb-3" name="statut" required>
                            <option value="En attente" <?= $rdv['statut'] == 'En attente' ? 'selected' : '' ?>>
                                En attente
                            </option>
                            <option value="Confirmé" <?= $rdv['statut'] == 'Confirmé' ? 'selected' : '' ?>>
                                Confirmé
                            </option>
                            <option value="Terminé" <?= $rdv['statut'] == 'Terminé' ? 'selected' : '' ?>>
                                Terminé
                            </option>
                            <option value="Annulé" <?= $rdv['statut'] == 'Annulé' ? 'selected' : '' ?>>
                                Annulé
                            </option>
                        </select>
                        <button type="submit" class="btn btn-warning w-100">
                            <i class="bi bi-check"></i> Mettre à jour le statut
                        </button>
                    </form>
                </div>
            </div>

            <!-- Actions rapides -->
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="bi bi-lightning"></i> Actions</h5>
                </div>
                <div class="card-body">
                    <a href="edit_rendezvous.php?id=<?= $id ?>" class="btn btn-outline-primary w-100 mb-2">
                        <i class="bi bi-pencil"></i> Modifier ce RDV
                    </a>
                    <?php if($rdv['statut'] == 'Terminé'): ?>
                    <a href="../consultations/add_consultation.php?rdv_id=<?= $rdv['id'] ?>" 
                       class="btn btn-outline-success w-100 mb-2">
                        <i class="bi bi-file-medical"></i> Créer consultation
                    </a>
                    <?php endif; ?>
                    <a href="delete_rendezvous.php?id=<?= $id ?>" 
                       class="btn btn-outline-danger w-100 delete-confirm"
                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce rendez-vous ?')">
                        <i class="bi bi-trash"></i> Supprimer ce RDV
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.card {
    border: none;
    border-radius: 10px;
}
</style>

<script>
// Confirmation de suppression
document.addEventListener('DOMContentLoaded', function() {
    const deleteButtons = document.querySelectorAll('.delete-confirm');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) {
                e.preventDefault();
            }
        });
    });
});
</script>

<?php require '../includes/footer.php'; ?>