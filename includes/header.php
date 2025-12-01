<?php
// S'assurer que la session est démarrée et les fonctions auth sont disponibles
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fonction de secours si auth.php n'est pas inclus
if (!function_exists('get_user_name')) {
    function get_user_name() {
        return $_SESSION['user_name'] ?? 'Utilisateur';
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in() {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('is_patient')) {
    function is_patient() {
        return ($_SESSION['user_role'] ?? '') === 'patient';
    }
}

if (!function_exists('is_medecin')) {
    function is_medecin() {
        return ($_SESSION['user_role'] ?? '') === 'medecin';
    }
}

if (!function_exists('is_admin')) {
    function is_admin() {
        return ($_SESSION['user_role'] ?? '') === 'admin';
    }
}

if (!function_exists('get_user_role')) {
    function get_user_role() {
        return $_SESSION['user_role'] ?? 'visiteur';
    }
}

if (!function_exists('get_patient_id')) {
    function get_patient_id() {
        return $_SESSION['patient_id'] ?? null;
    }
}

// Configuration de l'Assistant AI 
if (!defined('AI_ASSISTANT_ENABLED')) {
    define('AI_ASSISTANT_ENABLED', true);
}

// Connexion à la base de données
try {
    $pdo = new PDO('mysql:host=localhost;dbname=gestion_clinique', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Récupérer l'avatar de l'utilisateur connecté
$avatar_url = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare('SELECT avatar FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch();
    $avatar_url = $user_data['avatar'] ?? null;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Clinique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #0d6efd;
            --secondary-color: #6c757d;
            --success-color: #198754;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --info-color: #0dcaf0;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar {
            box-shadow: 0 2px 4px rgba(0,0,0,.1);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        }
        
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
            color: white !important;
        }
        
        .nav-link {
            color: rgba(255,255,255,0.9) !important;
            transition: all 0.3s;
        }
        
        .nav-link:hover {
            color: white !important;
            transform: translateY(-2px);
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,.1);
            transition: transform 0.3s, box-shadow 0.3s;
            margin-bottom: 20px;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,.2);
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            font-weight: bold;
        }
        
        .btn {
            border-radius: 10px;
            padding: 10px 20px;
            transition: all 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,.2);
        }
        
        .table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }
        
        .badge {
            padding: 8px 12px;
            border-radius: 8px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
        }
        
        .stat-card h3 {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
        }

        /* Styles pour les avatars */
        .avatar-header {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
            margin-right: 10px;
        }

        .avatar-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #667eea;
        }

        .avatar-medium {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #667eea;
        }

        .avatar-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #667eea;
        }

        .avatar-placeholder {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        /* Styles pour le widget AI */
        #ai-widget {
            z-index: 1050;
        }
        
        #ai-chat-box {
            transition: all 0.3s ease;
        }
        
        .ai-message {
            margin-bottom: 0.5rem;
            padding: 0.5rem;
            border-radius: 0.5rem;
            font-size: 0.85rem;
        }
        
        .ai-user {
            background: #007bff;
            color: white;
            margin-left: 2rem;
        }
        
        .ai-assistant {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            margin-right: 2rem;
        }

        .ai-typing {
            display: inline-block;
        }
        
        .ai-typing-dot {
            display: inline-block;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background-color: #6c757d;
            margin: 0 2px;
            animation: typing 1.4s infinite ease-in-out;
        }
        
        .ai-typing-dot:nth-child(1) { animation-delay: -0.32s; }
        .ai-typing-dot:nth-child(2) { animation-delay: -0.16s; }
        
        @keyframes typing {
            0%, 80%, 100% { transform: scale(0); }
            40% { transform: scale(1); }
        }

        .grid-specialties {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        @media (max-width: 768px) {
            .grid-specialties {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container-fluid">
            <a class="navbar-brand" href="/mon_projet/gestion_clinique1/index.php">
                <i class="bi bi-hospital"></i> Clinique Plus
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="/mon_projet/gestion_clinique1/index.php">
                            <i class="bi bi-house-door"></i> Accueil
                        </a>
                    </li>
                    
                    <?php if(is_logged_in()): ?>
                        <?php if(is_medecin() || is_admin()): ?>
                            <!-- Menu pour médecins et administrateurs -->
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-people"></i> Patients
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="/mon_projet/gestion_clinique1/patients/list_patients.php">Liste des patients</a></li>
                                    <li><a class="dropdown-item" href="/mon_projet/gestion_clinique1/patients/add_patient.php">Nouveau patient</a></li>
                                </ul>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-person-badge"></i> Médecins
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="/mon_projet/gestion_clinique1/medecins/list_medecins.php">Liste des médecins</a></li>
                                    <li><a class="dropdown-item" href="/mon_projet/gestion_clinique1/medecins/add_medecin.php">Nouveau médecin</a></li>
                                </ul>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-calendar-check"></i> Rendez-vous
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="/mon_projet/gestion_clinique1/rendezvous/list_rendezvous.php">Liste des RDV</a></li>
                                    <li><a class="dropdown-item" href="/mon_projet/gestion_clinique1/rendezvous/add_rendezvous.php">Nouveau RDV</a></li>
                                </ul>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-file-medical"></i> Consultations
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="/mon_projet/gestion_clinique1/consultations/list_consultations.php">Liste des consultations</a></li>
                                    <li><a class="dropdown-item" href="/mon_projet/gestion_clinique1/consultations/add_consultation.php">Nouvelle consultation</a></li>
                                </ul>
                            </li>
                        <?php elseif(is_patient()): ?>
                            <!-- Menu pour patients -->
                            <li class="nav-item">
                                <a class="nav-link" href="/mon_projet/gestion_clinique1/patients/mon_dossier.php">
                                    <i class="bi bi-file-person"></i> Mon dossier
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/mon_projet/gestion_clinique1/rendezvous/mes_rendezvous.php">
                                    <i class="bi bi-calendar-check"></i> Mes rendez-vous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <li class="nav-item">
                            <a class="nav-link" href="/mon_projet/gestion_clinique1/avis/list_avis.php">
                                <i class="bi bi-star"></i> Avis
                            </a>
                        </li>
                        
                        <?php if(is_medecin() || is_admin()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/mon_projet/gestion_clinique1/statistiques/dashboard.php">
                                    <i class="bi bi-graph-up"></i> Statistiques
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php if (AI_ASSISTANT_ENABLED): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/mon_projet/gestion_clinique1/assistant/chat_interface.php">
                                    <i class="bi bi-robot"></i> Assistant AI
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                
                <?php if(is_logged_in()): ?>
                    <ul class="navbar-nav">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                                <?php if($avatar_url): ?>
                                    <img src="/mon_projet/gestion_clinique1/<?= $avatar_url ?>" 
                                         alt="Avatar" class="avatar-header">
                                <?php else: ?>
                                    <div class="avatar-header avatar-placeholder">
                                        <i class="bi bi-person-fill"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="ms-1"><?= htmlspecialchars(get_user_name()) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="/mon_projet/gestion_clinique1/auth/profile.php">
                                    <i class="bi bi-person-circle"></i> Mon profil
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="/mon_projet/gestion_clinique1/auth/logout.php">
                                    <i class="bi bi-box-arrow-right"></i> Déconnexion
                                </a></li>
                            </ul>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid px-4">
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              <i class="bi bi-check-circle"></i> <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($_SESSION['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>