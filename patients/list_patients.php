<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

// Recherche et filtres
$search = $_GET['search'] ?? '';
$filter_sexe = $_GET['sexe'] ?? '';
$filter_group = $_GET['groupe_sanguin'] ?? '';

$sql = 'SELECT * FROM patients WHERE 1=1';
$params = [];

if ($search) {
    $sql .= ' AND (nom LIKE ? OR prenom LIKE ? OR cin LIKE ?)';
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($filter_sexe) {
    $sql .= ' AND sexe = ?';
    $params[] = $filter_sexe;
}

if ($filter_group) {
    $sql .= ' AND groupe_sanguin = ?';
    $params[] = $filter_group;
}

$sql .= ' ORDER BY nom, prenom';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2><i class="bi bi-people-fill"></i> Liste des Patients</h2>
    </div>
    <div class="col text-end">
        <a href="add_patient.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Nouveau Patient
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Rechercher par nom, prénom ou CIN..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <select name="sexe" class="form-select">
                    <option value="">Tous les sexes</option>
                    <option value="M" <?= $filter_sexe === 'M' ? 'selected' : '' ?>>Homme</option>
                    <option value="F" <?= $filter_sexe === 'F' ? 'selected' : '' ?>>Femme</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="groupe_sanguin" class="form-select">
                    <option value="">Tous les groupes</option>
                    <option value="A+" <?= $filter_group === 'A+' ? 'selected' : '' ?>>A+</option>
                    <option value="A-" <?= $filter_group === 'A-' ? 'selected' : '' ?>>A-</option>
                    <option value="B+" <?= $filter_group === 'B+' ? 'selected' : '' ?>>B+</option>
                    <option value="B-" <?= $filter_group === 'B-' ? 'selected' : '' ?>>B-</option>
                    <option value="AB+" <?= $filter_group === 'AB+' ? 'selected' : '' ?>>AB+</option>
                    <option value="AB-" <?= $filter_group === 'AB-' ? 'selected' : '' ?>>AB-</option>
                    <option value="O+" <?= $filter_group === 'O+' ? 'selected' : '' ?>>O+</option>
                    <option value="O-" <?= $filter_group === 'O-' ? 'selected' : '' ?>>O-</option>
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

<div class="card">
    <div class="card-header">
        <i class="bi bi-list-ul"></i> <?= count($patients) ?> patient(s) trouvé(s)
    </div>
    <div class="card-body">
        <?php if(empty($patients)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Aucun patient trouvé.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>CIN</th>
                            <th>Nom Complet</th>
                            <th>Date Naissance</th>
                            <th>Sexe</th>
                            <th>Groupe Sanguin</th>
                            <th>Téléphone</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($patients as $p): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($p['cin']) ?></strong></td>
                                <td>
                                    <i class="bi bi-person"></i>
                                    <?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?>
                                </td>
                                <td><?= date('d/m/Y', strtotime($p['date_naissance'])) ?></td>
                                <td>
                                    <?php if($p['sexe'] === 'M'): ?>
                                        <span class="badge bg-info"><i class="bi bi-gender-male"></i> Homme</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning"><i class="bi bi-gender-female"></i> Femme</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-danger"><?= htmlspecialchars($p['groupe_sanguin']) ?></span>
                                </td>
                                <td><i class="bi bi-phone"></i> <?= htmlspecialchars($p['telephone']) ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="view_patient.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-info" title="Voir dossier patient">
                                            <i class="bi bi-eye"></i> Voir
                                        </a>
                                        <a href="edit_patient.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning" title="Modifier patient">
                                            <i class="bi bi-pencil"></i> Modif
                                        </a>
                                        <a href="delete_patient.php?id=<?= $p['id'] ?>" 
                                           class="btn btn-sm btn-danger delete-confirm" 
                                           title="Supprimer patient"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce patient ?')">
                                            <i class="bi bi-trash"></i> Supp
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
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