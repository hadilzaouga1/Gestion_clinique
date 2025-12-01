<?php
session_start();
require_once __DIR__ . '/../db/dbconnect.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    
    // Rechercher dans la table users
    $stmt = $pdo->prepare('SELECT id, nom, prenom, email, password FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Extraire le nom pour générer le mot de passe par défaut
        $nom = strtolower($user['nom']);
        $default_password = $nom . '123';
        
        // Vérifier si l'utilisateur utilise toujours le mot de passe par défaut
        if (password_verify($default_password, $user['password'])) {
            // L'utilisateur utilise encore le mot de passe par défaut
            $message = "Votre mot de passe actuel est : <strong>$default_password</strong>";
        } else {
            // L'utilisateur a changé son mot de passe
            // Réinitialiser au mot de passe par défaut
            $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
            $stmt_reset = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt_reset->execute([$hashed_password, $user['id']]);
            
            $message = "Votre mot de passe a été réinitialisé à : <strong>$default_password</strong>";
        }
    } else {
        $error = 'Aucun compte trouvé avec cet email';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublié - Clinique Plus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            margin: 0;
        }
        
        .forgot-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,.3);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
        }
        
        .forgot-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .forgot-header i {
            font-size: 3rem;
            margin-bottom: 10px;
        }
        
        .forgot-body {
            padding: 40px;
        }
        
        .btn-reset {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px;
            font-weight: bold;
            transition: transform 0.3s;
        }
        
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .alert {
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            border: none;
        }
        
        .alert-success {
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.1), rgba(46, 204, 113, 0.05));
            color: #27ae60;
            border-left: 4px solid #27ae60;
        }
        
        .alert-success strong {
            color: #27ae60;
            font-size: 1.1rem;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1), rgba(231, 76, 60, 0.05));
            color: #e74c3c;
            border-left: 4px solid #e74c3c;
        }
        
        .form-control {
            border-radius: 8px;
            padding: 12px;
            border: 1px solid #ced4da;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
        }
        
        .info-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            border: 1px solid #dee2e6;
        }
        
        .info-box h6 {
            color: #495057;
            margin-bottom: 10px;
        }
        
        .info-box small {
            color: #6c757d;
            line-height: 1.6;
        }
        
        .text-muted {
            color: #6c757d !important;
        }
        
        a {
            text-decoration: none;
        }
        
        a:hover {
            text-decoration: underline;
        }
        
        .password-display {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
            text-align: center;
        }
        
        .password-display strong {
            font-size: 1.3rem;
            color: #856404;
            font-family: 'Courier New', monospace;
        }
    </style>
</head>
<body>
    <div class="forgot-card">
        <div class="forgot-header">
            <i class="bi bi-shield-lock"></i>
            <h3 class="mb-2">Mot de passe oublié</h3>
            <p class="mb-0" style="font-size: 0.9rem; opacity: 0.9;">Clinique Plus</p>
        </div>
        
        <div class="forgot-body">
            <?php if($message): ?>
                <div class="alert alert-success">
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-check-circle-fill" style="font-size: 1.5rem; margin-right: 10px;"></i>
                        <strong>Récupération réussie !</strong>
                    </div>
                    <hr style="border-color: rgba(39, 174, 96, 0.2);">
                    <p class="mb-0"><?= $message ?></p>
                </div>
                
                <div class="password-display">
                    <i class="bi bi-key-fill" style="font-size: 2rem; color: #ffc107;"></i>
                    <p class="mb-2 mt-2">Votre mot de passe :</p>
                    <strong><?= isset($default_password) ? $default_password : '' ?></strong>
                </div>
                
                <div class="alert" style="background: #e7f3ff; border-left: 4px solid #0066cc; color: #004085;">
                    <i class="bi bi-info-circle-fill"></i>
                    <strong>Conseil de sécurité :</strong> Nous vous recommandons de changer votre mot de passe après votre connexion.
                </div>
                
                <div class="text-center mt-4">
                    <a href="login.php" class="btn btn-reset w-100">
                        <i class="bi bi-box-arrow-in-right"></i> Se connecter maintenant
                    </a>
                </div>
            <?php else: ?>
                <?php if($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill"></i> 
                        <strong>Erreur :</strong> <?= $error ?>
                    </div>
                <?php endif; ?>
                
                <p class="text-muted mb-4">
                    <i class="bi bi-envelope"></i> 
                    Entrez votre adresse email pour récupérer votre mot de passe.
                </p>
                
                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="bi bi-envelope"></i> Adresse Email
                        </label>
                        <input type="email" 
                               name="email" 
                               class="form-control" 
                               placeholder="votre.email@clinique.com" 
                               required
                               autofocus>
                    </div>
                    
                    <button type="submit" class="btn btn-reset w-100 mb-3">
                        <i class="bi bi-key"></i> Récupérer mon mot de passe
                    </button>
                    
                    <div class="text-center">
                        <small>
                            <a href="login.php" class="text-decoration-none">
                                <i class="bi bi-arrow-left"></i> Retour à la connexion
                            </a>
                        </small>
                    </div>
                </form>
                
                <div class="info-box">
                    <h6><i class="bi bi-info-circle"></i> Comment ça fonctionne ?</h6>
                    <small>
                        <ul class="mb-0 ps-3">
                            <li>Entrez l'email associé à votre compte</li>
                            <li>Le système affichera votre mot de passe par défaut</li>
                        </ul>
                    </small>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>