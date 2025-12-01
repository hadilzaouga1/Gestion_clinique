<?php
require_once __DIR__ . '/../includes/auth.php';
require_patient();
require_once __DIR__ . '/../db/dbconnect.php';

$patient_id = get_patient_id();

// Récupérer les informations du patient
$stmt = $pdo->prepare('SELECT * FROM patients WHERE id = ?');
$stmt->execute([$patient_id]);
$patient = $stmt->fetch();

// Récupérer les rendez-vous à venir du patient
$rdv_stmt = $pdo->prepare('
    SELECT r.*, m.nom as medecin_nom, m.prenom as medecin_prenom, m.specialite
    FROM rendezvous r
    LEFT JOIN medecins m ON r.medecin_id = m.id
    WHERE r.patient_id = ? AND r.date >= CURDATE()
    ORDER BY r.date, r.heure
    LIMIT 5
');
$rdv_stmt->execute([$patient_id]);
$rendezvous = $rdv_stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2><i class="bi bi-file-person"></i> Mon Dossier Médical</h2>
        <p class="text-muted">Informations personnelles et médicales</p>
    </div>
</div>

<div class="row">
    <!-- Informations personnelles -->
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-person"></i> Informations Personnelles</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless">
                    <tr>
                        <th width="40%">Nom:</th>
                        <td><?= htmlspecialchars($patient['nom']) ?></td>
                    </tr>
                    <tr>
                        <th>Prénom:</th>
                        <td><?= htmlspecialchars($patient['prenom']) ?></td>
                    </tr>
                    <tr>
                        <th>CIN:</th>
                        <td><?= htmlspecialchars($patient['cin']) ?></td>
                    </tr>
                    <tr>
                        <th>Date de naissance:</th>
                        <td><?= date('d/m/Y', strtotime($patient['date_naissance'])) ?></td>
                    </tr>
                    <tr>
                        <th>Sexe:</th>
                        <td><?= $patient['sexe'] === 'M' ? 'Masculin' : 'Féminin' ?></td>
                    </tr>
                    <tr>
                        <th>Groupe sanguin:</th>
                        <td><span class="badge bg-danger"><?= htmlspecialchars($patient['groupe_sanguin']) ?></span></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Informations médicales -->
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-heart-pulse"></i> Informations Médicales</h5>
            </div>
            <div class="card-body">
                <?php if($patient['allergies']): ?>
                    <div class="mb-3">
                        <strong>Allergies:</strong>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($patient['allergies'])) ?></p>
                    </div>
                <?php else: ?>
                    <p class="text-muted">Aucune allergie déclarée</p>
                <?php endif; ?>
                
                <?php if($patient['maladies_chroniques']): ?>
                    <div class="mb-3">
                        <strong>Maladies chroniques:</strong>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($patient['maladies_chroniques'])) ?></p>
                    </div>
                <?php else: ?>
                    <p class="text-muted">Aucune maladie chronique déclarée</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-telephone"></i> Coordonnées</h5>
            </div>
            <div class="card-body">
                <p><strong>Téléphone:</strong> <?= htmlspecialchars($patient['telephone']) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($patient['email']) ?></p>
                <p><strong>Adresse:</strong> <?= htmlspecialchars($patient['adresse']) ?></p>
                <?php if($patient['personne_contact']): ?>
                    <p><strong>Contact d'urgence:</strong> <?= htmlspecialchars($patient['personne_contact']) ?></p>
                    <p><strong>Téléphone contact:</strong> <?= htmlspecialchars($patient['tel_contact']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Rendez-vous à venir -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="bi bi-calendar-event"></i> Mes Prochains Rendez-vous</h5>
            </div>
            <div class="card-body">
                <?php if(empty($rendezvous)): ?>
                    <p class="text-muted text-center">Aucun rendez-vous à venir.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Heure</th>
                                    <th>Médecin</th>
                                    <th>Spécialité</th>
                                    <th>Motif</th>
                                    <th>Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($rendezvous as $rdv): ?>
                                    <tr>
                                        <td><?= date('d/m/Y', strtotime($rdv['date'])) ?></td>
                                        <td><?= date('H:i', strtotime($rdv['heure'])) ?></td>
                                        <td>Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></td>
                                        <td><?= htmlspecialchars($rdv['specialite']) ?></td>
                                        <td><?= htmlspecialchars($rdv['motif'] ?? 'Non spécifié') ?></td>
                                        <td>
                                            <span class="badge bg-<?= $rdv['statut'] === 'Confirmé' ? 'success' : 'warning' ?>">
                                                <?= $rdv['statut'] ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <a href="/mon_projet/gestion_clinique1/rendezvous/mes_rendezvous.php" class="btn btn-primary">
                            Voir tous mes rendez-vous
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>