<?php
// Assurez-vous que session_start() est la première instruction
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once '../includes/database.php';

// Rediriger l'utilisateur s'il est déjà connecté
if (isset($_SESSION['user_id'])) {
    header('Location: index.php'); // Ou vers une page de profil
    exit;
}

$error_message = '';
$success_message = '';
$first_name = '';
$last_name = '';
$phone = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation basique
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = 'Veuillez remplir tous les champs obligatoires.';
    } elseif ($password !== $confirm_password) {
        $error_message = 'Les mots de passe ne correspondent pas.';
    } else {
        // Vérifier si l'email existe déjà dans la base de données
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $error_message = 'Cette adresse email est déjà utilisée.';
        } else {
            // Hacher le mot de passe avant de l'insérer
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Requête INSERT mise à jour pour inclure les nouveaux champs
            $sql_insert = "INSERT INTO users (first_name, last_name, phone, email, password) VALUES (?, ?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("sssss", $first_name, $last_name, $phone, $email, $hashed_password);

            if ($stmt_insert->execute()) {
                $success_message = 'Inscription réussie ! Vous pouvez maintenant vous connecter.';
                // Réinitialiser les champs du formulaire après une inscription réussie
                $first_name = $last_name = $phone = $email = '';
            } else {
                $error_message = 'Erreur lors de l\'inscription. Veuillez réessayer.';
            }
            $stmt_insert->close();
        }
        $stmt->close();
    }
}

// Après qu'un nouvel utilisateur s'est inscrit :
$user_email = $_POST['email']; // Supposons que vous avez récupéré l'email de l'utilisateur
$message = "Un nouvel utilisateur vient de s'inscrire : " . $user_email . ".";

$sql = "INSERT INTO notifications (message, is_read) VALUES (?, 0)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $message);
$stmt->execute();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - FruitShop</title>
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
            <h1 class="text-3xl font-bold text-gray-800">Inscription</h1>
            <p class="text-gray-600 mt-2">Créez votre compte FruitShop</p>
        </div>

        <?php if ($error_message): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($error_message); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg relative mb-4" role="alert">
                <span class="block sm:inline"><?php echo htmlspecialchars($success_message); ?></span>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <div class="mb-4">
                <label for="first_name" class="block text-gray-700 font-medium mb-2">Prénom</label>
                <input type="text" id="first_name" name="first_name" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" value="<?php echo htmlspecialchars($first_name); ?>" required>
            </div>
            <div class="mb-4">
                <label for="last_name" class="block text-gray-700 font-medium mb-2">Nom</label>
                <input type="text" id="last_name" name="last_name" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" value="<?php echo htmlspecialchars($last_name); ?>" required>
            </div>
            <div class="mb-4">
                <label for="phone" class="block text-gray-700 font-medium mb-2">Téléphone</label>
                <input type="tel" id="phone" name="phone" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" value="<?php echo htmlspecialchars($phone); ?>">
            </div>
            <div class="mb-4">
                <label for="email" class="block text-gray-700 font-medium mb-2">Adresse email</label>
                <input type="email" id="email" name="email" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            <div class="mb-4">
                <label for="password" class="block text-gray-700 font-medium mb-2">Mot de passe</label>
                <input type="password" id="password" name="password" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" required>
            </div>
            <div class="mb-6">
                <label for="confirm_password" class="block text-gray-700 font-medium mb-2">Confirmer le mot de passe</label>
                <input type="password" id="confirm_password" name="confirm_password" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" required>
            </div>
            <button type="submit" class="btn-primary text-white w-full py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-300">
                S'inscrire
            </button>
        </form>

        <p class="text-center text-gray-600 mt-4 text-sm">
            Vous avez déjà un compte ? 
            <a href="login.php" class="text-green-600 font-medium hover:underline">Connectez-vous</a>
        </p>
    </div>
</body>
</html>