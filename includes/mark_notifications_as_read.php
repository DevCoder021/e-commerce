<?php
session_start();
// Inclure le fichier de connexion à la base de données
// Le chemin est relatif au fichier actuel (public/mark_notifications_as_read.php)
require_once '../includes/database.php';

// Vérifier si l'utilisateur est un administrateur pour la sécurité
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Accès non autorisé.']);
    exit();
}

// Vérifier que la méthode est bien POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Préparez la requête pour marquer toutes les notifications comme lues
    // On met is_read à 1 pour les marquer comme lues
    $sql = "UPDATE notifications SET is_read = 1";
    $stmt = $conn->prepare($sql);

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }
    
    $stmt->close();
    $conn->close();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée.']);
}
?>