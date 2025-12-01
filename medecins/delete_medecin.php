<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';

$id = intval($_GET['id'] ?? 0);

if($id > 0){
    try {
        // Vérifier si le médecin existe
        $stmt = $pdo->prepare('SELECT id FROM medecins WHERE id = ?');
        $stmt->execute([$id]);
        $medecin = $stmt->fetch();
        
        if($medecin){
            // Supprimer le médecin
            $stmt = $pdo->prepare('DELETE FROM medecins WHERE id = ?');
            $stmt->execute([$id]);
            $_SESSION['success'] = 'Médecin supprimé avec succès';
        } else {
            $_SESSION['error'] = 'Médecin introuvable';
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = 'Erreur lors de la suppression : ' . $e->getMessage();
    }
} else {
    $_SESSION['error'] = 'ID médecin invalide';
}

header('Location: list_medecins.php');
exit;