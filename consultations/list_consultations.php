<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

// Vérifier le rôle de l'utilisateur
$isPatient = is_patient();
$isMedecin = is_medecin();
$isAdmin = is_admin();

// Recherche et filtres
$search = $_GET['search'] ?? '';
$filter_medecin = $_GET['medecin_id'] ?? '';
$filter_date = $_GET['date'] ?? '';

$sql = 'SELECT c.*, 
        p.nom as patient_nom, p.prenom as patient_prenom, p.cin,
        m.nom as medecin_nom, m.prenom as medecin_prenom, m.specialite
        FROM consultations c
        LEFT JOIN patients p ON c.patient_id = p.id
        LEFT JOIN medecins m ON c.medecin_id = m.id
        WHERE 1=1';
$params = [];

// Si c'est un patient, ne voir que ses propres consultations
if ($isPatient) {
    $patient_id = get_patient_id();
    $sql .= ' AND c.patient_id = ?';
    $params[] = $patient_id;
}

if ($search) {
    $sql .= ' AND (p.nom LIKE ? OR p.prenom LIKE ? OR CONCAT(p.prenom, " ", p.nom) LIKE ? OR CONCAT(p.nom, " ", p.prenom) LIKE ? OR p.cin LIKE ?)';
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($filter_medecin && !$isPatient) {
    $sql .= ' AND c.medecin_id = ?';
    $params[] = $filter_medecin;
}

if ($filter_date) {
    $sql .= ' AND DATE(c.date) = ?';
    $params[] = $filter_date;
}

$sql .= ' ORDER BY c.date DESC, c.heure DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$consultations = $stmt->fetchAll();

$medecins = $pdo->query('SELECT id, nom, prenom FROM medecins ORDER BY nom')->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <h2>
                <i class="bi bi-file-medical-fill"></i> 
                <?= $isPatient ? 'Mes Consultations' : 'Historique des Consultations' ?>
            </h2>
        </div>
        <?php if(!$isPatient): ?>
        <div class="col text-end">
            <a href="add_consultation.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Nouvelle Consultation
            </a>
        </div>
        <?php endif; ?>
    </div>

    <?php if(!$isPatient): ?>
    <div class="card mb-4 dashboard-card">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-funnel"></i> Filtres de Recherche</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" 
                           placeholder="Rechercher par patient..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-3">
                    <select name="medecin_id" class="form-select">
                        <option value="">Tous les médecins</option>
                        <?php foreach($medecins as $m): ?>
                            <option value="<?= $m['id'] ?>" <?= $filter_medecin == $m['id'] ? 'selected' : '' ?>>
                                Dr. <?= htmlspecialchars($m['prenom'] . ' ' . $m['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date" class="form-control" value="<?= $filter_date ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Filtrer
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if(empty($consultations)): ?>
        <div class="alert alert-info">
            <i class="bi bi-info-circle"></i> 
            <?= $isPatient ? 'Aucune consultation trouvée dans votre dossier.' : 'Aucune consultation trouvée.' ?>
        </div>
    <?php else: ?>
        <div class="card consultation-card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="bi bi-list-ul"></i> 
                    <?= count($consultations) ?> consultation(s) trouvée(s)
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Date</th>
                                <?php if(!$isPatient): ?>
                                <th>Patient</th>
                                <?php endif; ?>
                                <th>Médecin</th>
                                <th>Spécialité</th>
                                <th>Diagnostic</th>
                                <th>Montant</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($consultations as $c): ?>
                                <tr>
                                    <td>
                                        <?= date('d/m/Y', strtotime($c['date'])) ?>
                                        <?php if(!empty($c['heure'])): ?>
                                            <br><small class="text-muted"><?= date('H:i', strtotime($c['heure'])) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <?php if(!$isPatient): ?>
                                    <td>
                                        <strong><?= htmlspecialchars($c['patient_prenom'] . ' ' . $c['patient_nom']) ?></strong>
                                        <br><small class="text-muted">CIN: <?= htmlspecialchars($c['cin']) ?></small>
                                    </td>
                                    <?php endif; ?>
                                    <td>
                                        Dr. <?= htmlspecialchars($c['medecin_prenom'] . ' ' . $c['medecin_nom']) ?>
                                    </td>
                                    <td><?= htmlspecialchars($c['specialite']) ?></td>
                                    <td>
                                        <?= htmlspecialchars(substr($c['diagnostic'] ?? 'Non spécifié', 0, 50)) ?>
                                        <?= strlen($c['diagnostic'] ?? '') > 50 ? '...' : '' ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-success">
                                            <?= number_format($c['montant'] ?? 0, 2) ?> DT
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="view_consultation.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-info" title="Voir détails">
                                                <i class="bi bi-eye"></i> Voir
                                            </a>
                                            <?php if(!$isPatient): ?>
                                            <a href="edit_consultation.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-warning" title="Modifier">
                                                <i class="bi bi-pencil"></i> Modifier
                                            </a>
                                            <a href="delete_consultation.php?id=<?= $c['id'] ?>" 
                                               class="btn btn-sm btn-danger delete-confirm"
                                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette consultation ?')"
                                               title="Supprimer">
                                                <i class="bi bi-trash"></i> Supprimer
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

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