<?php
// process_query.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../db/dbconnect.php';
require_once __DIR__ . '/AIAssistant.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => '❌ Méthode de requête invalide.']);
    exit;
}

$query = isset($_POST['query']) ? trim($_POST['query']) : '';
if ($query === '') {
    echo json_encode(['success' => false, 'message' => '❌ La requête ne peut pas être vide.']);
    exit;
}
if (mb_strlen($query) > 500) {
    echo json_encode(['success' => false, 'message' => '❌ Votre message est trop long. Maximum 500 caractères.']);
    exit;
}

try {
    $assistant = new AIAssistant($pdo, $_SESSION['user_id'], $_SESSION['user_role'] ?? 'user');
    $response = $assistant->processQuery($query);

    // store short history in session 
    if (!isset($_SESSION['ai_history'])) $_SESSION['ai_history'] = [];
    $_SESSION['ai_history'][] = ['query'=>$query,'response'=>$response,'timestamp'=>time()];
    if (count($_SESSION['ai_history']) > 50) $_SESSION['ai_history'] = array_slice($_SESSION['ai_history'],-50);

    echo json_encode([
        'success' => true,
        'message' => $response,
        'timestamp' => date('H:i'),
        'query_length' => mb_strlen($query)
    ]);
} catch (PDOException $e) {
    error_log("Database error in process_query: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => '❌ Erreur base de données']);
} catch (Exception $e) {
    error_log("General error in process_query: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => '❌ Erreur serveur']);
}
exit;
?>
