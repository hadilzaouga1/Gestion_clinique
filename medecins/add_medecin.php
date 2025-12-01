<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $specialite = $_POST['specialite'];
    $telephone = $_POST['telephone'];
    $email = $_POST['email'];
    $adresse = $_POST['adresse'];
    $disponibilite = $_POST['disponibilite'];
    $tarif_consultation = $_POST['tarif_consultation'];
    
    try {
        // Démarrer une transaction
        $pdo->beginTransaction();
        
        // Créer le compte utilisateur avec mot de passe automatique
        $default_password = strtolower($nom) . '123'; // Exemple: benali123
        $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
        
        // Créer l'email si non fourni
        if (empty($email)) {
            $email = strtolower($prenom) . '.' . strtolower($nom) . '@clinique.com';
        }
        
        $stmt_user = $pdo->prepare('INSERT INTO users (nom, prenom, email, password, role, avatar) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt_user->execute([$nom, $prenom, $email, $hashed_password, 'medecin', 'default-avatar.png']);
        
        // Récupérer l'ID du nouvel utilisateur
        $user_id = $pdo->lastInsertId();
        
        // Créer le médecin et lier au compte utilisateur
        $stmt = $pdo->prepare('INSERT INTO medecins (user_id, nom, prenom, specialite, telephone, email, adresse, disponibilite, tarif_consultation) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$user_id, $nom, $prenom, $specialite, $telephone, $email, $adresse, $disponibilite, $tarif_consultation]);
        
        // Valider la transaction
        $pdo->commit();
        
        $_SESSION['success'] = "Médecin ajouté avec succès ! 
                                <br><strong>Email:</strong> $email 
                                <br><strong>Mot de passe:</strong> $default_password";
        header('Location: list_medecins.php');
        exit();
    } catch(PDOException $e) {
        // Annuler la transaction en cas d'erreur
        $pdo->rollBack();
        
        if ($e->getCode() == 23000) {
            $error = 'Cet email existe déjà dans le système.';
        } else {
            $error = 'Erreur lors de l\'ajout : ' . $e->getMessage();
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2><i class="bi bi-person-badge-fill"></i> Nouveau Médecin</h2>
    </div>
    <div class="col text-end">
        <a href="list_medecins.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
    </div>
</div>

<?php if(isset($error)): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle"></i> <?= $error ?>
    </div>
<?php endif; ?>

<!--  AJOUT : Information sur le mot de passe automatique -->
<div class="alert alert-info">
    <i class="bi bi-info-circle"></i> <strong>Information:</strong> 
    Un compte sera automatiquement créé avec le mot de passe : <strong>nom123</strong> (nom en minuscule)
</div>

<form method="POST">
    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-person"></i> Informations Personnelles
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nom *</label>
                            <input type="text" name="nom" class="form-control" required>
                            <small class="text-muted">Le mot de passe sera: nom123 (en minuscule)</small>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Prénom *</label>
                            <input type="text" name="prenom" class="form-control" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Spécialité *</label>
                            <input type="text" name="specialite" class="form-control" 
                                   list="specialites" required>
                            <datalist id="specialites">
                                <option value="Cardiologie">
                                <option value="Pédiatrie">
                                <option value="Dermatologie">
                                <option value="Neurologie">
                                <option value="Orthopédie">
                                <option value="Ophtalmologie">
                                <option value="Gynécologie">
                                <option value="Radiologie">
                                <option value="Médecine Générale">
                                <option value="Chirurgie">
                                <option value="Dentiste">
                            </datalist>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Tarif Consultation (DT) *</label>
                            <input type="number" name="tarif_consultation" class="form-control" 
                                   step="0.01" min="0" required>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Adresse</label>
                            <textarea name="adresse" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-telephone"></i> Coordonnées
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Téléphone *</label>
                            <input type="tel" name="telephone" class="form-control" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required>
                            <small class="text-muted">Servira pour la connexion</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-clock"></i> Disponibilité
                </div>
                <div class="card-body">
                    <label class="form-label">Horaires de travail</label>
                    <textarea name="disponibilite" class="form-control" rows="5" 
                              placeholder="Exemple:
Lundi - Vendredi: 9h - 17h
Samedi: 9h - 13h"></textarea>
                    <small class="text-muted">Indiquez les jours et heures de disponibilité</small>
                </div>
            </div>
            
            <div class="card bg-light">
                <div class="card-body">
                    <h6 class="card-title"><i class="bi bi-key"></i> Identifiants de connexion</h6>
                    <p class="small mb-2">
                        <strong>Email:</strong> Celui fourni ci-dessus
                    </p>
                    <p class="small mb-0">
                        <strong>Mot de passe:</strong> nom123 (nom en minuscule)
                    </p>
                    <hr>
                    <p class="small mb-0 text-muted">
                        Le médecin pourra changer son mot de passe après la première connexion.
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body text-center">
            <button type="submit" class="btn btn-primary btn-lg px-5">
                <i class="bi bi-check-circle"></i> Enregistrer le Médecin
            </button>
            <a href="list_medecins.php" class="btn btn-secondary btn-lg px-5">
                <i class="bi bi-x-circle"></i> Annuler
            </a>
        </div>
    </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>