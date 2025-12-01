<?php
session_start();
require_once __DIR__ . '/../db/dbconnect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = 'user'; // Rôle par défaut
    
    $errors = [];
    
    // Validation
    if (empty($nom) || empty($prenom) || empty($email) || empty($password)) {
        $errors[] = 'Tous les champs sont obligatoires';
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email invalide';
    }
    
    if (strlen($password) < 6) {
        $errors[] = 'Le mot de passe doit contenir au moins 6 caractères';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Les mots de passe ne correspondent pas';
    }
    
    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = 'Cet email est déjà utilisé';
    }
    
    // Gestion de l'avatar
    $avatar_path = null;
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $avatar = $_FILES['avatar'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($avatar['type'], $allowed_types)) {
            $errors[] = 'Le format de l\'image n\'est pas supporté. Utilisez JPEG, PNG ou GIF.';
        } elseif ($avatar['size'] > $max_size) {
            $errors[] = 'L\'image est trop volumineuse. Taille maximale: 2MB.';
        } else {
            // Créer le dossier avatars s'il n'existe pas
            $avatar_dir = __DIR__ . '/../uploads/avatars/';
            if (!is_dir($avatar_dir)) {
                mkdir($avatar_dir, 0755, true);
            }
            
            // Générer un nom unique pour l'avatar
            $extension = pathinfo($avatar['name'], PATHINFO_EXTENSION);
            $avatar_filename = uniqid() . '.' . $extension;
            $avatar_path = 'uploads/avatars/' . $avatar_filename;
            
            if (!move_uploaded_file($avatar['tmp_name'], __DIR__ . '/../' . $avatar_path)) {
                $errors[] = 'Erreur lors du téléchargement de l\'avatar';
            }
        }
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare('INSERT INTO users (nom, prenom, email, password, role, avatar, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
            $stmt->execute([$nom, $prenom, $email, $hashed_password, $role, $avatar_path]);
            
            $_SESSION['success'] = 'Compte créé avec succès ! Vous pouvez maintenant vous connecter.';
            header('Location: login.php');
            exit();
        } catch(PDOException $e) {
            $errors[] = 'Erreur lors de la création du compte: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Clinique Plus</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .auth-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,.3);
            overflow: hidden;
            max-width: 500px;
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
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px;
            font-weight: bold;
            transition: transform 0.3s;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
        }
        
        .avatar-preview {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #667eea;
            margin: 0 auto 15px;
            display: block;
        }
        
        .avatar-upload {
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-header">
            <i class="bi bi-hospital"></i>
            <h2>Créer un Compte</h2>
            <p class="mb-0">Clinique Plus</p>
        </div>
        
        <div class="auth-body">
            <?php if(!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="bi bi-exclamation-triangle"></i>
                    <ul class="mb-0">
                        <?php foreach($errors as $error): ?>
                            <li><?= $error ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <!-- Avatar Upload -->
                <div class="avatar-upload">
                    <img id="avatarPreview" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100' height='100' viewBox='0 0 100 100'%3E%3Ccircle cx='50' cy='40' r='20' fill='%23667eea'/%3E%3Ccircle cx='50' cy='100' r='40' fill='%23667eea'/%3E%3C/svg%3E" 
                         class="avatar-preview" alt="Aperçu avatar">
                    <input type="file" name="avatar" id="avatarInput" accept="image/*" class="d-none">
                    <button type="button" class="btn btn-outline-primary btn-sm mt-2" onclick="document.getElementById('avatarInput').click()">
                        <i class="bi bi-camera"></i> Choisir une photo
                    </button>
                    <small class="d-block text-muted mt-1">JPEG, PNG ou GIF - Max 2MB</small>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            <i class="bi bi-person"></i> Nom *
                        </label>
                        <input type="text" name="nom" class="form-control" 
                               value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            <i class="bi bi-person"></i> Prénom *
                        </label>
                        <input type="text" name="prenom" class="form-control" 
                               value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">
                        <i class="bi bi-envelope"></i> Email *
                    </label>
                    <input type="email" name="email" class="form-control" 
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">
                        <i class="bi bi-lock"></i> Mot de passe *
                    </label>
                    <input type="password" name="password" class="form-control" 
                           minlength="6" required>
                    <small class="text-muted">Au moins 6 caractères</small>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">
                        <i class="bi bi-lock-fill"></i> Confirmer le mot de passe *
                    </label>
                    <input type="password" name="confirm_password" class="form-control" 
                           minlength="6" required>
                </div>
                
                <button type="submit" class="btn btn-register w-100 mt-3">
                    <i class="bi bi-person-plus"></i> Créer mon compte
                </button>
            </form>
            
            <div class="text-center mt-3">
                <small class="text-muted">
                    Vous avez déjà un compte ?
                    <a href="login.php" class="text-decoration-none">Se connecter</a>
                </small>
            </div>
        </div>
    </div>
    
    <script>
    // Aperçu de l'avatar
    document.getElementById('avatarInput').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('avatarPreview').src = e.target.result;
            }
            reader.readAsDataURL(file);
        }
    });
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>