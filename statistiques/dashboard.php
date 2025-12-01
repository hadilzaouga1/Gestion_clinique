<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

// Gestion des erreurs pour les requêtes
try {
    // Statistiques globales avec gestion d'erreurs
    $stats = [
        'total_patients' => $pdo->query('SELECT COUNT(*) FROM patients')->fetchColumn(),
        'total_medecins' => $pdo->query('SELECT COUNT(*) FROM medecins')->fetchColumn(),
        'rdv_aujourd_hui' => $pdo->query('SELECT COUNT(*) FROM rendezvous WHERE DATE(date) = CURDATE()')->fetchColumn(),
        'rdv_semaine' => $pdo->query('SELECT COUNT(*) FROM rendezvous WHERE YEARWEEK(date) = YEARWEEK(CURDATE())')->fetchColumn(),
    ];

    // Tentative de récupération des consultations - avec fallback si la table n'existe pas
    try {
        $stats['consultations_mois'] = $pdo->query('SELECT COUNT(*) FROM consultations WHERE MONTH(date) = MONTH(CURDATE())')->fetchColumn();
    } catch (PDOException $e) {
        // Si la table consultations n'existe pas, utiliser les rendezvous comme alternative
        $stats['consultations_mois'] = $pdo->query('SELECT COUNT(*) FROM rendezvous WHERE MONTH(date) = MONTH(CURDATE()) AND statut = "Terminé"')->fetchColumn();
    }

    // Nouveaux patients ce mois
    $nouveaux_patients = $pdo->query('SELECT COUNT(*) FROM patients WHERE MONTH(created_at) = MONTH(CURDATE())')->fetchColumn();

    // Rendez-vous par statut
    $rdv_statuts = $pdo->query('SELECT statut, COUNT(*) as nb FROM rendezvous WHERE DATE(date) >= CURDATE() GROUP BY statut')->fetchAll();

    // Top 5 médecins avec le plus de RDV
    $top_medecins = $pdo->query('
        SELECT m.nom, m.prenom, m.specialite, COUNT(r.id) as nb_rdv
        FROM medecins m
        LEFT JOIN rendezvous r ON m.id = r.medecin_id
        GROUP BY m.id
        ORDER BY nb_rdv DESC
        LIMIT 5
    ')->fetchAll();

    // Consultations par mois (6 derniers mois) - avec fallback
    try {
        $consultations_mois = $pdo->query('
            SELECT DATE_FORMAT(date, "%Y-%m") as mois, COUNT(*) as nb
            FROM consultations
            WHERE date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY mois
            ORDER BY mois
        ')->fetchAll();
    } catch (PDOException $e) {
        // Fallback: utiliser les rendezvous terminés
        $consultations_mois = $pdo->query('
            SELECT DATE_FORMAT(date, "%Y-%m") as mois, COUNT(*) as nb
            FROM rendezvous
            WHERE date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            AND statut = "Terminé"
            GROUP BY mois
            ORDER BY mois
        ')->fetchAll();
    }

    // Répartition patients par sexe
    $patients_sexe = $pdo->query('SELECT sexe, COUNT(*) as nb FROM patients GROUP BY sexe')->fetchAll();

    // Prochains rendez-vous
    $prochains_rdv = $pdo->query('
        SELECT r.*, p.nom as patient_nom, p.prenom as patient_prenom, 
               m.nom as medecin_nom, m.prenom as medecin_prenom
        FROM rendezvous r
        LEFT JOIN patients p ON r.patient_id = p.id
        LEFT JOIN medecins m ON r.medecin_id = m.id
        WHERE r.date >= CURDATE()
        ORDER BY r.date, r.heure
        LIMIT 5
    ')->fetchAll();

} catch (PDOException $e) {
    // Log l'erreur mais ne pas bloquer l'affichage
    error_log("Erreur dashboard: " . $e->getMessage());
    $stats = ['total_patients' => 0, 'total_medecins' => 0, 'rdv_aujourd_hui' => 0, 'rdv_semaine' => 0, 'consultations_mois' => 0];
    $nouveaux_patients = 0;
    $rdv_statuts = [];
    $top_medecins = [];
    $consultations_mois = [];
    $patients_sexe = [];
    $prochains_rdv = [];
}

require __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <h2><i class="bi bi-graph-up-arrow"></i> Tableau de Bord & Statistiques</h2>
            <p class="text-muted">Vue d'ensemble de votre clinique</p>
        </div>
    </div>

    <!-- Statistiques principales -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card stat-card-primary">
                <div class="card-body text-center">
                    <i class="bi bi-people-fill"></i>
                    <h3 class="mt-2"><?= $stats['total_patients'] ?></h3>
                    <p class="mb-0">Patients</p>
                    <small>+<?= $nouveaux_patients ?> ce mois</small>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="stat-card stat-card-secondary">
                <div class="card-body text-center">
                    <i class="bi bi-person-badge-fill"></i>
                    <h3 class="mt-2"><?= $stats['total_medecins'] ?></h3>
                    <p class="mb-0">Médecins</p>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="stat-card stat-card-info">
                <div class="card-body text-center">
                    <i class="bi bi-calendar-check-fill"></i>
                    <h3 class="mt-2"><?= $stats['rdv_aujourd_hui'] ?></h3>
                    <p class="mb-0">RDV Aujourd'hui</p>
                    <small><?= $stats['rdv_semaine'] ?> cette semaine</small>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="stat-card stat-card-success">
                <div class="card-body text-center">
                    <i class="bi bi-file-medical-fill"></i>
                    <h3 class="mt-2"><?= $stats['consultations_mois'] ?></h3>
                    <p class="mb-0">Consultations</p>
                    <small>Ce mois</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Prochains rendez-vous -->
        <div class="col-md-6 mb-4">
            <div class="card dashboard-card">
                <div class="card-header">
                    <i class="bi bi-calendar-event"></i> Prochains Rendez-vous
                </div>
                <div class="card-body">
                    <?php if(empty($prochains_rdv)): ?>
                        <p class="text-muted">Aucun rendez-vous à venir</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach($prochains_rdv as $rdv): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">
                                            <?= htmlspecialchars($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?>
                                        </h6>
                                        <small><?= date('d/m/Y', strtotime($rdv['date'])) ?></small>
                                    </div>
                                    <p class="mb-1">
                                        <small>
                                            <i class="bi bi-clock"></i> <?= date('H:i', strtotime($rdv['heure'])) ?> - 
                                            Dr. <?= htmlspecialchars($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?>
                                        </small>
                                    </p>
                                    <span class="badge bg-<?= $rdv['statut'] === 'Confirmé' ? 'success' : ($rdv['statut'] === 'Terminé' ? 'info' : 'warning') ?>">
                                        <?= $rdv['statut'] ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Top médecins -->
        <div class="col-md-6 mb-4">
            <div class="card dashboard-card">
                <div class="card-header">
                    <i class="bi bi-star-fill"></i> Top 5 Médecins
                </div>
                <div class="card-body">
                    <?php if(empty($top_medecins)): ?>
                        <p class="text-muted">Aucune donnée disponible</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach($top_medecins as $index => $med): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-primary rounded-circle me-2"><?= $index + 1 ?></span>
                                        <strong>Dr. <?= htmlspecialchars($med['prenom'] . ' ' . $med['nom']) ?></strong>
                                        <br>
                                        <small class="text-muted"><?= htmlspecialchars($med['specialite']) ?></small>
                                    </div>
                                    <span class="badge bg-info rounded-pill">
                                        <?= $med['nb_rdv'] ?> RDV
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Rendez-vous par statut -->
        <div class="col-md-4 mb-4">
            <div class="card dashboard-card">
                <div class="card-header">
                    <i class="bi bi-pie-chart-fill"></i> RDV par Statut
                </div>
                <div class="card-body">
                    <?php if(empty($rdv_statuts)): ?>
                        <p class="text-muted">Aucun rendez-vous à venir</p>
                    <?php else: 
                        $total_rdv = array_sum(array_column($rdv_statuts, 'nb'));
                        foreach($rdv_statuts as $stat): 
                            $colors = [
                                'En attente' => 'warning',
                                'Confirmé' => 'info',
                                'Terminé' => 'success',
                                'Annulé' => 'danger'
                            ];
                            $color = $colors[$stat['statut']] ?? 'secondary';
                            $percentage = $total_rdv > 0 ? ($stat['nb'] / $total_rdv * 100) : 0;
                        ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span><?= $stat['statut'] ?></span>
                                    <strong><?= $stat['nb'] ?></strong>
                                </div>
                                <div class="progress" style="height: 25px;">
                                    <div class="progress-bar bg-<?= $color ?>" role="progressbar" 
                                         style="width: <?= $percentage ?>%">
                                        <?= round($percentage) ?>%
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Patients par sexe -->
        <div class="col-md-4 mb-4">
            <div class="card dashboard-card">
                <div class="card-header">
                    <i class="bi bi-gender-ambiguous"></i> Répartition Patients
                </div>
                <div class="card-body">
                    <?php if(empty($patients_sexe) || $stats['total_patients'] == 0): ?>
                        <p class="text-muted">Aucune donnée disponible</p>
                    <?php else: 
                        foreach($patients_sexe as $ps): 
                            $percentage = $stats['total_patients'] > 0 ? ($ps['nb'] / $stats['total_patients'] * 100) : 0;
                        ?>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>
                                        <i class="bi bi-gender-<?= $ps['sexe'] === 'M' ? 'male' : 'female' ?>"></i>
                                        <?= $ps['sexe'] === 'M' ? 'Hommes' : 'Femmes' ?>
                                    </span>
                                    <strong><?= $ps['nb'] ?></strong>
                                </div>
                                <div class="progress" style="height: 25px;">
                                    <div class="progress-bar bg-<?= $ps['sexe'] === 'M' ? 'info' : 'danger' ?>" 
                                         role="progressbar" 
                                         style="width: <?= $percentage ?>%">
                                        <?= round($percentage) ?>%
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Actions rapides -->
        <div class="col-md-4 mb-4">
            <div class="card dashboard-card">
                <div class="card-header">
                    <i class="bi bi-lightning-fill"></i> Actions Rapides
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="/mon_projet/gestion_clinique1/patients/add_patient.php" class="btn btn-primary">
                            <i class="bi bi-person-plus"></i> Nouveau Patient
                        </a>
                        <a href="/mon_projet/gestion_clinique1/rendezvous/add_rendezvous.php" class="btn btn-success">
                            <i class="bi bi-calendar-plus"></i> Nouveau RDV
                        </a>
                        <a href="/mon_projet/gestion_clinique1/consultations/add_consultation.php" class="btn btn-info">
                            <i class="bi bi-file-medical"></i> Nouvelle Consultation
                        </a>
                        <a href="/mon_projet/gestion_clinique1/medecins/add_medecin.php" class="btn btn-warning">
                            <i class="bi bi-person-badge"></i> Nouveau Médecin
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Graphique consultations -->
    <div class="row">
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header">
                    <i class="bi bi-bar-chart-line-fill"></i> Évolution des Consultations (6 derniers mois)
                </div>
                <div class="card-body">
                    <?php if(empty($consultations_mois)): ?>
                        <p class="text-muted text-center py-4">Aucune donnée de consultation disponible pour les 6 derniers mois</p>
                    <?php else: ?>
                        <div style="height: 300px;">
                            <canvas id="consultationsChart"></canvas>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if(!empty($consultations_mois)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('consultationsChart');
    if(ctx) {
        // Formater les dates en français
        const moisLabels = <?= json_encode(array_column($consultations_mois, 'mois')) ?>.map(mois => {
            const [annee, moisNum] = mois.split('-');
            const nomsMois = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
            return `${nomsMois[parseInt(moisNum) - 1]} ${annee}`;
        });

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: moisLabels,
                datasets: [{
                    label: 'Nombre de consultations',
                    data: <?= json_encode(array_column($consultations_mois, 'nb')) ?>,
                    borderColor: 'rgb(102, 126, 234)',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: 'rgb(102, 126, 234)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            precision: 0
                        },
                        title: {
                            display: true,
                            text: 'Nombre de consultations'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Mois'
                        }
                    }
                }
            }
        });
    }
});
</script>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>