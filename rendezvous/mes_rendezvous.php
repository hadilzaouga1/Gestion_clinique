<?php
require_once __DIR__ . '/../includes/auth.php';
require_patient();
require_once __DIR__ . '/../db/dbconnect.php';

$patient_id = get_patient_id();

// Récupérer les rendez-vous du patient
$stmt = $pdo->prepare('
    SELECT r.*, 
           m.nom as medecin_nom, m.prenom as medecin_prenom, m.specialite,
           m.telephone as medecin_tel
    FROM rendezvous r
    LEFT JOIN medecins m ON r.medecin_id = m.id
    WHERE r.patient_id = ?
    ORDER BY r.date DESC, r.heure DESC
');
$stmt->execute([$patient_id]);
$rendezvous = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2><i class="bi bi-calendar-check"></i> Mes Rendez-vous</h2>
    </div>
</div>

<div class="card">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-list-ul"></i> Historique de mes rendez-vous</h5>
    </div>
    <div class="card-body">
        <?php if(empty($rendezvous)): ?>
            <div class="alert alert-info text-center">
                <i class="bi bi-info-circle"></i> Aucun rendez-vous trouvé.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Date</th>
                            <th>Heure</th>
                            <th>Médecin</th>
                            <th>Spécialité</th>
                            <th>Motif</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($rendezvous as $rdv): 
                            $status_colors = [
                                'En attente' => 'warning',
                                'Confirmé' => 'info',
                                'Terminé' => 'success',
                                'Annulé' => 'danger'
                            ];
                            $color = $status_colors[$rdv['statut']] ?? 'secondary';
                        ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($rdv['date'])) ?></td>
                                <td><?= date('H:i', strtotime($rdv['heure'])) ?></td>
                                <td>
                                    <strong>Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($rdv['specialite']) ?></td>
                                <td><?= htmlspecialchars($rdv['motif'] ?? 'Non spécifié') ?></td>
                                <td>
                                    <span class="badge bg-<?= $color ?>"><?= $rdv['statut'] ?></span>
                                </td>
                                <td>
                                    <a href="view_rendezvous.php?id=<?= $rdv['id'] ?>" class="btn btn-sm btn-info" title="Voir détails">
                                        <i class="bi bi-eye"></i> Voir
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>