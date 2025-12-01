<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$filter_date = $_GET['date'] ?? date('Y-m-d');
$filter_status = $_GET['statut'] ?? '';
$filter_medecin = $_GET['medecin_id'] ?? '';

$sql = 'SELECT r.*, 
        p.nom as patient_nom, p.prenom as patient_prenom, p.telephone as patient_tel,
        m.nom as medecin_nom, m.prenom as medecin_prenom, m.specialite
        FROM rendezvous r
        LEFT JOIN patients p ON r.patient_id = p.id
        LEFT JOIN medecins m ON r.medecin_id = m.id
        WHERE DATE(r.date) = ?';
$params = [$filter_date];

if ($filter_status) {
    $sql .= ' AND r.statut = ?';
    $params[] = $filter_status;
}

if ($filter_medecin) {
    $sql .= ' AND r.medecin_id = ?';
    $params[] = $filter_medecin;
}

$sql .= ' ORDER BY r.date, r.heure';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rendezvous = $stmt->fetchAll();

// Liste des médecins pour le filtre
$medecins = $pdo->query('SELECT id, nom, prenom FROM medecins ORDER BY nom')->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2><i class="bi bi-calendar-check-fill"></i> Rendez-vous du <?= date('d/m/Y', strtotime($filter_date)) ?></h2>
    </div>
    <div class="col text-end">
        <a href="add_rendezvous.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Nouveau RDV
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Date</label>
                <input type="date" name="date" class="form-control" value="<?= $filter_date ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Statut</label>
                <select name="statut" class="form-select">
                    <option value="">Tous les statuts</option>
                    <option value="En attente" <?= $filter_status === 'En attente' ? 'selected' : '' ?>>En attente</option>
                    <option value="Confirmé" <?= $filter_status === 'Confirmé' ? 'selected' : '' ?>>Confirmé</option>
                    <option value="Terminé" <?= $filter_status === 'Terminé' ? 'selected' : '' ?>>Terminé</option>
                    <option value="Annulé" <?= $filter_status === 'Annulé' ? 'selected' : '' ?>>Annulé</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Médecin</label>
                <select name="medecin_id" class="form-select">
                    <option value="">Tous les médecins</option>
                    <?php foreach($medecins as $med): ?>
                        <option value="<?= $med['id'] ?>" <?= $filter_medecin == $med['id'] ? 'selected' : '' ?>>
                            Dr. <?= htmlspecialchars($med['prenom'] . ' ' . $med['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Filtrer
                </button>
            </div>
        </form>
    </div>
</div>

<div class="row mb-3">
    <div class="col">
        <div class="btn-group" role="group">
            <a href="?date=<?= date('Y-m-d', strtotime($filter_date . ' -1 day')) ?>" class="btn btn-outline-secondary">
                <i class="bi bi-chevron-left"></i> Jour précédent
            </a>
            <a href="?date=<?= date('Y-m-d') ?>" class="btn btn-outline-primary">
                <i class="bi bi-calendar-today"></i> Aujourd'hui
            </a>
            <a href="?date=<?= date('Y-m-d', strtotime($filter_date . ' +1 day')) ?>" class="btn btn-outline-secondary">
                Jour suivant <i class="bi bi-chevron-right"></i>
            </a>
        </div>
    </div>
</div>

<?php if(empty($rendezvous)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> Aucun rendez-vous pour cette date.
    </div>
<?php else: ?>
    <div class="row">
        <?php foreach($rendezvous as $rdv): 
            $status_colors = [
                'En attente' => 'warning',
                'Confirmé' => 'info',
                'Terminé' => 'success',
                'Annulé' => 'danger'
            ];
            $color = $status_colors[$rdv['statut']] ?? 'secondary';
        ?>
            <div class="col-md-6 col-lg-4 mb-3">
                <div class="card border-<?= $color ?>">
                    <div class="card-header bg-<?= $color ?> text-white">
                        <strong><i class="bi bi-clock"></i> <?= date('H:i', strtotime($rdv['heure'])) ?></strong>
                        <span class="float-end">
                            <span class="badge bg-white text-<?= $color ?>"><?= $rdv['statut'] ?></span>
                        </span>
                    </div>
                    <div class="card-body">
                        <h6 class="card-title">
                            <i class="bi bi-person"></i>
                            <?= htmlspecialchars($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?>
                        </h6>
                        <p class="card-text mb-2">
                            <i class="bi bi-telephone"></i>
                            <small><?= htmlspecialchars($rdv['patient_tel']) ?></small>
                        </p>
                        <p class="card-text mb-2">
                            <i class="bi bi-person-badge"></i>
                            <strong>Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></strong>
                            <br>
                            <small class="text-muted"><?= htmlspecialchars($rdv['specialite']) ?></small>
                        </p>
                        <?php if($rdv['motif']): ?>
                            <p class="card-text">
                                <i class="bi bi-chat-left-text"></i>
                                <small><?= htmlspecialchars($rdv['motif']) ?></small>
                            </p>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-light">
                        <div class="btn-group w-100" role="group">
                            <a href="view_rendezvous.php?id=<?= $rdv['id'] ?>" class="btn btn-sm btn-info" title="Voir détails RDV">
                                <i class="bi bi-eye"></i> Voir
                            </a>
                            <a href="edit_rendezvous.php?id=<?= $rdv['id'] ?>" class="btn btn-sm btn-warning" title="Modifier RDV">
                                <i class="bi bi-pencil"></i> Modif
                            </a>
                            <?php if($rdv['statut'] === 'Confirmé'): ?>
                                <a href="../consultations/add_consultation.php?rdv_id=<?= $rdv['id'] ?>" class="btn btn-sm btn-success" title="Créer consultation">
                                    <i class="bi bi-file-medical"></i> Consult
                                </a>
                            <?php endif; ?>
                            <a href="delete_rendezvous.php?id=<?= $rdv['id'] ?>" 
                               class="btn btn-sm btn-danger delete-confirm" 
                               title="Supprimer RDV"
                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce rendez-vous ?')">
                                <i class="bi bi-trash"></i> Supp
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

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

<?php require __DIR__ . '/../includes/footer.php'; ?>