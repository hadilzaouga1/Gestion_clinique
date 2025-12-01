<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$id = intval($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT p.*, 
           COUNT(DISTINCT r.id) as total_rdv,
           COUNT(DISTINCT c.id) as total_consultations
    FROM patients p
    LEFT JOIN rendezvous r ON p.id = r.patient_id
    LEFT JOIN consultations c ON p.id = c.patient_id
    WHERE p.id = ?
    GROUP BY p.id
');
$stmt->execute([$id]);
$patient = $stmt->fetch();

if(!$patient){ 
    echo '<div class="alert alert-danger">Patient introuvable</div>'; 
    exit; 
}

// Récupérer les rendez-vous du patient
$stmt = $pdo->prepare('
    SELECT r.*, m.nom as medecin_nom, m.prenom as medecin_prenom, m.specialite
    FROM rendezvous r
    LEFT JOIN medecins m ON r.medecin_id = m.id
    WHERE r.patient_id = ?
    ORDER BY r.date DESC, r.heure DESC
    LIMIT 10
');
$stmt->execute([$id]);
$rendezvous = $stmt->fetchAll();

// Récupérer les consultations du patient
$stmt = $pdo->prepare('
    SELECT c.*, m.nom as medecin_nom, m.prenom as medecin_prenom
    FROM consultations c
    LEFT JOIN medecins m ON c.medecin_id = m.id
    WHERE c.patient_id = ?
    ORDER BY c.date DESC, c.heure DESC
    LIMIT 10
');
$stmt->execute([$id]);
$consultations = $stmt->fetchAll();

require '../includes/header.php';

// Calculer l'âge
$age = '';
if($patient['date_naissance']){
    $dob = new DateTime($patient['date_naissance']);
    $now = new DateTime();
    $age = $now->diff($dob)->y . ' ans';
}
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/mon_projet/gestion_clinique1/index.php">Accueil</a></li>
                    <li class="breadcrumb-item"><a href="/mon_projet/gestion_clinique1/patients/list_patients.php">Patients</a></li>
                    <li class="breadcrumb-item active">Détails Patient</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- En-tête avec actions -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2><i class="bi bi-person-circle"></i> <?= htmlspecialchars($patient['prenom'] . ' ' . $patient['nom']) ?></h2>
            <p class="text-muted">Dossier médical N° <?= str_pad($patient['id'], 6, '0', STR_PAD_LEFT) ?></p>
        </div>
        <div class="col-md-4 text-end">
            <a href="edit_patient.php?id=<?= $patient['id'] ?>" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Modifier
            </a>
            <a href="/mon_projet/gestion_clinique1/rendezvous/add_rendezvous.php?patient_id=<?= $patient['id'] ?>" class="btn btn-primary">
                <i class="bi bi-calendar-plus"></i> Nouveau RDV
            </a>
            <a href="/mon_projet/gestion_clinique1/consultations/add_consultation.php?patient_id=<?= $patient['id'] ?>" class="btn btn-success">
                <i class="bi bi-file-medical"></i> Consultation
            </a>
        </div>
    </div>

    <div class="row">
        <!-- Informations personnelles -->
        <div class="col-md-4 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-person-vcard"></i> Informations Personnelles</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <th width="40%">Nom complet :</th>
                            <td><?= htmlspecialchars($patient['prenom'] . ' ' . $patient['nom']) ?></td>
                        </tr>
                        <tr>
                            <th>CIN :</th>
                            <td><strong><?= htmlspecialchars($patient['cin']) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Date de naissance :</th>
                            <td><?= $patient['date_naissance'] ? date('d/m/Y', strtotime($patient['date_naissance'])) : '-' ?></td>
                        </tr>
                        <tr>
                            <th>Âge :</th>
                            <td><?= $age ?: '-' ?></td>
                        </tr>
                        <tr>
                            <th>Sexe :</th>
                            <td>
                                <?php if($patient['sexe'] === 'M'): ?>
                                    <span class="badge bg-info"><i class="bi bi-gender-male"></i> Homme</span>
                                <?php else: ?>
                                    <span class="badge bg-warning"><i class="bi bi-gender-female"></i> Femme</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Groupe sanguin :</th>
                            <td><span class="badge bg-danger"><?= htmlspecialchars($patient['groupe_sanguin'] ?? '-') ?></span></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Coordonnées -->
            <div class="card shadow-sm mt-3">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-telephone"></i> Coordonnées</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <tr>
                            <th width="40%">Téléphone :</th>
                            <td><?= htmlspecialchars($patient['telephone'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <th>Email :</th>
                            <td><?= htmlspecialchars($patient['email'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <th>Adresse :</th>
                            <td><?= htmlspecialchars($patient['adresse'] ?? '-') ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Contact d'urgence -->
            <?php if($patient['personne_contact'] || $patient['tel_contact']): ?>
            <div class="card shadow-sm mt-3">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-person-lines-fill"></i> Contact d'Urgence</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <?php if($patient['personne_contact']): ?>
                        <tr>
                            <th width="40%">Personne :</th>
                            <td><?= htmlspecialchars($patient['personne_contact']) ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if($patient['tel_contact']): ?>
                        <tr>
                            <th>Téléphone :</th>
                            <td><?= htmlspecialchars($patient['tel_contact']) ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Statistiques rapides -->
            <div class="card shadow-sm mt-3">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-graph-up"></i> Statistiques</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <h3 class="text-primary mb-0"><?= $patient['total_rdv'] ?></h3>
                            <small class="text-muted">Rendez-vous</small>
                        </div>
                        <div class="col-6 mb-3">
                            <h3 class="text-success mb-0"><?= $patient['total_consultations'] ?></h3>
                            <small class="text-muted">Consultations</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Historique et activité -->
        <div class="col-md-8">
            <!-- Informations médicales -->
            <?php if($patient['allergies'] || $patient['maladies_chroniques']): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Informations Médicales</h5>
                </div>
                <div class="card-body">
                    <?php if($patient['allergies']): ?>
                    <div class="mb-3">
                        <strong class="text-danger">Allergies :</strong>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($patient['allergies'])) ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if($patient['maladies_chroniques']): ?>
                    <div>
                        <strong>Maladies Chroniques :</strong>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($patient['maladies_chroniques'])) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Rendez-vous récents -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-calendar-event"></i> Rendez-vous Récents</h5>
                </div>
                <div class="card-body">
                    <?php if(empty($rendezvous)): ?>
                        <p class="text-muted text-center py-3">Aucun rendez-vous enregistré</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Heure</th>
                                        <th>Médecin</th>
                                        <th>Spécialité</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($rendezvous as $rdv): ?>
                                    <tr>
                                        <td><?= date('d/m/Y', strtotime($rdv['date'])) ?></td>
                                        <td><?= date('H:i', strtotime($rdv['heure'])) ?></td>
                                        <td>Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></td>
                                        <td><?= htmlspecialchars($rdv['specialite']) ?></td>
                                        <td>
                                            <?php
                                            $badges = [
                                                'En attente' => 'warning',
                                                'Confirmé' => 'info',
                                                'Terminé' => 'success',
                                                'Annulé' => 'danger'
                                            ];
                                            $badge = $badges[$rdv['statut']] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?= $badge ?>"><?= $rdv['statut'] ?></span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="/mon_projet/gestion_clinique1/rendezvous/view_rendezvous.php?id=<?= $rdv['id'] ?>" 
                                                   class="btn btn-info" 
                                                   title="Voir détails du rendez-vous">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="/mon_projet/gestion_clinique1/rendezvous/edit_rendezvous.php?id=<?= $rdv['id'] ?>" 
                                                   class="btn btn-warning" 
                                                   title="Modifier le rendez-vous">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="/mon_projet/gestion_clinique1/rendezvous/list_rendezvous.php?patient_id=<?= $patient['id'] ?>" class="btn btn-outline-primary">
                                Voir tous les rendez-vous
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Consultations récentes -->
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-file-medical-fill"></i> Consultations Récentes</h5>
                </div>
                <div class="card-body">
                    <?php if(empty($consultations)): ?>
                        <p class="text-muted text-center py-3">Aucune consultation enregistrée</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Médecin</th>
                                        <th>Diagnostic</th>
                                        <th>Montant</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($consultations as $consult): ?>
                                    <tr>
                                        <td><?= date('d/m/Y', strtotime($consult['date'])) ?></td>
                                        <td>Dr. <?= htmlspecialchars($consult['medecin_prenom'] . ' ' . $consult['medecin_nom']) ?></td>
                                        <td><?= htmlspecialchars(substr($consult['diagnostic'] ?? 'Non spécifié', 0, 50)) . (strlen($consult['diagnostic'] ?? '') > 50 ? '...' : '') ?></td>
                                        <td>
                                            <span class="badge bg-success"><?= number_format($consult['montant'] ?? 0, 2) ?> DT</span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="/mon_projet/gestion_clinique1/consultations/view_consultation.php?id=<?= $consult['id'] ?>" 
                                                   class="btn btn-info" 
                                                   title="Voir détails de la consultation">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="/mon_projet/gestion_clinique1/consultations/edit_consultation.php?id=<?= $consult['id'] ?>" 
                                                   class="btn btn-warning" 
                                                   title="Modifier la consultation">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="/mon_projet/gestion_clinique1/consultations/list_consultations.php?patient_id=<?= $patient['id'] ?>" class="btn btn-outline-success">
                                Voir toutes les consultations
                            </a>
                        </div>
                    <?php endif; ?>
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
.card-header {
    border-radius: 10px 10px 0 0 !important;
}
.table th {
    font-weight: 600;
    border-bottom: 2px solid #dee2e6;
}
.btn-group .btn {
    border-radius: 5px;
    margin: 0 2px;
}
</style>

<?php require '../includes/footer.php'; ?>