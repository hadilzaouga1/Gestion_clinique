<?php
// Configuration de l'Assistant AI
define('AI_ASSISTANT_ENABLED', true);
define('AI_MAX_RESPONSE_LENGTH', 500);
define('AI_DEFAULT_LANGUAGE', 'fr');

// Types de requêtes supportées
$ai_supported_queries = [
    'statistiques' => ['stats', 'statistique', 'nombre', 'combien'],
    'recherche' => ['chercher', 'trouver', 'recherche'],
    'aide' => ['aide', 'help', 'comment', 'comment faire'],
    'rapport' => ['rapport', 'report', 'bilan'],
    'prediction' => ['prediction', 'prévoir', 'estimer']
];
?>