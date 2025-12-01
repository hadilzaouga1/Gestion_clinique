<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$patients = $pdo->query('SELECT id, nom, prenom, cin FROM patients ORDER BY nom, prenom')->fetchAll();
$medecins = $pdo->query('SELECT id, nom, prenom, specialite FROM medecins ORDER BY nom, prenom')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id = $_POST['patient_id'];
    $medecin_id = $_POST['medecin_id'] ?: null;
    $note = $_POST['note'];
    $evaluation = $_POST['evaluation'];
    
    try {
        $stmt = $pdo->prepare('INSERT INTO avis (patient_id, medecin_id, note, evaluation) VALUES (?, ?, ?, ?)');
        $stmt->execute([$patient_id, $medecin_id, $note, $evaluation]);
        
        $_SESSION['success'] = 'Avis ajouté avec succès !';
        header('Location: list_avis.php');
        exit();
    } catch(PDOException $e) {
        $error = 'Erreur lors de l\'ajout : ' . $e->getMessage();
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h2><i class="bi bi-star-fill"></i> Laisser un Avis</h2>
    </div>
    <div class="col text-end">
        <a href="list_avis.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
    </div>
</div>

<?php if(isset($error)): ?>
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle"></i> <?= $error ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-chat-left-text"></i> Formulaire d'Avis
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label">Patient *</label>
                        <select name="patient_id" class="form-select" required>
                            <option value="">Sélectionner un patient...</option>
                            <?php foreach($patients as $p): ?>
                                <option value="<?= $p['id'] ?>">
                                    <?= htmlspecialchars($p['prenom'] . ' ' . $p['nom'] . ' (' . $p['cin'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Médecin (optionnel)</label>
                        <select name="medecin_id" class="form-select">
                            <option value="">Avis général sur la clinique</option>
                            <?php foreach($medecins as $m): ?>
                                <option value="<?= $m['id'] ?>">
                                    Dr. <?= htmlspecialchars($m['prenom'] . ' ' . $m['nom'] . ' - ' . $m['specialite']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Laissez vide pour un avis sur la clinique en général</small>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Évaluation *</label>
                        <div class="rating-stars" id="ratingStars">
                            <input type="hidden" name="evaluation" id="evaluationInput" required>
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star rating-star" data-rating="<?= $i ?>" style="font-size: 2rem; cursor: pointer; color: #ddd;"></i>
                            <?php endfor; ?>
                        </div>
                        <small class="text-muted d-block mt-2" id="ratingText">Cliquez sur les étoiles pour noter</small>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Votre Avis *</label>
                        <textarea name="note" class="form-control" rows="6" required 
                                  placeholder="Partagez votre expérience avec la clinique ou le médecin..."></textarea>
                        <small class="text-muted">Décrivez votre expérience de manière constructive</small>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>Note:</strong> Les avis aident à améliorer la qualité des services de la clinique. 
                        Soyez honnête et constructif dans vos commentaires.
                    </div>
                    
                    <div class="text-center">
                        <button type="submit" class="btn btn-primary btn-lg px-5">
                            <i class="bi bi-send"></i> Publier l'Avis
                        </button>
                        <a href="list_avis.php" class="btn btn-secondary btn-lg px-5">
                            <i class="bi bi-x-circle"></i> Annuler
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.rating-star.active {
    color: #ffc107 !important;
}
.rating-star:hover {
    color: #ffc107 !important;
}
</style>

<script>
// Système de notation par étoiles
const stars = document.querySelectorAll('.rating-star');
const evaluationInput = document.getElementById('evaluationInput');
const ratingText = document.getElementById('ratingText');

const ratingTexts = {
    1: "⭐ Très insatisfait",
    2: "⭐⭐ Insatisfait",
    3: "⭐⭐⭐ Moyen",
    4: "⭐⭐⭐⭐ Satisfait",
    5: "⭐⭐⭐⭐⭐ Excellent"
};

stars.forEach(star => {
    star.addEventListener('click', function() {
        const rating = this.dataset.rating;
        evaluationInput.value = rating;
        ratingText.textContent = ratingTexts[rating];
        
        // Mettre à jour l'affichage des étoiles
        stars.forEach(s => {
            if (s.dataset.rating <= rating) {
                s.classList.add('active');
                s.classList.remove('bi-star');
                s.classList.add('bi-star-fill');
            } else {
                s.classList.remove('active');
                s.classList.remove('bi-star-fill');
                s.classList.add('bi-star');
            }
        });
    });
    
    star.addEventListener('mouseenter', function() {
        const rating = this.dataset.rating;
        stars.forEach(s => {
            if (s.dataset.rating <= rating) {
                s.style.color = '#ffc107';
            } else {
                s.style.color = '#ddd';
            }
        });
    });
});

document.getElementById('ratingStars').addEventListener('mouseleave', function() {
    const currentRating = evaluationInput.value;
    stars.forEach(s => {
        if (currentRating && s.dataset.rating <= currentRating) {
            s.style.color = '#ffc107';
        } else {
            s.style.color = '#ddd';
        }
    });
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>