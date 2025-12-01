<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$id = intval($_GET['id'] ?? 0);

if($id > 0){
    try {
        // Vérifier si le patient existe
        $stmt = $pdo->prepare('SELECT id FROM patients WHERE id = ?');
        $stmt->execute([$id]);
        $patient = $stmt->fetch();
        
        if($patient){
            // Supprimer le patient
            $stmt = $pdo->prepare('DELETE FROM patients WHERE id = ?');
            $stmt->execute([$id]);
            $_SESSION['success'] = 'Patient supprimé avec succès';
        } else {
            $_SESSION['error'] = 'Patient introuvable';
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = 'Erreur lors de la suppression : ' . $e->getMessage();
    }
} else {
    $_SESSION['error'] = 'ID patient invalide';
}

header('Location: list_patients.php');
exit;