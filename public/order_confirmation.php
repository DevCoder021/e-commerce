<?php
session_start();

// S'assurer qu'un ID de commande est passé dans l'URL
if (!isset($_GET['order_id'])) {
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de Commande - FruitShop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .btn-primary { background: linear-gradient(135deg, #8BC34A 0%, #7CB342 100%); }
        .btn-primary:hover { background: linear-gradient(135deg, #7CB342 0%, #689F38 100%); }
    </style>
</head>
<body class="bg-gray-50 flex items-center justify-center h-screen">

    <div class="w-full max-w-xl bg-white p-10 rounded-lg shadow-lg text-center">
        <i class="fas fa-check-circle text-green-500 text-6xl mb-4 animate-bounce"></i>
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Commande confirmée !</h1>
        <p class="text-gray-600 mb-6">Merci pour votre achat. Votre commande #<span class="font-bold"><?php echo htmlspecialchars($_GET['order_id']); ?></span> a bien été enregistrée.</p>
        <a href="index.php" class="inline-block btn-primary text-white px-8 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-300">
            Retourner à la boutique
        </a>
    </div>

</body>
</html>