<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$id = intval($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT c.*, 
                              p.nom as patient_nom, p.prenom as patient_prenom, p.date_naissance,
                              m.nom as medecin_nom, m.prenom as medecin_prenom, m.specialite 
                       FROM consultations c
                       LEFT JOIN patients p ON c.patient_id = p.id
                       LEFT JOIN medecins m ON c.medecin_id = m.id 
                       WHERE c.id=?');
$stmt->execute([$id]);
$consultation = $stmt->fetch();

if(!$consultation){ echo 'Consultation introuvable'; exit; }

require '../includes/header.php';
?>
<h3>Consultation du <?=date('d/m/Y', strtotime($consultation['date']))?></h3>

<div class="row">
  <div class="col-md-6">
    <div class="card consultation-card mb-3">
      <div class="card-header">
        <h5>Informations Patient</h5>
      </div>
      <div class="card-body">
        <p><strong>Nom:</strong> <?=htmlspecialchars($consultation['patient_prenom'] . ' ' . $consultation['patient_nom'])?></p>
        <p><strong>Date de naissance:</strong> <?=$consultation['date_naissance'] ? date('d/m/Y', strtotime($consultation['date_naissance'])) : 'Non renseignée'?></p>
      </div>
    </div>
  </div>
  
  <div class="col-md-6">
    <div class="card mb-3">
      <div class="card-header">
        <h5>Informations Médecin</h5>
      </div>
      <div class="card-body">
        <p><strong>Médecin:</strong> Dr. <?=htmlspecialchars($consultation['medecin_prenom'] . ' ' . $consultation['medecin_nom'])?></p>
        <p><strong>Spécialité:</strong> <?=htmlspecialchars($consultation['specialite'])?></p>
        <p><strong>Date consultation:</strong> 
            <?=date('d/m/Y', strtotime($consultation['date']))?>
            <?php if(!empty($consultation['heure'])): ?>
                à <?=date('H:i', strtotime($consultation['heure']))?>
            <?php endif; ?>
        </p>
      </div>
    </div>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header">
    <h5>Motif de la consultation</h5>
  </div>
  <div class="card-body">
    <p><?=!empty($consultation['motif']) ? htmlspecialchars($consultation['motif']) : 'Non spécifié'?></p>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header">
    <h5>Diagnostic</h5>
  </div>
  <div class="card-body">
    <p><?=!empty($consultation['diagnostic']) ? nl2br(htmlspecialchars($consultation['diagnostic'])) : 'Non spécifié'?></p>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header">
    <h5>Traitement prescrit</h5>
  </div>
  <div class="card-body">
    <p><?=!empty($consultation['traitement']) ? nl2br(htmlspecialchars($consultation['traitement'])) : 'Non spécifié'?></p>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header">
    <h5>Notes de consultation</h5>
  </div>
  <div class="card-body">
    <p><?=!empty($consultation['notes']) ? nl2br(htmlspecialchars($consultation['notes'])) : 'Aucune note'?></p>
  </div>
</div>

<?php if(!empty($consultation['ordonnance'])): ?>
<div class="card mb-3">
  <div class="card-header">
    <h5>Ordonnance</h5>
  </div>
  <div class="card-body">
    <p><?=nl2br(htmlspecialchars($consultation['ordonnance']))?></p>
  </div>
</div>
<?php endif; ?>

<div class="card mb-3">
  <div class="card-header">
    <h5>Informations financières</h5>
  </div>
  <div class="card-body">
    <p><strong>Montant:</strong> <span class="badge bg-success"><?=number_format($consultation['montant'] ?? 0, 2)?> DT</span></p>
  </div>
</div>

<a href="list_consultations.php" class="btn btn-secondary">Retour à la liste</a>
<?php require '../includes/footer.php'; ?>