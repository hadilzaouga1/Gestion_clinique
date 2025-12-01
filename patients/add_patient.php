<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cin = $_POST['cin'];
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $date_naissance = $_POST['date_naissance'];
    $sexe = $_POST['sexe'];
    $groupe_sanguin = $_POST['groupe_sanguin'];
    $adresse = $_POST['adresse'];
    $telephone = $_POST['telephone'];
    $email = $_POST['email'];
    $personne_contact = $_POST['personne_contact'];
    $tel_contact = $_POST['tel_contact'];
    $allergies = $_POST['allergies'];
    $maladies_chroniques = $_POST['maladies_chroniques'];
    
    try {
        // Démarrer une transaction
        $pdo->beginTransaction();
        
        // Créer le compte utilisateur avec mot de passe automatique
        $default_password = strtolower($nom) . '123'; // Exemple: jlassi123
        $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
        
        // Créer l'email si non fourni
        if (empty($email)) {
            $email = strtolower($prenom) . '.' . strtolower($nom) . '@patient.com';
        }
        
        $stmt_user = $pdo->prepare('INSERT INTO users (nom, prenom, email, password, role, avatar) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt_user->execute([$nom, $prenom, $email, $hashed_password, 'user', 'default-avatar.png']);
        
        // Récupérer l'ID du nouvel utilisateur
        $user_id = $pdo->lastInsertId();
        
        // Créer le patient et lier au compte utilisateur
        $stmt = $pdo->prepare('INSERT INTO patients (user_id, cin, nom, prenom, date_naissance, sexe, groupe_sanguin, adresse, telephone, email, personne_contact, tel_contact, allergies, maladies_chroniques) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$user_id, $cin, $nom, $prenom, $date_naissance, $sexe, $groupe_sanguin, $adresse, $telephone, $email, $personne_contact, $tel_contact, $allergies, $maladies_chroniques]);
        
        // Valider la transaction
        $pdo->commit();
        
        $_SESSION['success'] = "Patient ajouté avec succès ! 
                                <br><strong>Email:</strong> $email 
                                <br><strong>Mot de passe:</strong> $default_password";
        header('Location: list_patients.php');
        exit();
    } catch(PDOException $e) {
        // Annuler la transaction en cas d'erreur
        $pdo->rollBack();
        
        if ($e->getCode() == 23000) {
            $error = 'Ce CIN ou cet email existe déjà dans le système.';
        } else {
            $error = 'Erreur lors de l\'ajout : ' . $e->getMessage();
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2><i class="bi bi-person-plus-fill"></i> Nouveau Patient</h2>
    </div>
    <div class="col text-end">
        <a href="list_patients.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
    </div>
</div>

<?php if(isset($error)): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle"></i> <?= $error ?>
    </div>
<?php endif; ?>

<!-- AJOUT : Information sur le mot de passe automatique -->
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
                        <div class="col-md-4">
                            <label class="form-label">CIN *</label>
                            <input type="text" name="cin" class="form-control" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Nom *</label>
                            <input type="text" name="nom" class="form-control" required>
                            <small class="text-muted">Le mot de passe sera: nom123 (en minuscule)</small>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Prénom *</label>
                            <input type="text" name="prenom" class="form-control" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Date de Naissance *</label>
                            <input type="date" name="date_naissance" class="form-control" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Sexe *</label>
                            <select name="sexe" class="form-select" required>
                                <option value="">Sélectionner...</option>
                                <option value="M">Homme</option>
                                <option value="F">Femme</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Groupe Sanguin *</label>
                            <select name="groupe_sanguin" class="form-select" required>
                                <option value="">Sélectionner...</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Adresse *</label>
                            <textarea name="adresse" class="form-control" rows="2" required></textarea>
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
            
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-person-lines-fill"></i> Contact d'Urgence
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nom de la Personne</label>
                            <input type="text" name="personne_contact" class="form-control">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Téléphone de Contact</label>
                            <input type="tel" name="tel_contact" class="form-control">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-heart-pulse"></i> Informations Médicales
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Allergies</label>
                        <textarea name="allergies" class="form-control" rows="3" placeholder="Listez les allergies connues..."></textarea>
                        <small class="text-muted">Séparez chaque allergie par une virgule</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Maladies Chroniques</label>
                        <textarea name="maladies_chroniques" class="form-control" rows="3" placeholder="Listez les maladies chroniques..."></textarea>
                        <small class="text-muted">Diabète, hypertension, asthme, etc.</small>
                    </div>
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
                        Le patient pourra changer son mot de passe après la première connexion.
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body text-center">
            <button type="submit" class="btn btn-primary btn-lg px-5">
                <i class="bi bi-check-circle"></i> Enregistrer le Patient
            </button>
            <a href="list_patients.php" class="btn btn-secondary btn-lg px-5">
                <i class="bi bi-x-circle"></i> Annuler
            </a>
        </div>
    </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>