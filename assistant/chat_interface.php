<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../db/dbconnect.php';
require_once __DIR__ . '/AIAssistant.php';

$assistant = new AIAssistant($pdo, $_SESSION['user_id'], $_SESSION['user_role']);

// Traitement des messages
$response = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $user_message = trim($_POST['message']);
    
    if (!empty($user_message)) {
        $response = $assistant->processQuery($user_message);
        
        // Historique de la conversation (session)
        if (!isset($_SESSION['ai_chat_history'])) {
            $_SESSION['ai_chat_history'] = [];
        }
        
        $_SESSION['ai_chat_history'][] = [
            'user' => $user_message,
            'assistant' => $response,
            'timestamp' => date('H:i:s')
        ];
        
        // Garder seulement les 10 derniers messages
        if (count($_SESSION['ai_chat_history']) > 10) {
            $_SESSION['ai_chat_history'] = array_slice($_SESSION['ai_chat_history'], -10);
        }
        
        // Redirection pour éviter la duplication POST
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-lg">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="mb-0">
                            <i class="bi bi-robot"></i> Assistant AI - Clinique Plus
                        </h3>
                        <span class="badge bg-success">En ligne</span>
                    </div>
                </div>
                
                <div class="card-body p-0">
                    <!-- Zone de chat -->
                    <div id="chat-container" style="height: 500px; overflow-y: auto; padding: 20px; background: #f8f9fa;">
                        <?php if(empty($_SESSION['ai_chat_history'])): ?>
                            <!-- Message de bienvenue -->
                            <div class="text-center mb-4">
                                <div class="alert alert-info">
                                    <h5>👋 Bonjour <?= htmlspecialchars($_SESSION['user_prenom'] ?? 'Utilisateur') ?> !</h5>
                                    <p class="mb-0">Je suis votre assistant AI. Je peux vous aider avec les statistiques, recherches, rapports et bien plus encore.</p>
                                </div>
                                
                                <!-- Suggestions rapides -->
                                <div class="row mt-4">
                                    <div class="col-md-6 mb-2">
                                        <button class="btn btn-outline-primary w-100 quick-question" data-question="Statistiques du jour">
                                            <i class="bi bi-graph-up"></i> Statistiques
                                        </button>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <button class="btn btn-outline-success w-100 quick-question" data-question="Rapport d'activité">
                                            <i class="bi bi-file-text"></i> Rapport
                                        </button>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <button class="btn btn-outline-info w-100 quick-question" data-question="Chercher patients">
                                            <i class="bi bi-search"></i> Recherche
                                        </button>
                                    </div>
                                    <div class="col-md-6 mb-2">
                                        <button class="btn btn-outline-warning w-100 quick-question" data-question="Aide">
                                            <i class="bi bi-question-circle"></i> Aide
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Historique de conversation -->
                            <?php foreach($_SESSION['ai_chat_history'] as $message): ?>
                                <!-- Message utilisateur -->
                                <div class="d-flex justify-content-end mb-3">
                                    <div class="bg-primary text-white rounded-3 p-3" style="max-width: 70%;">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <small class="opacity-75">Vous</small>
                                            <small class="opacity-50"><?= htmlspecialchars($message['timestamp']) ?></small>
                                        </div>
                                        <?= nl2br(htmlspecialchars($message['user'])) ?>
                                    </div>
                                </div>
                                
                                <!-- Réponse assistant -->
                                <div class="d-flex justify-content-start mb-3">
                                    <div class="bg-light border rounded-3 p-3" style="max-width: 70%;">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <small class="text-muted">
                                                <i class="bi bi-robot"></i> Assistant
                                            </small>
                                            <small class="text-muted"><?= htmlspecialchars($message['timestamp']) ?></small>
                                        </div>
                                        <?= nl2br($message['assistant']) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Formulaire d'envoi -->
                    <div class="card-footer">
                        <form method="POST" id="chat-form">
                            <div class="input-group">
                                <input type="text" name="message" class="form-control" 
                                       placeholder="Posez votre question à l'assistant AI..." 
                                       required autocomplete="off">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send"></i> Envoyer
                                </button>
                            </div>
                        </form>
                        
                        <!-- Suggestions rapides -->
                        <div class="mt-2">
                            <small class="text-muted">Suggestions rapides :</small>
                            <div class="btn-group btn-group-sm mt-1" role="group">
                                <button type="button" class="btn btn-outline-secondary quick-question" data-question="Combien de patients aujourd'hui ?">
                                    Patients aujourd'hui
                                </button>
                                <button type="button" class="btn btn-outline-secondary quick-question" data-question="RDV en attente">
                                    RDV en attente
                                </button>
                                <button type="button" class="btn btn-outline-secondary quick-question" data-question="Prévisions semaine prochaine">
                                    Prévisions
                                </button>
                                <button type="button" class="btn btn-outline-secondary quick-question" data-question="Aide statistiques">
                                    Aide stats
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Fonctionnalités de l'assistant -->
            <div class="row mt-4">
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-graph-up-arrow text-primary" style="font-size: 2rem;"></i>
                            <h5>Statistiques</h5>
                            <p class="text-muted">Obtenez des stats en temps réel</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-search text-success" style="font-size: 2rem;"></i>
                            <h5>Recherche</h5>
                            <p class="text-muted">Trouvez rapidement des informations</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="bi bi-lightbulb text-warning" style="font-size: 2rem;"></i>
                            <h5>Recommandations</h5>
                            <p class="text-muted">Conseils intelligents</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Scroll automatique vers le bas
function scrollToBottom() {
    const container = document.getElementById('chat-container');
    container.scrollTop = container.scrollHeight;
}

// Questions rapides
document.querySelectorAll('.quick-question').forEach(button => {
    button.addEventListener('click', function() {
        document.querySelector('input[name="message"]').value = this.dataset.question;
        document.getElementById('chat-form').submit();
    });
});

// Scroll au chargement
document.addEventListener('DOMContentLoaded', function() {
    scrollToBottom();
});

// Focus sur le champ de saisie
document.querySelector('input[name="message"]').focus();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>