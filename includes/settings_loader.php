<?php
// Vérifie si la connexion à la base de données est déjà disponible
if (empty($conn)) {
    require_once 'database.php';
}

// Tableau pour stocker les paramètres
$settings = [];

// Récupère les paramètres de la base de données
$sql = "SELECT setting_key, setting_value FROM settings";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Ferme la connexion si elle n'est pas déjà ouverte ailleurs (facultatif)
// $conn->close();
?>