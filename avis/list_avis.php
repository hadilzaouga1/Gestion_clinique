<?php
// list_avis.php 
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

// Créer la table avis si elle n'existe pas
$pdo->exec('CREATE TABLE IF NOT EXISTS avis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    note TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
)');

$avis = $pdo->query('SELECT a.*, p.prenom, p.nom 
                     FROM avis a 
                     LEFT JOIN patients p ON a.patient_id = p.id 
                     ORDER BY a.created_at DESC')->fetchAll();

// Passer les données à la vue
require __DIR__ . '/../views/avis_list.phtml';
?>