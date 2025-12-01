<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/db/dbconnect.php';

// Statistiques pour le dashboard
$stats = [
    'total_patients' => $pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn(),
    'total_medecins' => $pdo->query('SELECT COUNT(*) FROM medecins')->fetchColumn(),
    'rdv_aujourd_hui' => $pdo->query('SELECT COUNT(*) FROM rendezvous WHERE DATE(date) = CURDATE()')->fetchColumn(),
    'total_consultations' => $pdo->query('SELECT COUNT(*) FROM consultations WHERE MONTH(date) = MONTH(CURDATE())')->fetchColumn(),
    'nouveaux_patients' => $pdo->query('SELECT COUNT(*) FROM patients WHERE MONTH(created_at) = MONTH(CURDATE())')->fetchColumn(),
];

// Prochains rendez-vous aujourd'hui
$rdv_aujourd_hui = $pdo->query('
    SELECT r.*, p.nom as patient_nom, p.prenom as patient_prenom, 
           m.nom as medecin_nom, m.prenom as medecin_prenom, m.specialite
    FROM rendezvous r
    LEFT JOIN patients p ON r.patient_id = p.id
    LEFT JOIN medecins m ON r.medecin_id = m.id
    WHERE DATE(r.date) = CURDATE() AND r.statut != "Annulé"
    ORDER BY r.heure
    LIMIT 5
')->fetchAll();

// Derniers avis
$derniers_avis = $pdo->query('
    SELECT a.*, p.prenom, p.nom 
    FROM avis a 
    LEFT JOIN patients p ON a.patient_id = p.id 
    ORDER BY a.created_at DESC 
    LIMIT 3
')->fetchAll();

// RDV par statut (pour le graphique)
$rdv_statuts = $pdo->query('
    SELECT statut, COUNT(*) as nb 
    FROM rendezvous 
    WHERE DATE(date) >= CURDATE()
    GROUP BY statut
')->fetchAll();

// Liste complète des spécialités disponibles dans la clinique
$toutes_specialites = [
    'Cardiologie',
    'Pédiatrie', 
    'Dermatologie',
    'Neurologie',
    'Orthopédie',
    'Ophtalmologie',
    'Gynécologie',
    'Radiologie',
    'Médecine Générale',
    'Chirurgie',
    'Dentiste'
];

// Récupérer les spécialités avec le nombre de médecins depuis la base
$specialites_db = $pdo->query('
    SELECT specialite, COUNT(*) as nb_medecins 
    FROM medecins 
    GROUP BY specialite
')->fetchAll(PDO::FETCH_KEY_PAIR);

// Combiner les spécialités disponibles avec les données de la base
$specialites = [];
foreach ($toutes_specialites as $specialite) {
    $specialites[] = [
        'specialite' => $specialite,
        'nb_medecins' => $specialites_db[$specialite] ?? 0
    ];
}

require __DIR__ . '/includes/header.php';
?>

<!-- Message de bienvenue -->
<div class="alert alert-primary alert-dismissible fade show" role="alert">
    <h4 class="alert-heading">
        <i class="bi bi-sun"></i> Bonjour, <?= get_user_name() ?> !
    </h4>
    <p class="mb-0">
        Bienvenue sur votre tableau de bord. Aujourd'hui : <?= date('l d F Y') ?>
    </p>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>

<!-- Statistiques principales -->
<div class="row mb-4">
    <!-- MASQUÉ POUR PATIENTS : Bloc Patients Enregistrés -->
    <?php if(!is_patient()): ?>
    <div class="col-md-3">
        <div class="card text-white h-100" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="card-body text-center">
                <i class="bi bi-people-fill" style="font-size: 3rem;"></i>
                <h2 class="mt-3"><?= $stats['total_patients'] ?></h2>
                <p class="mb-1">Patients Enregistrés</p>
                <small>+<?= $stats['nouveaux_patients'] ?> ce mois</small>
                <hr style="border-color: rgba(255,255,255,0.3);">
                <a href="/mon_projet/gestion_clinique1/patients/list_patients.php" class="btn btn-light btn-sm">
                    <i class="bi bi-eye"></i> Voir tous
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="col-md-3">
        <div class="card text-white h-100" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
            <div class="card-body text-center">
                <i class="bi bi-person-badge-fill" style="font-size: 3rem;"></i>
                <h2 class="mt-3"><?= $stats['total_medecins'] ?></h2>
                <p class="mb-1">Médecins</p>
                <small>Équipe médicale</small>
                <hr style="border-color: rgba(255,255,255,0.3);">
                <a href="/mon_projet/gestion_clinique1/medecins/list_medecins.php" class="btn btn-light btn-sm">
                    <i class="bi bi-eye"></i> Voir tous
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-white h-100" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
            <div class="card-body text-center">
                <i class="bi bi-calendar-check-fill" style="font-size: 3rem;"></i>
                <h2 class="mt-3"><?= $stats['rdv_aujourd_hui'] ?></h2>
                <p class="mb-1">RDV Aujourd'hui</p>
                <small><?= date('d/m/Y') ?></small>
                <hr style="border-color: rgba(255,255,255,0.3);">
                <a href="/mon_projet/gestion_clinique1/rendezvous/list_rendezvous.php" class="btn btn-light btn-sm">
                    <i class="bi bi-calendar"></i> Planning
                </a>
            </div>
        </div>
    </div>
    
    <!-- MASQUÉ POUR PATIENTS : Bloc Consultations -->
    <?php if(!is_patient()): ?>
    <div class="col-md-3">
        <div class="card text-white h-100" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
            <div class="card-body text-center">
                <i class="bi bi-file-medical-fill" style="font-size: 3rem;"></i>
                <h2 class="mt-3"><?= $stats['total_consultations'] ?></h2>
                <p class="mb-1">Consultations</p>
                <small>Ce mois</small>
                <hr style="border-color: rgba(255,255,255,0.3);">
                <a href="/mon_projet/gestion_clinique1/consultations/list_consultations.php" class="btn btn-light btn-sm">
                    <i class="bi bi-eye"></i> Historique
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Cartes de spécialités -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-heart-pulse-fill"></i> Nos Spécialités Médicales
                <span class="badge bg-primary float-end"><?= count($specialites) ?> spécialités</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php 
                    $specialite_colors = [
                        'Cardiologie' => ['border' => '#007bff', 'bg' => '#e3f2fd', 'icon' => 'bi-heart-pulse'],
                        'Pédiatrie' => ['border' => '#28a745', 'bg' => '#e8f5e8', 'icon' => 'bi-heart'],
                        'Dermatologie' => ['border' => '#ff6b6b', 'bg' => '#ffeaea', 'icon' => 'bi-droplet'],
                        'Neurologie' => ['border' => '#6f42c1', 'bg' => '#f0e6ff', 'icon' => 'bi-cpu'],
                        'Orthopédie' => ['border' => '#fd7e14', 'bg' => '#fff3e0', 'icon' => 'bi-bandaid'],
                        'Ophtalmologie' => ['border' => '#20c997', 'bg' => '#e0f2f1', 'icon' => 'bi-eye'],
                        'Gynécologie' => ['border' => '#e83e8c', 'bg' => '#fce4ec', 'icon' => 'bi-gender-female'],
                        'Radiologie' => ['border' => '#6c757d', 'bg' => '#f8f9fa', 'icon' => 'bi-camera'],
                        'Médecine Générale' => ['border' => '#17a2b8', 'bg' => '#e3f2fd', 'icon' => 'bi-person-plus'],
                        'Chirurgie' => ['border' => '#dc3545', 'bg' => '#ffebee', 'icon' => 'bi-scissors'],
                        'Dentiste' => ['border' => '#6a11cb', 'bg' => '#f0e6ff', 'icon' => 'bi-tooth-fill'],
                    ];
                    
                    foreach($specialites as $specialite): 
                        $color = $specialite_colors[$specialite['specialite']] ?? 
                                ['border' => '#6c757d', 'bg' => '#f8f9fa', 'icon' => 'bi-heart'];
                        $has_doctors = $specialite['nb_medecins'] > 0;
                    ?>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <div class="card specialty-card h-100" 
                                 style="border-left: 4px solid <?= $color['border'] ?>; background-color: <?= $color['bg'] ?>; 
                                        <?= !$has_doctors ? 'opacity: 0.7;' : '' ?>">
                                <div class="card-body text-center">
                                    <i class="<?= $color['icon'] ?>" 
                                       style="font-size: 2rem; color: <?= $color['border'] ?>;"></i>
                                    <h5 class="card-title mt-2"><?= htmlspecialchars($specialite['specialite']) ?></h5>
                                    <p class="card-text">
                                        <span class="badge rounded-pill" 
                                              style="background-color: <?= $color['border'] ?>; color: white;">
                                            <?= $specialite['nb_medecins'] ?> médecin<?= $specialite['nb_medecins'] > 1 ? 's' : '' ?>
                                        </span>
                                    </p>
                                    <?php if($has_doctors): ?>
                                        <a href="/mon_projet/gestion_clinique1/medecins/list_medecins.php?specialite=<?= urlencode($specialite['specialite']) ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            Voir les médecins
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-secondary" disabled>
                                            <i class="bi bi-person-x-fill"></i> Aucun médecin
                                        </button>
                                        <small class="text-muted d-block mt-1">Spécialité disponible</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Légende -->
                <div class="mt-4 p-3 bg-light rounded">
                    <div class="row text-center">
                        <div class="col-md-4">
                            <i class="bi bi-circle-fill text-success"></i> <small>Spécialité active</small>
                        </div>
                        <div class="col-md-4">
                            <i class="bi bi-circle-fill text-secondary" style="opacity: 0.7;"></i> <small>Spécialité disponible</small>
                        </div>
                        <div class="col-md-4">
                            <i class="bi bi-person-plus text-primary"></i> <small>Recrutement ouvert</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Rendez-vous d'aujourd'hui -->
    <div class="col-md-8 mb-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-calendar-day-fill"></i> Rendez-vous d'Aujourd'hui
                <span class="badge bg-primary float-end"><?= count($rdv_aujourd_hui) ?></span>
            </div>
            <div class="card-body">
                <?php if(empty($rdv_aujourd_hui)): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-calendar-x" style="font-size: 3rem; color: #ddd;"></i>
                        <p class="text-muted mt-3">Aucun rendez-vous prévu aujourd'hui</p>
                        <a href="/mon_projet/gestion_clinique1/rendezvous/add_rendezvous.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Planifier un RDV
                        </a>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach($rdv_aujourd_hui as $rdv): 
                            $status_colors = [
                                'En attente' => 'warning',
                                'Confirmé' => 'info',
                                'Terminé' => 'success',
                            ];
                            $color = $status_colors[$rdv['statut']] ?? 'secondary';
                        ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1">
                                            <span class="badge bg-<?= $color ?> me-2"><?= date('H:i', strtotime($rdv['heure'])) ?></span>
                                            <i class="bi bi-person-circle"></i>
                                            <?= htmlspecialchars($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?>
                                        </h6>
                                        <p class="mb-1">
                                            <small class="text-muted">
                                                <i class="bi bi-person-badge"></i>
                                                Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?> 
                                                - <?= htmlspecialchars($rdv['specialite']) ?>
                                            </small>
                                        </p>
                                        <?php if($rdv['motif']): ?>
                                            <small><i class="bi bi-chat-left-text"></i> <?= htmlspecialchars($rdv['motif']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <span class="badge bg-<?= $color ?>"><?= $rdv['statut'] ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="card-footer text-center">
                        <a href="/mon_projet/gestion_clinique1/rendezvous/list_rendezvous.php" class="btn btn-outline-primary">
                            <i class="bi bi-calendar-range"></i> Voir tout le planning
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Actions rapides -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-lightning-fill"></i> Actions Rapides
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <?php if(is_patient()): ?>
                        <!-- Actions pour PATIENTS uniquement -->
                        <a href="/mon_projet/gestion_clinique1/patients/mon_dossier.php" class="btn btn-primary">
                            <i class="bi bi-file-person"></i> Mon Dossier Médical
                        </a>
                        <a href="/mon_projet/gestion_clinique1/rendezvous/add_rendezvous.php" class="btn btn-success">
                            <i class="bi bi-calendar-plus"></i> Prendre RDV
                        </a>
                        <a href="/mon_projet/gestion_clinique1/avis/add_avis.php" class="btn btn-warning">
                            <i class="bi bi-star-fill"></i> Laisser un Avis
                        </a>
                    <?php else: ?>
                        <!-- Actions pour MEDECINS et ADMIN -->
                        <a href="/mon_projet/gestion_clinique1/patients/add_patient.php" class="btn btn-primary">
                            <i class="bi bi-person-plus"></i> Nouveau Patient
                        </a>
                        <a href="/mon_projet/gestion_clinique1/rendezvous/add_rendezvous.php" class="btn btn-success">
                            <i class="bi bi-calendar-plus"></i> Nouveau RDV
                        </a>
                        <a href="/mon_projet/gestion_clinique1/consultations/add_consultation.php" class="btn btn-info">
                            <i class="bi bi-file-medical"></i> Nouvelle Consultation
                        </a>
                        <a href="/mon_projet/gestion_clinique1/avis/add_avis.php" class="btn btn-warning">
                            <i class="bi bi-star-fill"></i> Laisser un Avis
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Derniers avis -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-star-fill"></i> Derniers Avis Patients
            </div>
            <div class="card-body">
                <?php if(empty($derniers_avis)): ?>
                    <p class="text-muted small">Aucun avis pour le moment</p>
                <?php else: ?>
                    <?php foreach($derniers_avis as $avis): ?>
                        <div class="mb-3 p-2 bg-light rounded">
                            <strong class="small">
                                <i class="bi bi-person-circle"></i>
                                <?= htmlspecialchars($avis['prenom'] . ' ' . $avis['nom']) ?>
                            </strong>
                            <?php if($avis['evaluation']): ?>
                                <div class="mb-1">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi bi-star<?= $i <= $avis['evaluation'] ? '-fill' : '' ?> text-warning" style="font-size: 0.8rem;"></i>
                                    <?php endfor; ?>
                                </div>
                            <?php endif; ?>
                            <p class="small mb-1"><?= htmlspecialchars(substr($avis['note'], 0, 80)) ?>...</p>
                            <small class="text-muted"><?= date('d/m/Y', strtotime($avis['created_at'])) ?></small>
                        </div>
                    <?php endforeach; ?>
                    <div class="text-center">
                        <a href="/mon_projet/gestion_clinique1/avis/list_avis.php" class="btn btn-sm btn-outline-primary">
                            Voir tous les avis
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Liens rapides -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-grid-3x3-gap-fill"></i> Modules de Gestion
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <?php if(!is_patient()): ?>
                    <div class="col-md-2 col-6 mb-3">
                        <a href="/mon_projet/gestion_clinique1/patients/list_patients.php" class="text-decoration-none">
                            <div class="p-3 bg-light rounded">
                                <i class="bi bi-people-fill" style="font-size: 2rem; color: #667eea;"></i>
                                <p class="mb-0 mt-2 small"><strong>Patients</strong></p>
                            </div>
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <a href="/mon_projet/gestion_clinique1/medecins/list_medecins.php" class="text-decoration-none">
                            <div class="p-3 bg-light rounded">
                                <i class="bi bi-person-badge-fill" style="font-size: 2rem; color: #f5576c;"></i>
                                <p class="mb-0 mt-2 small"><strong>Médecins</strong></p>
                            </div>
                        </a>
                    </div>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <a href="/mon_projet/gestion_clinique1/rendezvous/list_rendezvous.php" class="text-decoration-none">
                            <div class="p-3 bg-light rounded">
                                <i class="bi bi-calendar-check-fill" style="font-size: 2rem; color: #00f2fe;"></i>
                                <p class="mb-0 mt-2 small"><strong>RDV</strong></p>
                            </div>
                        </a>
                    </div>
                    
                    <?php if(!is_patient()): ?>
                    <div class="col-md-2 col-6 mb-3">
                        <a href="/mon_projet/gestion_clinique1/consultations/list_consultations.php" class="text-decoration-none">
                            <div class="p-3 bg-light rounded">
                                <i class="bi bi-file-medical-fill" style="font-size: 2rem; color: #38f9d7;"></i>
                                <p class="mb-0 mt-2 small"><strong>Consultations</strong></p>
                            </div>
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <div class="col-md-2 col-6 mb-3">
                        <a href="/mon_projet/gestion_clinique1/avis/list_avis.php" class="text-decoration-none">
                            <div class="p-3 bg-light rounded">
                                <i class="bi bi-star-fill" style="font-size: 2rem; color: #ffc107;"></i>
                                <p class="mb-0 mt-2 small"><strong>Avis</strong></p>
                            </div>
                        </a>
                    </div>
                    
                    <?php if(!is_patient()): ?>
                    <div class="col-md-2 col-6 mb-3">
                        <a href="/mon_projet/gestion_clinique1/statistiques/dashboard.php" class="text-decoration-none">
                            <div class="p-3 bg-light rounded">
                                <i class="bi bi-graph-up-arrow" style="font-size: 2rem; color: #28a745;"></i>
                                <p class="mb-0 mt-2 small"><strong>Statistiques</strong></p>
                            </div>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
setlocale(LC_TIME, 'fr_FR.UTF-8', 'fr_FR', 'fra');
?>

<?php require __DIR__ . '/includes/footer.php'; ?>