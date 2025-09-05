<?php
// Après la validation d'une nouvelle commande :
$order_id = $conn->insert_id; // Supposons que vous avez récupéré l'ID de la commande
$message = "Nouvelle commande n°" . $order_id . " en attente de traitement.";

$sql = "INSERT INTO notifications (message, is_read) VALUES (?, 0)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $message);
$stmt->execute();
$stmt->close();

?>