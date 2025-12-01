<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Récupérer les informations de l'utilisateur
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // Mise à jour du profil
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $email = trim($_POST['email']);
        
        try {
            $stmt = $pdo->prepare('UPDATE users SET nom = ?, prenom = ?, email = ? WHERE id = ?');
            $stmt->execute([$nom, $prenom, $email, $user_id]);
            
            // Mettre à jour la session
            $_SESSION['user_name'] = $prenom . ' ' . $nom;
            
            $message = 'Profil mis à jour avec succès !';
            
            // Recharger les données utilisateur
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
        } catch(PDOException $e) {
            $error = 'Erreur lors de la mise à jour : ' . $e->getMessage();
        }
    }
    
    if (isset($_POST['change_password'])) {
        // Changement de mot de passe
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Vérifier le mot de passe actuel
        if (!password_verify($current_password, $user['password'])) {
            $error = 'Mot de passe actuel incorrect';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Les nouveaux mots de passe ne correspondent pas';
        } elseif (strlen($new_password) < 6) {
            $error = 'Le mot de passe doit contenir au moins 6 caractères';
        } else {
            try {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                $stmt->execute([$hashed_password, $user_id]);
                
                $message = 'Mot de passe modifié avec succès !';
            } catch(PDOException $e) {
                $error = 'Erreur lors du changement de mot de passe : ' . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['update_avatar'])) {
        // Mise à jour de l'avatar
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $avatar = $_FILES['avatar'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($avatar['type'], $allowed_types)) {
                $error = 'Le format de l\'image n\'est pas supporté. Utilisez JPEG, PNG ou GIF.';
            } elseif ($avatar['size'] > $max_size) {
                $error = 'L\'image est trop volumineuse. Taille maximale: 2MB.';
            } else {
                // Créer le dossier avatars s'il n'existe pas
                $avatar_dir = __DIR__ . '/../uploads/avatars/';
                if (!is_dir($avatar_dir)) {
                    mkdir($avatar_dir, 0755, true);
                }
                
                // Supprimer l'ancien avatar s'il existe
                if($user['avatar'] && file_exists(__DIR__ . '/../' . $user['avatar'])) {
                    @unlink(__DIR__ . '/../' . $user['avatar']);
                }
                
                // Générer un nom unique pour l'avatar
                $extension = pathinfo($avatar['name'], PATHINFO_EXTENSION);
                $avatar_filename = 'avatar_' . $user_id . '_' . uniqid() . '.' . $extension;
                $avatar_path = 'uploads/avatars/' . $avatar_filename;
                
                if (move_uploaded_file($avatar['tmp_name'], __DIR__ . '/../' . $avatar_path)) {
                    $stmt = $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?');
                    $stmt->execute([$avatar_path, $user_id]);
                    $message = 'Avatar mis à jour avec succès !';
                    
                    // Recharger les données utilisateur
                    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
                    $stmt->execute([$user_id]);
                    $user = $stmt->fetch();
                } else {
                    $error = 'Erreur lors du téléchargement de l\'avatar';
                }
            }
        } else {
            $error = 'Veuillez sélectionner une image valide';
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="row mb-4">
            <div class="col">
                <h2><i class="bi bi-person-circle"></i> Mon Profil</h2>
            </div>
        </div>

        <?php if($message): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> <?= $message ?>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i> <?= $error ?>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Colonne Avatar et Informations -->
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white text-center">
                        <h5 class="mb-0"><i class="bi bi-person-square"></i> Photo de Profil</h5>
                    </div>
                    <div class="card-body text-center">
                        <?php if($user['avatar']): ?>
                            <img src="/mon_projet/gestion_clinique1/<?= $user['avatar'] ?>" 
                                 alt="Avatar" class="avatar-large mb-3">
                        <?php else: ?>
                            <div class="avatar-large bg-light rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3">
                                <i class="bi bi-person-fill" style="font-size: 3rem; color: #667eea;"></i>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="update_avatar" value="1">
                            <div class="mb-3">
                                <input type="file" name="avatar" id="avatarInput" accept="image/*" class="form-control">
                                <small class="text-muted">Formats: JPEG, PNG, GIF - Max 2MB</small>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-upload"></i> Changer la photo
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations du Compte</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-2">
                            <strong>Rôle :</strong>
                            <span class="badge bg-primary">
                                <?php 
                                    if($user['role'] === 'admin') {
                                        echo 'Administrateur';
                                    } elseif($user['role'] === 'medecin') {
                                        echo 'Médecin';
                                    } else {
                                        echo 'Patient';
                                    }
                                ?>
                            </span>
                        </div>
                        <div class="mb-2">
                            <strong>Date de création :</strong>
                            <?= date('d/m/Y à H:i', strtotime($user['created_at'])) ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Colonne Informations Personnelles et Mot de passe -->
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-person-gear"></i> Informations Personnelles</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Nom *</label>
                                    <input type="text" name="nom" class="form-control" 
                                           value="<?= htmlspecialchars($user['nom']) ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Prénom *</label>
                                    <input type="text" name="prenom" class="form-control" 
                                           value="<?= htmlspecialchars($user['prenom']) ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Mettre à jour le profil
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-shield-lock"></i> Changer le Mot de Passe</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="change_password" value="1">
                            
                            <div class="mb-3">
                                <label class="form-label">Mot de passe actuel *</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Nouveau mot de passe *</label>
                                <input type="password" name="new_password" class="form-control" 
                                       minlength="6" required>
                                <small class="text-muted">Au moins 6 caractères</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Confirmer le nouveau mot de passe *</label>
                                <input type="password" name="confirm_password" class="form-control" 
                                       minlength="6" required>
                            </div>
                            
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-key"></i> Changer le mot de passe
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Aperçu de l'avatar avant upload
document.getElementById('avatarInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            // Mettre à jour l'aperçu de l'avatar
            const avatarImg = document.querySelector('.avatar-large');
            if (avatarImg) {
                avatarImg.src = e.target.result;
            }
        }
        reader.readAsDataURL(file);
    }
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>