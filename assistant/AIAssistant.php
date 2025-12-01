<?php
class AIAssistant {
    private $pdo;
    private $user_id;
    private $user_role;

    public function __construct($pdo, $user_id = null, $user_role = null) {
        $this->pdo = $pdo;
        $this->user_id = $user_id;
        $this->user_role = $user_role;
    }

    public function processQuery($query) {
        $orig = $query;
        $query = strtolower(trim($query));
        $query_type = $this->detectQueryType($query);
        $entities = $this->extractEntities($query);

        try {
            switch($query_type) {
                case 'statistiques': return $this->handleStatisticsQuery($query, $entities);
                case 'recherche': return $this->handleSearchQuery($query, $entities);
                case 'patients': return $this->handlePatientsQuery($query, $entities);
                case 'medecins': return $this->handleDoctorsQuery($query, $entities);
                case 'rendezvous': return $this->handleAppointmentsQuery($query, $entities);
                case 'consultations': return $this->handleConsultationsQuery($query, $entities);
                case 'aide': return $this->handleHelpQuery($query);
                case 'rapport': return $this->handleReportQuery($query, $entities);
                case 'prediction': return $this->handlePredictionQuery($query, $entities);
                case 'analyse': return $this->handleAnalysisQuery($query, $entities);
                default: return $this->handleGeneralQuery($orig);
            }
        } catch (Exception $e) {
            return "❌ Erreur : " . $e->getMessage();
        }
    }

    private function detectQueryType($query) {
    $scores = [];
    $patterns = [
        'statistiques' => ['stat', 'nombre', 'combien', 'total', 'moyenne', 'taux', 'stats'],
        'recherche' => ['chercher', 'trouver', 'recherche', 'trouve', 'qui est', 'où est'],
        'patients' => ['patient', 'malade', 'consultants'],
        'medecins' => ['médecin', 'medecin', 'docteur', 'dr', 'spécialiste'],
        'rendezvous' => ['rendez-vous', 'rdv', 'rdv aujourd\'hui', 'rdv aujourd’hui', "rendez", 'rendezvous'],
        'consultations' => ['consultation', 'visite', 'examen'],
        'aide' => ['aide', 'help', 'comment', 'guide', 'utiliser'],
        'rapport' => ['rapport', 'bilan', 'résumé'],
        'prediction' => ['prévision', 'prevision', 'prévoir', 'prevoir', 'prédire', 'predire', 'anticiper', 'prédiction', 'prediction'],
        'analyse' => ['analyse', 'analyser', 'tendance', 'évolution']
    ];

    foreach($patterns as $type => $keywords) {
        $scores[$type] = 0;
        foreach($keywords as $keyword) {
            if (mb_stripos($query, $keyword) !== false) {
                $scores[$type]++;
            }
        }
    }

    $maxScore = max($scores);
    if ($maxScore > 0) {
        return array_search($maxScore, $scores);
    }
    
    return 'general';
}

    private function extractEntities($query) {
        $entities = ['date'=>null,'period'=>null,'specialite'=>null,'nom'=>null];
        if (mb_stripos($query, "aujourd") !== false || mb_stripos($query,'today') !== false) {
            $entities['period'] = 'today'; $entities['date'] = date('Y-m-d');
        } elseif (mb_stripos($query,'hier') !== false) {
            $entities['period'] = 'yesterday'; $entities['date'] = date('Y-m-d', strtotime('-1 day'));
        } elseif (mb_stripos($query,'semaine') !== false) { $entities['period']='week'; }
        elseif (mb_stripos($query,'mois') !== false) { $entities['period']='month'; }

        $specialites = ['cardiologie','pédiatrie','pediatrie','dentiste','dermatologie','orthopédie','orthopedie','gynécologie','gynecologie','ophtalmologie'];
        foreach($specialites as $spec) {
            if (mb_stripos($query, $spec) !== false) { $entities['specialite'] = ucfirst($spec); break; }
        }

        // Extract a name for patient searches 
        if (preg_match('/patient\s+([a-zA-ZÀ-ÿ\'\-\s]+)/i', $query, $m)) {
            $entities['nom'] = trim($m[1]);
        }
        return $entities;
    }

    // -- HANDLERS --

    private function handleStatisticsQuery($query, $entities) {
        // Compact stats response
        $period = $entities['period'] ?? 'all';
        $stats_patients = $this->getPatientStats($period);
        $stats_rdv = $this->getAppointmentStats($period);
        $stats_consult = $this->getConsultationStats($period);
        $res = "Patients: {$stats_patients['total']} total, Aujourd'hui: {$stats_patients['today']}\n";
        $res .= "RDV Aujourd'hui: {$stats_rdv['today']}, En attente: {$stats_rdv['pending']}\n";
        $res .= "Consultations ce mois: {$stats_consult['month']}, Revenu estimé: " . number_format($stats_consult['revenue'],2) . " DT";
        return $res;
    }

