<?php
// auth/login.php
$base_path = dirname(__DIR__);
require_once $base_path . '/db/dbconnect.php';

// Démarrer la session au début
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$err = ''; 
$username = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if($user && password_verify($password, $user['password'])){
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['prenom'] . ' ' . $user['nom'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_email'] = $user['email'];
        
        // Récupérer les informations spécifiques selon le rôle
        if($user['role'] === 'medecin') {
            $stmt_medecin = $pdo->prepare('SELECT * FROM medecins WHERE user_id = ?');
            $stmt_medecin->execute([$user['id']]);
            $medecin = $stmt_medecin->fetch();
            if($medecin) {
                $_SESSION['medecin_id'] = $medecin['id'];
                $_SESSION['specialite'] = $medecin['specialite'];
            }
        } elseif($user['role'] === 'user') {
            $stmt_patient = $pdo->prepare('SELECT * FROM patients WHERE user_id = ?');
            $stmt_patient->execute([$user['id']]);
            $patient = $stmt_patient->fetch();
            if($patient) {
                $_SESSION['patient_id'] = $patient['id'];
                $_SESSION['patient_cin'] = $patient['cin'];
            }
        }
        
        $_SESSION['success'] = 'Connexion réussie !';
        header('Location: /mon_projet/gestion_clinique1/index.php');
        exit;
    } else {
        $err = 'Email ou mot de passe incorrect';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Clinique Plus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        /* Styles spécifiques pour les pages d'authentification */
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            margin: 0;
        }
        
        .auth-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,.3);
            overflow: hidden;
            max-width: 450px;
            width: 100%;
        }
        
        .auth-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .auth-header i {
            font-size: 3rem;
            margin-bottom: 10px;
        }
        
        .auth-body {
            padding: 40px;
            background: white;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-auth {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px;
            font-weight: bold;
            transition: transform 0.3s;
        }
        
        .btn-auth:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .text-muted {
            color: #6c757d !important;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px 20px;
            margin-bottom: 20px;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(231, 76, 60, 0.05));
            color: #e74c3c;
            border-left: 4px solid #e74c3c;
        }

        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
        }

        .form-control {
            border-radius: 8px;
            padding: 12px;
            border: 1px solid #ced4da;
        }

        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 20px 0;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #dee2e6;
        }

        .divider span {
            padding: 0 10px;
            color: #6c757d;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-header">
            <i class="bi bi-hospital"></i>
            <h2>Connexion - Clinique Plus</h2>
            <p class="mb-0" style="font-size: 0.9rem; opacity: 0.9;">Accédez à votre espace</p>
        </div>
        
        <div class="auth-body">
            <?php if(!empty($err)): ?>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle"></i> <?= $err ?>
                </div>
            <?php endif; ?>
            
            <form method="post">
                <div class="mb-3">
                    <label class="form-label">
                        <i class="bi bi-envelope"></i> Email
                    </label>
                    <input type="email" class="form-control" name="username" required 
                           placeholder="votre.email@clinique.com" 
                           value="<?= isset($username) ? htmlspecialchars($username) : '' ?>">
                </div>
                
                <div class="mb-4">
                    <label class="form-label">
                        <i class="bi bi-lock"></i> Mot de passe
                    </label>
                    <input type="password" class="form-control" name="password" required 
                           placeholder="Votre mot de passe">
                </div>
                
                <button type="submit" class="btn btn-auth w-100 py-2">
                    <i class="bi bi-box-arrow-in-right"></i> Se connecter
                </button>
            </form>

            <!-- LIEN MOT DE PASSE OUBLIÉ -->
            <div class="mt-3 text-center">
                <a href="forgot_password.php" class="text-decoration-none">
                    <i class="bi bi-question-circle"></i> Mot de passe oublié ?
                </a>
            </div>
            
            <div class="divider">
                <span>OU</span>
            </div>
            
            <div class="text-center">
                <p class="text-muted mb-2">Première visite ?</p>
                <a href="register.php" class="btn btn-outline-primary w-100">
                    <i class="bi bi-person-plus"></i> Créer un compte
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>