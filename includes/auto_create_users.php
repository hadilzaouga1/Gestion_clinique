<?php
// auto_create_users.php 
function createUserForMedecin($pdo, $medecin) {
    $email = strtolower($medecin['prenom'] . '.' . str_replace(' ', '', $medecin['nom'])) . '@clinique.com';
    $password = password_hash(strtolower(str_replace(' ', '', $medecin['nom'])) . '123', PASSWORD_DEFAULT);
    
    // Vérifier si l'utilisateur existe déjà
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $existing = $stmt->fetch();
    
    if(!$existing) {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (nom, prenom, email, password, role, created_at) VALUES (?, ?, ?, ?, "medecin", NOW())');
            $stmt->execute([$medecin['nom'], $medecin['prenom'], $email, $password]);
            $user_id = $pdo->lastInsertId();
            
            // Mettre à jour le médecin avec le user_id
            $stmt = $pdo->prepare('UPDATE medecins SET user_id = ? WHERE id = ?');
            $stmt->execute([$user_id, $medecin['id']]);
            
            return $user_id;
        } catch (PDOException $e) {
            error_log("Erreur création utilisateur médecin: " . $e->getMessage());
            return false;
        }
    }
    
    return $existing['id'];
}

function createUserForPatient($pdo, $patient) {
    $email = strtolower($patient['prenom'] . '.' . str_replace(' ', '', $patient['nom'])) . '@clinique.com';
    $password = password_hash(strtolower(str_replace(' ', '', $patient['nom'])) . '123', PASSWORD_DEFAULT);
    
    // Vérifier si l'utilisateur existe déjà
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $existing = $stmt->fetch();
    
    if(!$existing) {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (nom, prenom, email, password, role, created_at) VALUES (?, ?, ?, ?, "user", NOW())');
            $stmt->execute([$patient['nom'], $patient['prenom'], $email, $password]);
            $user_id = $pdo->lastInsertId();
            
            // Mettre à jour le patient avec le user_id
            $stmt = $pdo->prepare('UPDATE patients SET user_id = ? WHERE id = ?');
            $stmt->execute([$user_id, $patient['id']]);
            
            return $user_id;
        } catch (PDOException $e) {
            error_log("Erreur création utilisateur patient: " . $e->getMessage());
            return false;
        }
    }
    
    return $existing['id'];
}

// Script pour créer automatiquement les utilisateurs pour les données existantes
function createUsersForExistingData($pdo) {
    $count = 0;
    
    try {
        // Créer les utilisateurs pour les médecins existants
        $medecins = $pdo->query('SELECT * FROM medecins')->fetchAll();
        foreach($medecins as $medecin) {
            if(createUserForMedecin($pdo, $medecin)) {
                $count++;
            }
        }
        
        // Créer les utilisateurs pour les patients existants
        $patients = $pdo->query('SELECT * FROM patients')->fetchAll();
        foreach($patients as $patient) {
            if(createUserForPatient($pdo, $patient)) {
                $count++;
            }
        }
        
    } catch (PDOException $e) {
        error_log("Erreur création utilisateurs: " . $e->getMessage());
    }
    
    return $count;
}
?>