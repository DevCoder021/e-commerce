<?php
// Assurez-vous que session_start() est la première instruction
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $sql = "SELECT id, email, password FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        header('Location: account.php');
        exit;
    } else {
        $error_message = 'Email ou mot de passe incorrect.';
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - FruitShop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .product-shadow { box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .btn-primary { background: linear-gradient(135deg, #8BC34A 0%, #7CB342 100%); }
        .btn-primary:hover { background: linear-gradient(135deg, #7CB342 0%, #689F38 100%); }
    </style>
</head>
<body class="bg-gray-50 flex flex-col items-center min-h-screen">

    <header class="w-full bg-white shadow-sm py-4 mb-8">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <a href="index.php" class="flex items-center">
                <i class="fas fa-leaf text-green-600 text-2xl mr-2"></i>
                <span class="text-xl font-bold text-gray-800">FruitShop</span>
            </a>
            <a href="index.php" class="text-gray-700 hover:text-green-600 font-medium hidden md:inline">
                Retour à l'accueil
            </a>
        </div>
    </header>

    <div class="w-full max-w-md bg-white p-8 rounded-lg product-shadow">
        <div class="text-center mb-6">
            <i class="fas fa-leaf text-green-600 text-3xl mb-2"></i>
            <h1 class="text-3xl font-bold text-gray-800">Connexion</h1>
            <p class="text-gray-600 mt-2">Accédez à votre compte FruitShop</p>
        </div>

        <?php if ($error_message): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($error_message); ?></span>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="mb-4">
                <label for="email" class="block text-gray-700 font-medium mb-2">Adresse email</label>
                <input type="email" id="email" name="email" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" required>
            </div>
            <div class="mb-6">
                <label for="password" class="block text-gray-700 font-medium mb-2">Mot de passe</label>
                <input type="password" id="password" name="password" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" required>
            </div>
            <button type="submit" class="btn-primary text-white w-full py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-300">
                Se connecter
            </button>
        </form>

        <p class="text-center text-gray-600 mt-4 text-sm">
            Vous n'avez pas de compte ? 
            <a href="register.php" class="text-green-600 font-medium hover:underline">Inscrivez-vous ici</a>
        </p>
    </div>
</body>
</html>