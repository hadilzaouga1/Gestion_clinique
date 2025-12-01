<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$search = $_GET['search'] ?? '';
$filter_specialite = $_GET['specialite'] ?? '';

$sql = 'SELECT m.*, COUNT(DISTINCT r.id) as nb_rdv 
        FROM medecins m 
        LEFT JOIN rendezvous r ON m.id = r.medecin_id 
        WHERE 1=1';
$params = [];

if ($search) {
    $sql .= ' AND (m.nom LIKE ? OR m.prenom LIKE ?)';
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($filter_specialite) {
    $sql .= ' AND m.specialite = ?';
    $params[] = $filter_specialite;
}

$sql .= ' GROUP BY m.id ORDER BY m.nom, m.prenom';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$medecins = $stmt->fetchAll();

// Récupérer la liste des spécialités
$specialites = $pdo->query('SELECT DISTINCT specialite FROM medecins ORDER BY specialite')->fetchAll(PDO::FETCH_COLUMN);

require __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2><i class="bi bi-person-badge-fill"></i> Liste des Médecins</h2>
    </div>
    <div class="col text-end">
        <a href="add_medecin.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Nouveau Médecin
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control" placeholder="Rechercher par nom ou prénom..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-4">
                <select name="specialite" class="form-select">
                    <option value="">Toutes les spécialités</option>
                    <?php foreach($specialites as $spec): ?>
                        <option value="<?= htmlspecialchars($spec) ?>" <?= $filter_specialite === $spec ? 'selected' : '' ?>>
                            <?= htmlspecialchars($spec) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Rechercher
                </button>
            </div>
        </form>
    </div>
</div>

<div class="row">
    <?php if(empty($medecins)): ?>
        <div class="col-12">
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Aucun médecin trouvé.
            </div>
        </div>
    <?php else: ?>
        <?php foreach($medecins as $m): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-header bg-gradient text-white" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <h5 class="mb-0">
                            <i class="bi bi-person-circle"></i>
                            Dr. <?= htmlspecialchars($m['prenom'] . ' ' . $m['nom']) ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-2">
                            <strong><i class="bi bi-clipboard-pulse"></i> Spécialité :</strong>
                            <br>
                            <span class="badge bg-primary"><?= htmlspecialchars($m['specialite']) ?></span>
                        </div>
                        
                        <div class="mb-2">
                            <i class="bi bi-telephone"></i>
                            <strong>Téléphone :</strong>
                            <?= htmlspecialchars($m['telephone']) ?>
                        </div>
                        
                        <div class="mb-2">
                            <i class="bi bi-envelope"></i>
                            <strong>Email :</strong>
                            <small><?= htmlspecialchars($m['email']) ?></small>
                        </div>
                        
                        <?php if($m['disponibilite']): ?>
                            <div class="mb-2">
                                <i class="bi bi-clock"></i>
                                <strong>Disponibilité :</strong>
                                <small class="text-muted"><?= htmlspecialchars($m['disponibilite']) ?></small>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mt-3">
                            <span class="badge bg-info">
                                <i class="bi bi-calendar-check"></i> <?= $m['nb_rdv'] ?> RDV
                            </span>
                        </div>
                    </div>
                    <div class="card-footer bg-light">
                        <div class="btn-group w-100" role="group">
                            <a href="view_medecin.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-info" title="Voir profil médecin">
                                <i class="bi bi-eye"></i> Voir
                            </a>
                            <a href="edit_medecin.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-warning" title="Modifier médecin">
                                <i class="bi bi-pencil"></i> Modifier
                            </a>
                            <a href="delete_medecin.php?id=<?= $m['id'] ?>" 
                               class="btn btn-sm btn-danger delete-confirm" 
                               title="Supprimer médecin"
                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce médecin ?')">
                                <i class="bi bi-trash"></i> Supprimer
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
// Confirmation de suppression pour les médecins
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