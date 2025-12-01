<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$id = intval($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT m.*, COUNT(DISTINCT r.id) as nb_rdv,
           COUNT(DISTINCT c.id) as nb_consultations
    FROM medecins m
    LEFT JOIN rendezvous r ON m.id = r.medecin_id
    LEFT JOIN consultations c ON m.id = c.medecin_id
    WHERE m.id = ?
    GROUP BY m.id
');
$stmt->execute([$id]);
$medecin = $stmt->fetch();

if(!$medecin){ 
    echo '<div class="alert alert-danger">Médecin introuvable</div>'; 
    exit; 
}

// Rendez-vous du médecin (prochains)
$rdv_medecin = $pdo->prepare('
    SELECT r.*, p.nom as patient_nom, p.prenom as patient_prenom, p.telephone
    FROM rendezvous r
    LEFT JOIN patients p ON r.patient_id = p.id
    WHERE r.medecin_id = ? AND r.date >= CURDATE()
    ORDER BY r.date, r.heure
    LIMIT 5
');
$rdv_medecin->execute([$id]);

// Consultations récentes du médecin
$consultations_medecin = $pdo->prepare('
    SELECT c.*, p.nom as patient_nom, p.prenom as patient_prenom
    FROM consultations c
    LEFT JOIN patients p ON c.patient_id = p.id
    WHERE c.medecin_id = ?
    ORDER BY c.date DESC, c.heure DESC
    LIMIT 5
');
$consultations_medecin->execute([$id]);

require '../includes/header.php';
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/mon_projet/gestion_clinique1/index.php">Accueil</a></li>
                    <li class="breadcrumb-item"><a href="/mon_projet/gestion_clinique1/medecins/list_medecins.php">Médecins</a></li>
                    <li class="breadcrumb-item active">Profil Médecin</li>
                </ol>
            </nav>
        </div>
        <div class="col text-end">
            <a href="edit_medecin.php?id=<?= $id ?>" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Modifier
            </a>
            <a href="list_medecins.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-10 mx-auto">
            <div class="card shadow medecin-profile-card">
                <div class="card-header bg-primary text-white rdv-card-header">
                    <h3 class="mb-0">
                        <i class="bi bi-person-badge"></i> Dr. <?= htmlspecialchars($medecin['prenom'] . ' ' . $medecin['nom']) ?>
                    </h3>
                </div>
                <div class="card-body">
                    <!-- Informations principales -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card dashboard-card">
                                <div class="card-header bg-light rdv-card-header">
                                    <h5 class="mb-0"><i class="bi bi-clipboard-pulse"></i> Informations Professionnelles</h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm">
                                        <tr>
                                            <th width="40%">Spécialité :</th>
                                            <td><span class="badge bg-info fs-6"><?= htmlspecialchars($medecin['specialite']) ?></span></td>
                                        </tr>
                                        <tr>
                                            <th>Tarif consultation :</th>
                                            <td><strong><?= number_format($medecin['tarif_consultation'], 2) ?> DT</strong></td>
                                        </tr>
                                        <tr>
                                            <th>Total RDV :</th>
                                            <td><span class="badge bg-primary"><?= $medecin['nb_rdv'] ?> rendez-vous</span></td>
                                        </tr>
                                        <tr>
                                            <th>Total consultations :</th>
                                            <td><span class="badge bg-success"><?= $medecin['nb_consultations'] ?> consultations</span></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card dashboard-card">
                                <div class="card-header bg-light rdv-card-header">
                                    <h5 class="mb-0"><i class="bi bi-telephone"></i> Coordonnées</h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm">
                                        <tr>
                                            <th width="40%">Téléphone :</th>
                                            <td><?= htmlspecialchars($medecin['telephone']) ?></td>
                                        </tr>
                                        <tr>
                                            <th>Email :</th>
                                            <td><?= htmlspecialchars($medecin['email']) ?></td>
                                        </tr>
                                        <?php if($medecin['adresse']): ?>
                                        <tr>
                                            <th>Adresse :</th>
                                            <td><?= htmlspecialchars($medecin['adresse']) ?></td>
                                        </tr>
                                        <?php endif; ?>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Disponibilités -->
                    <?php if($medecin['disponibilite']): ?>
                    <div class="card mb-4 dashboard-card">
                        <div class="card-header bg-warning text-dark rdv-card-header">
                            <h5 class="mb-0"><i class="bi bi-clock"></i> Disponibilités</h5>
                        </div>
                        <div class="card-body">
                            <p class="mb-0"><?= nl2br(htmlspecialchars($medecin['disponibilite'])) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="card rdv-card">
                                <div class="card-header bg-info text-white rdv-card-header">
                                    <h5 class="mb-0"><i class="bi bi-calendar-event"></i> Prochains Rendez-vous</h5>
                                </div>
                                <div class="card-body">
                                    <?php 
                                    $rdv_list = $rdv_medecin->fetchAll();
                                    if(empty($rdv_list)): ?>
                                        <p class="text-muted text-center py-3">Aucun rendez-vous à venir</p>
                                    <?php else: ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach($rdv_list as $rdv): 
                                                $status_colors = [
                                                    'En attente' => 'warning',
                                                    'Confirmé' => 'info',
                                                    'Terminé' => 'success',
                                                    'Annulé' => 'danger'
                                                ];
                                                $color = $status_colors[$rdv['statut']] ?? 'secondary';
                                            ?>
                                                <div class="list-group-item">
                                                    <div class="d-flex w-100 justify-content-between align-items-start">
                                                        <div>
                                                            <h6 class="mb-1"><?= htmlspecialchars($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></h6>
                                                            <p class="mb-1 small">
                                                                <i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($rdv['date'])) ?>
                                                                <br>
                                                                <i class="bi bi-clock"></i> <?= date('H:i', strtotime($rdv['heure'])) ?>
                                                            </p>
                                                            <?php if($rdv['motif']): ?>
                                                                <small class="text-muted"><?= htmlspecialchars($rdv['motif']) ?></small>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="btn-group btn-group-sm" role="group">
                                                            <a href="/mon_projet/gestion_clinique1/rendezvous/view_rendezvous.php?id=<?= $rdv['id'] ?>" 
                                                               class="btn btn-info btn-sm" 
                                                               title="Voir RDV">
                                                                <i class="bi bi-eye"></i>
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="text-center mt-3">
                                            <a href="/mon_projet/gestion_clinique1/rendezvous/list_rendezvous.php?medecin_id=<?= $id ?>" class="btn btn-sm btn-outline-info">
                                                Voir tous les RDV
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card rdv-card">
                                <div class="card-header bg-success text-white rdv-card-header">
                                    <h5 class="mb-0"><i class="bi bi-file-medical"></i> Consultations Récentes</h5>
                                </div>
                                <div class="card-body">
                                    <?php 
                                    $consult_list = $consultations_medecin->fetchAll();
                                    if(empty($consult_list)): ?>
                                        <p class="text-muted text-center py-3">Aucune consultation enregistrée</p>
                                    <?php else: ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach($consult_list as $consult): ?>
                                                <div class="list-group-item">
                                                    <div class="d-flex w-100 justify-content-between align-items-start">
                                                        <div>
                                                            <h6 class="mb-1"><?= htmlspecialchars($consult['patient_prenom'] . ' ' . $consult['patient_nom']) ?></h6>
                                                            <p class="mb-1 small">
                                                                <i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($consult['date'])) ?>
                                                            </p>
                                                            <small class="text-muted">
                                                                <?= htmlspecialchars(substr($consult['diagnostic'] ?? 'Non spécifié', 0, 60)) ?>
                                                                <?= strlen($consult['diagnostic'] ?? '') > 60 ? '...' : '' ?>
                                                            </small>
                                                        </div>
                                                        <div class="btn-group btn-group-sm" role="group">
                                                            <a href="/mon_projet/gestion_clinique1/consultations/view_consultation.php?id=<?= $consult['id'] ?>" 
                                                               class="btn btn-info btn-sm" 
                                                               title="Voir consultation">
                                                                <i class="bi bi-eye"></i>
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="text-center mt-3">
                                            <a href="/mon_projet/gestion_clinique1/consultations/list_consultations.php?medecin_id=<?= $id ?>" class="btn btn-sm btn-outline-success">
                                                Voir toutes les consultations
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-center">
                    <a href="edit_medecin.php?id=<?= $id ?>" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Modifier le profil
                    </a>
                    <a href="list_medecins.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Retour à la liste
                    </a>
                    <a href="/mon_projet/gestion_clinique1/rendezvous/add_rendezvous.php?medecin_id=<?= $id ?>" class="btn btn-primary">
                        <i class="bi bi-calendar-plus"></i> Nouveau RDV
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>