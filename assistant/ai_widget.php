<?php
// Widget AI pour intégration dans d'autres pages

    require_once __DIR__ . '/../db/dbconnect.php';
    if (!isset($pdo)) {
              try {
            $pdo = new PDO("mysql:host=localhost;dbname=gestion_clinique", "username", "password");
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            die("Erreur de connexion: " . $e->getMessage());
        }
    }
// Vérifier si les sessions sont démarrées
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/AIAssistant.php';
// Vérifier que user_id et user_role existent
$user_id = $_SESSION['user_id'] ?? null;
$user_role = $_SESSION['user_role'] ?? 'user';

$assistant = new AIAssistant($pdo, $user_id, $user_role);
?>

<!-- Widget AI Flottant Amélioré -->
<div id="ai-widget" class="position-fixed bottom-0 end-0 m-3" style="z-index: 1050;">
    <button id="ai-widget-toggle" class="btn btn-primary rounded-circle p-3 shadow-lg position-relative" 
            data-bs-toggle="collapse" 
            data-bs-target="#ai-chat-box"
            style="width: 65px; height: 65px; transition: all 0.3s ease;">
        <i class="bi bi-robot fs-3"></i>
        <span id="ai-notification-badge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none">!</span>
    </button>
    
    <div id="ai-chat-box" class="collapse mt-2">
        <div class="card shadow-lg border-0" style="width: 380px; height: 550px; border-radius: 15px; overflow: hidden;">
            <div class="card-header text-white py-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0 fw-bold"><i class="bi bi-robot me-2"></i>Assistant IA</h6>
                        <small class="opacity-75"><span class="pulse-dot"></span> En ligne</small>
                    </div>
                    <div>
                        <button class="btn btn-sm btn-light rounded-circle me-1" onclick="clearChat()" title="Effacer"><i class="bi bi-trash"></i></button>
                        <button class="btn btn-sm btn-light rounded-circle" data-bs-toggle="collapse" data-bs-target="#ai-chat-box"><i class="bi bi-x"></i></button>
                    </div>
                </div>
            </div>
            
            <div class="card-body p-3" style="height: 400px; overflow-y: auto; background: #f8f9fa;" id="ai-widget-messages">
                <div class="text-center py-4 welcome-message">
                    <div class="mb-3">
                        <div class="ai-avatar mx-auto" style="width: 60px; height: 60px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-robot text-white fs-2"></i>
                        </div>
                    </div>
                    <h6 class="fw-bold">Bonjour ! 👋</h6>
                    <p class="text-muted small mb-3">Je suis votre assistant IA.<br>Comment puis-je vous aider ?</p>
                    
                    <div class="d-grid gap-2">
                        <button class="btn btn-sm btn-outline-primary quick-query" data-query="Statistiques">📊 Statistiques</button>
                        <button class="btn btn-sm btn-outline-success quick-query" data-query="RDV aujourd'hui">📅 Rendez-vous</button>
                        <button class="btn btn-sm btn-outline-info quick-query" data-query="Chercher patient">🔍 Recherche</button>
                        <button class="btn btn-sm btn-outline-warning quick-query" data-query="Aide">❓ Aide</button>
                        <button class="btn btn-sm btn-outline-secondary quick-query" data-query="Rapport">📋 Rapport</button>
                        <button class="btn btn-sm btn-outline-dark quick-query" data-query="Prévision">🔮 Prévision</button>
                    </div>
                </div>
            </div>
            
            <div class="card-footer bg-white p-3 border-top">
                <form id="ai-widget-form" class="mb-2">
                    <div class="input-group">
                        <input type="text" class="form-control border-0 bg-light" placeholder="Posez votre question..." id="ai-widget-input" autocomplete="off" maxlength="500">
                        <button type="submit" class="btn btn-primary px-3" id="ai-send-btn"><i class="bi bi-send-fill"></i></button>
                    </div>
    
                </form>
                <div class="d-flex gap-1 flex-wrap">
                    <span class="badge bg-light text-dark quick-query" data-query="Stats" style="cursor: pointer;">Stats</span>
                    <span class="badge bg-light text-dark quick-query" data-query="RDV" style="cursor: pointer;">RDV</span>
                    <span class="badge bg-light text-dark quick-query" data-query="Patients" style="cursor: pointer;">Patients</span>
                    <span class="badge bg-light text-dark quick-query" data-query="Analyse" style="cursor: pointer;">Analyse</span>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