    private function handleSearchQuery($query, $entities) {
        if (mb_stripos($query,'patient') !== false) return $this->searchPatients($query, $entities);
        if (mb_stripos($query,'médecin') !== false || mb_stripos($query,'medecin') !== false) return $this->searchDoctors($query, $entities);
        if (mb_stripos($query,'rendez') !== false || mb_stripos($query,'rdv') !== false) return $this->searchAppointments($query, $entities);
        return $this->handleGeneralSearch($query);
    }

    private function searchPatients($query, $entities) {
        $response = "🔍 Recherche de Patients\n\n";
        $search_term = $entities['nom'] ?? '';
        if (empty($search_term)) {
            if (preg_match('/chercher\s+patient\s+(.+)/i', $query, $m)) $search_term = trim($m[1]);
        }
        if (empty($search_term)) return "💡 Précisez le nom du patient. Ex: 'Chercher patient Jlassi'";

        try {
            $stmt = $this->pdo->prepare("SELECT p.*, 
                (SELECT COUNT(*) FROM rendezvous r WHERE r.patient_id = p.id) AS nb_rdv,
                (SELECT COUNT(*) FROM consultations c WHERE c.patient_id = p.id) AS nb_consult
                FROM patients p
                WHERE p.nom LIKE :s OR p.prenom LIKE :s
                LIMIT 5");
            $stmt->execute(['s'=>"%{$search_term}%"]);
            $rows = $stmt->fetchAll();
            if (empty($rows)) return "❌ Aucun patient trouvé pour '{$search_term}'";
            $out = "";
            foreach($rows as $p) {
                $out .= "{$p['prenom']} {$p['nom']} | CIN: {$p['cin']} | Tel: " . ($p['telephone'] ?? 'N/R') . " | RDV: {$p['nb_rdv']} | Consult: {$p['nb_consult']}\n";
            }
            return $out;
        } catch (Exception $e) {
            return "❌ Erreur recherche patients: " . $e->getMessage();
        }
    }

    private function handleConsultationsQuery($query, $entities) {
        try {
            $stmt = $this->pdo->query("SELECT COUNT(*) as total,
                COUNT(CASE WHEN DATE(date)=CURDATE() THEN 1 END) as today,
                COUNT(CASE WHEN MONTH(date)=MONTH(NOW()) THEN 1 END) as month,
                SUM(montant) as revenue_total FROM consultations");
            $s = $stmt->fetch();
            return "Aujourd'hui: {$s['today']} | Ce mois: {$s['month']} | Total: {$s['total']} | Revenu total: " . number_format($s['revenue_total'],2) . " DT";
        } catch (Exception $e) {
            return "❌ Erreur consultations: " . $e->getMessage();
        }
    }

    private function handleAppointmentsQuery($query, $entities) {
        // If the user asked explicitly for "aujourd'hui" (period = today) -> return only today's appointments list
        if (($entities['period'] ?? '') === 'today' || mb_stripos($query,"aujourd") !== false || mb_stripos($query,"aujourd'hui") !== false) {
            try {
                $stmt = $this->pdo->prepare("
                    SELECT r.id, r.date, r.heure, r.motif, r.statut, p.nom as pnom, p.prenom as pprenom, m.nom as mnom, m.prenom as mprenom
                    FROM rendezvous r
                    JOIN patients p ON r.patient_id = p.id
                    JOIN medecins m ON r.medecin_id = m.id
                    WHERE DATE(r.date) = CURDATE()
                    ORDER BY r.heure ASC
                ");
                $stmt->execute();
                $rows = $stmt->fetchAll();
                if (empty($rows)) return "Aucun rendez-vous pour aujourd'hui.";
                $out = "";
                foreach($rows as $r) {
                    $out .= "{$r['heure']} - {$r['pprenom']} {$r['pnom']} — Dr. {$r['mprenom']} {$r['mnom']} — {$r['motif']} ({$r['statut']})\n";
                }
                return $out;
            } catch (Exception $e) {
                return "❌ Erreur RDV aujourd'hui: " . $e->getMessage();
            }
        }

        // Otherwise return compact stats for RDV
        $stats = $this->getAppointmentStats($entities['period'] ?? 'all');
        return "Aujourd'hui: {$stats['today']} | En attente: {$stats['pending']} | Confirmés: {$stats['confirmed']}";
    }

    // -- Rapport --
    private function handleReportQuery($query, $entities) {
        // Retourner un rapport concis : consultations du mois, revenu, top 3 médecins, taux de confirmation RDV
        try {
            $consult = $this->getConsultationStats('month');
            $rdv = $this->getAppointmentStats('month');

            // Top 3 médecins (par consultations ce mois)
            $stmt = $this->pdo->prepare("
                SELECT m.nom, m.prenom, COUNT(c.id) as cnt
                FROM medecins m
                LEFT JOIN consultations c ON c.medecin_id = m.id AND c.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY m.id
                ORDER BY cnt DESC
                LIMIT 3
            ");
            $stmt->execute();
            $top = $stmt->fetchAll();

            $out = "📋 Rapport mensuel (30 derniers jours)\n";
            $out .= "• Consultations (ce mois) : {$consult['month']}\n";
            $out .= "• Revenu estimé : " . number_format($consult['revenue'],2) . " DT\n";
            $out .= "• RDV confirmés (futurs) : {$rdv['confirmed']}\n";
            $out .= "• Taux de confirmation : {$rdv['confirmation_rate']}%\n";
            $out .= "• Top médecins (consultations) :\n";
            if (empty($top)) {
                $out .= "  Aucun médecin trouvé.\n";
            } else {
                foreach($top as $t) {
                    $out .= "  - Dr. {$t['prenom']} {$t['nom']} : {$t['cnt']} consultations\n";
                }
            }
            return $out;
        } catch (Exception $e) {
            return "❌ Erreur rapport: " . $e->getMessage();
        }
    }

    // -- Prévision --
    private function handlePredictionQuery($query, $entities) {
        // Retourner seulement les éléments de prévision: nombre prévu la semaine prochaine + 3 spécialités en hausse
        try {
            $pred = $this->predictNextWeekAppointments();
            $stmt = $this->pdo->query("
                SELECT m.specialite, COUNT(c.id) as cnt
                FROM consultations c
                JOIN medecins m ON c.medecin_id = m.id
                WHERE c.date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                GROUP BY m.specialite
                ORDER BY cnt DESC
                LIMIT 3
            ");
            $specs = $stmt->fetchAll();

            $out = "🔮 Prévision RDV\n";
            $out .= "• Prévision RDV semaine prochaine : {$pred} RDV\n";
            $out .= "• Spécialités les plus demandées ce mois :\n";
            foreach($specs as $s) $out .= "  - {$s['specialite']} : {$s['cnt']} consultations\n";
            return $out;
        } catch (Exception $e) {
            return "❌ Erreur prévision: " . $e->getMessage();
        }
    }

    // -- Analyse --
    private function handleAnalysisQuery($query, $entities) {
        try {
            $stmt = $this->pdo->query("SELECT m.nom, m.specialite, COUNT(c.id) as nb_consultations, AVG(a.evaluation) as rating
                FROM medecins m
                LEFT JOIN consultations c ON m.id = c.medecin_id
                LEFT JOIN avis a ON m.id = a.medecin_id
                GROUP BY m.id
                ORDER BY nb_consultations DESC
                LIMIT 5");
            $top = $stmt->fetchAll();
            $out = "";
            foreach($top as $doc) {
                $rating = $doc['rating'] ? number_format($doc['rating'],1) : 'N/A';
                $out .= "Dr. {$doc['nom']} ({$doc['specialite']}) — {$doc['nb_consultations']} consultations | Note: {$rating}\n";
            }
            return $out ? $out : "Aucune donnée d'analyse disponible.";
        } catch (Exception $e) {
            return "❌ Erreur analyse: " . $e->getMessage();
        }
    }

    // -- Helpers & DB methods --
    private function getPatientStats($period) {
        $stmt = $this->pdo->query("SELECT COUNT(*) as total,
            COUNT(CASE WHEN DATE(created_at)=CURDATE() THEN 1 END) as today,
            COUNT(CASE WHEN YEARWEEK(created_at)=YEARWEEK(NOW()) THEN 1 END) as week,
            COUNT(CASE WHEN MONTH(created_at)=MONTH(NOW()) THEN 1 END) as month FROM patients");
        return $stmt->fetch();
    }

    private function getDoctorStats() {
        $total = $this->pdo->query("SELECT COUNT(*) FROM medecins")->fetchColumn();
        $specialites = $this->pdo->query("SELECT COUNT(DISTINCT specialite) FROM medecins")->fetchColumn();
        return ['total'=>$total,'specialites'=>$specialites];
    }

    private function getAppointmentStats($period) {
        $stmt = $this->pdo->query("SELECT COUNT(CASE WHEN DATE(date)=CURDATE() THEN 1 END) as today,
            COUNT(CASE WHEN statut='En attente' AND DATE(date)>=CURDATE() THEN 1 END) as pending,
            COUNT(CASE WHEN statut='Confirmé' AND DATE(date)>=CURDATE() THEN 1 END) as confirmed,
            COUNT(CASE WHEN DATE(date)>=CURDATE() THEN 1 END) as total_future
            FROM rendezvous");
        $stats = $stmt->fetch();
        $confirmation_rate = $stats['total_future'] > 0 ? round(($stats['confirmed'] / $stats['total_future']) * 100) : 0;
        $stats['confirmation_rate'] = $confirmation_rate;
        return $stats;
    }

    private function getConsultationStats($period) {
        $stmt = $this->pdo->query("SELECT COUNT(CASE WHEN MONTH(date)=MONTH(NOW()) THEN 1 END) as month,
            SUM(CASE WHEN MONTH(date)=MONTH(NOW()) THEN montant ELSE 0 END) as revenue FROM consultations");
        return $stmt->fetch();
    }

    private function calculateOccupancyRate() {
        $stmt = $this->pdo->query("SELECT COUNT(*) as total_slots,
            COUNT(CASE WHEN statut IN ('Confirmé','Terminé') THEN 1 END) as occupied
            FROM rendezvous
            WHERE DATE(date)>=CURDATE() AND DATE(date) <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
        $s = $stmt->fetch();
        return $s['total_slots'] > 0 ? round(($s['occupied'] / $s['total_slots']) * 100) : 0;
    }

    private function getPatientSatisfaction() {
        $avg = $this->pdo->query("SELECT AVG(evaluation) FROM avis WHERE evaluation IS NOT NULL")->fetchColumn();
        return $avg ? number_format($avg,1) : 'N/A';
    }

    private function predictNextWeekAppointments() {
        $avg = $this->pdo->query("
            SELECT AVG(weekly_count) as avg_weekly FROM (
                SELECT YEARWEEK(date) as week, COUNT(*) as weekly_count
                FROM rendezvous
                WHERE date >= DATE_SUB(NOW(), INTERVAL 8 WEEK)
                GROUP BY YEARWEEK(date)
            ) as w
        ")->fetchColumn();
        return $avg ? round($avg) : 0;
    }

    private function calculateAppointmentTrend() {
        $stmt = $this->pdo->query("SELECT COUNT(CASE WHEN YEARWEEK(date)=YEARWEEK(NOW()) THEN 1 END) as this_week,
            COUNT(CASE WHEN YEARWEEK(date)=YEARWEEK(NOW())-1 THEN 1 END) as last_week FROM rendezvous");
        $s = $stmt->fetch();
        if ($s['last_week'] == 0) return 0;
        return round((($s['this_week'] - $s['last_week']) / $s['last_week']) * 100);
    }

    private function calculateAttendanceRate() {
        $stmt = $this->pdo->query("SELECT COUNT(*) as total, COUNT(CASE WHEN statut='Terminé' THEN 1 END) as completed FROM rendezvous WHERE date < CURDATE()");
        $s = $stmt->fetch();
        return $s['total'] > 0 ? round(($s['completed'] / $s['total']) * 100) : 0;
    }

    private function searchDoctors($query, $entities) {
        // simple search doctor by name or specialite
        if (preg_match('/médecin\s+(.+)/i', $query, $m) || preg_match('/medecin\s+(.+)/i', $query, $m)) {
            $term = trim($m[1]);
            $stmt = $this->pdo->prepare("SELECT id, nom, prenom, specialite, telephone FROM medecins WHERE nom LIKE :s OR prenom LIKE :s OR specialite LIKE :s LIMIT 8");
            $stmt->execute(['s'=>"%{$term}%"]);
            $rows = $stmt->fetchAll();
            if (empty($rows)) return "❌ Aucun médecin trouvé pour '{$term}'";
            $out = "";
            foreach($rows as $r) $out .= "Dr. {$r['prenom']} {$r['nom']} — {$r['specialite']} | Tel: {$r['telephone']}\n";
            return $out;
        }
        return "🔍 Précisez le médecin ou la spécialité (ex: 'Médecin cardiologie').";
    }

    private function searchAppointments($query, $entities) {
        return "🔍 Recherche rendez-vous - précisez la date ou le patient.";
    }

    private function handleGeneralSearch($query) {
        return "🔍 Précisez : patients, médecins, ou rendez-vous (ex: 'Chercher patient Jlassi' ou 'RDV aujourd'hui').";
    }

    private function handlePatientsQuery($query, $entities) {
        $s = $this->getPatientStats('all');
        return "👥 Patients : {$s['total']} total, {$s['today']} aujourd'hui";
    }

    private function handleDoctorsQuery($query, $entities) {
        $s = $this->getDoctorStats();
        return "👨‍⚕️ Médecins : {$s['total']} | Spécialités : {$s['specialites']}";
    }

    private function handleHelpQuery($query) {
    return "🤖 Commandes :\n• Statistiques\n• Rechercher patient [nom]\n• RDV aujourd'hui\n• Rapport\n• Prévision\n• Analyse";
    }

    private function handleGeneralQuery($query) {
        return "💬 Demandez: 'RDV aujourd'hui', 'Chercher patient [nom]', 'Rapport' ou 'Prévision'.";
    }
}
?>
