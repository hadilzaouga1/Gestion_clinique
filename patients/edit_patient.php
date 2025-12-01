<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM patients WHERE id=?');
$stmt->execute([$id]);
$patient = $stmt->fetch();

if(!$patient){ 
    echo '<div class="alert alert-danger">Patient introuvable</div>'; 
    exit; 
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $date_naissance = $_POST['date_naissance'] ?? null;
    
    $stmt = $pdo->prepare('UPDATE patients SET nom=?, prenom=?, date_naissance=? WHERE id=?');
    $stmt->execute([$nom, $prenom, $date_naissance, $id]);
    
    header('Location: list_patients.php');
    exit;
}

require '../includes/header.php';
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="/mon_projet/gestion_clinique1/index.php">Accueil</a></li>
                    <li class="breadcrumb-item"><a href="list_patients.php">Patients</a></li>
                    <li class="breadcrumb-item active">Modifier Patient</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow edit-form-card">
                <div class="card-header bg-warning text-dark">
                    <h3 class="mb-0">
                        <i class="bi bi-person-gear"></i> Modifier Patient
                    </h3>
                </div>
                <div class="card-body">
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                <i class="bi bi-person"></i> Nom
                            </label>
                            <input class="form-control" name="nom" value="<?=htmlspecialchars($patient['nom'])?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                <i class="bi bi-person"></i> Prénom
                            </label>
                            <input class="form-control" name="prenom" value="<?=htmlspecialchars($patient['prenom'])?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                <i class="bi bi-calendar-event"></i> Date de naissance
                            </label>
                            <input type="date" class="form-control" name="date_naissance" value="<?=htmlspecialchars($patient['date_naissance'] ?? '')?>">
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="list_patients.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Annuler
                            </a>
                            <button type="submit" class="btn btn-warning">
                                <i class="bi bi-check-circle"></i> Enregistrer les modifications
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>