#ai-widget-toggle:hover { transform: scale(1.1); box-shadow: 0 0 30px rgba(102, 126, 234, 0.5) !important; }
.pulse-dot { display:inline-block; width:8px;height:8px;border-radius:50%;background:#4ade80;animation:pulse 2s infinite; }
@keyframes pulse {0%,100%{opacity:1;}50%{opacity:0.5;}}
</style>

<script>
let isProcessing = false;

const inputEl = document.getElementById('ai-widget-input');
const messagesContainer = document.getElementById('ai-widget-messages');
const sendBtn = document.getElementById('ai-send-btn');

inputEl.addEventListener('input', function() {
    const counter = document.getElementById('char-counter');
    counter.textContent = `${this.value.length}/500 caractères`;
    if (this.value.length > 450) counter.classList.add('text-warning'); else counter.classList.remove('text-warning');
});

document.getElementById('ai-widget-form').addEventListener('submit', function(e) {
    e.preventDefault();
    const message = inputEl.value.trim();
    if (message && !isProcessing) {
        sendAIQuery(message);
        inputEl.value = '';
        document.getElementById('char-counter').textContent = '0/500 caractères';
    }
});

document.querySelectorAll('.quick-query').forEach(btn => {
    btn.addEventListener('click', function() {
        const query = this.dataset.query || this.textContent.trim();
        // remove welcome
        const welcomeMsg = document.querySelector('.welcome-message');
        if (welcomeMsg) welcomeMsg.remove();
        sendAIQuery(query);
    });
});

function sendAIQuery(query) {
    if (isProcessing) return;
    isProcessing = true;
    sendBtn.disabled = true;

    // add user message
    const userMsg = document.createElement('div');
    userMsg.className = 'ai-message ai-user';
    userMsg.innerHTML = `${escapeHtml(query)}<div class="ai-timestamp">${getCurrentTime()}</div>`;
    messagesContainer.appendChild(userMsg);

    const typingIndicator = document.createElement('div');
    typingIndicator.className = 'ai-message ai-assistant typing-indicator';
    typingIndicator.innerHTML = '<span></span><span></span><span></span>';
    messagesContainer.appendChild(typingIndicator);
    scrollToBottom();

    fetch('/mon_projet/gestion_clinique1/assistant/process_query.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'query=' + encodeURIComponent(query)
    })
    .then(res => res.json())
    .then(data => {
        typingIndicator.remove();
        const assistantMsg = document.createElement('div');
        assistantMsg.className = 'ai-message ai-assistant';
        if (data.success) {
            assistantMsg.innerHTML = `${formatMessage(data.message)}<div class="ai-timestamp">${data.timestamp || getCurrentTime()}</div>`;
        } else {
            assistantMsg.innerHTML = `<span class="text-danger">${escapeHtml(data.message)}</span><div class="ai-timestamp">${getCurrentTime()}</div>`;
        }
        messagesContainer.appendChild(assistantMsg);
        scrollToBottom();
    })
    .catch(err => {
        typingIndicator.remove();
        const errMsg = document.createElement('div');
        errMsg.className = 'ai-message ai-assistant';
        errMsg.innerHTML = `<span class="text-danger">❌ Erreur de connexion. Veuillez réessayer.</span><div class="ai-timestamp">${getCurrentTime()}</div>`;
        messagesContainer.appendChild(errMsg);
        scrollToBottom();
        console.error(err);
    })
    .finally(() => { isProcessing = false; sendBtn.disabled = false; inputEl.focus(); });
}

function clearChat() {
    if (!confirm('Voulez-vous effacer la conversation ?')) return;
    messagesContainer.innerHTML = `<div class="text-center py-4 welcome-message">...Conversation effacée...</div>`;
}

function scrollToBottom(){ setTimeout(()=>{ messagesContainer.scrollTop = messagesContainer.scrollHeight; }, 100); }
function getCurrentTime(){ return new Date().toLocaleTimeString('fr-FR',{hour:'2-digit',minute:'2-digit'}); }
function escapeHtml(text){ const d=document.createElement('div'); d.textContent=text; return d.innerHTML; }
function formatMessage(text){ text = escapeHtml(text); text = text.replace(/\n/g,'<br>'); text = text.replace(/\*\*([^*]+)\*\*/g,'<strong>$1</strong>'); text = text.replace(/\*([^*]+)\*/g,'<em>$1</em>'); return text; }
</script>
