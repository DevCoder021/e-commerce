<?php
session_start();
require_once '../includes/database.php';

// Vérifie si l'utilisateur est un administrateur
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login_admin.php");
    exit();
}

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id > 0) {
    $sql = "DELETE FROM products WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    
    if ($stmt->execute()) {
        // Redirection vers la page de gestion des produits après la suppression
        header("Location: manage_products.php?status=success&message=Produit%20supprimé%20avec%20succès.");
        exit();
    } else {
        // Redirection avec un message d'erreur
        header("Location: manage_products.php?status=error&message=Erreur%20lors%20de%20la%20suppression.");
        exit();
    }
    $stmt->close();
} else {
    header("Location: manage_products.php?status=error&message=ID%20de%20produit%20manquant.");
    exit();
}

$conn->close();
?>