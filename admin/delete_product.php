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
    // Récupérer le nom du produit AVANT la suppression
    $sql_select = "SELECT name FROM products WHERE id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $product_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();
    $product = $result->fetch_assoc();
    $stmt_select->close();

    $product_name = $product ? htmlspecialchars($product['name']) : 'Produit inconnu';

    // Logique de suppression
    $sql_delete = "DELETE FROM products WHERE id = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    $stmt_delete->bind_param("i", $product_id);

    if ($stmt_delete->execute()) {
        // Log admin
        if (isset($_SESSION['admin_id'])) {
            $admin_id = $_SESSION['admin_id'];
            $action_description = "Produit supprimé : " . $product_name;
            $stmt_log = $conn->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)");
            $stmt_log->bind_param("is", $admin_id, $action_description);
            $stmt_log->execute();
            $stmt_log->close();
        }

        // Redirection vers la page de gestion des produits après la suppression
        header("Location: manage_products.php?status=success&message=Produit%20supprimé%20avec%20succès.");
        exit();
    } else {
        // Redirection avec un message d'erreur
        header("Location: manage_products.php?status=error&message=Erreur%20lors%20de%20la%20suppression.");
        exit();
    }
    $stmt_delete->close();
} else {
    header("Location: manage_products.php?status=error&message=ID%20de%20produit%20manquant.");
    exit();
}

$conn->close();
?>