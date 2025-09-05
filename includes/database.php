<?php
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'ecommerce');

// connexion à la base de données ecommerce
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Vérifie la connexion
if ($conn->connect_error){
    die("Erreur de connexion à la base de données : " . $conn->connect_error);
}
?>