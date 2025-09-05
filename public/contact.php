<?php
session_start();

// Définit la page active pour l'en-tête
$active_page = 'contact';

// Variables pour les messages de statut
$status_message = '';
$status_class = '';

// Traitement du formulaire si le bouton "Envoyer" a été cliqué
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nettoyage et validation des données du formulaire
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    // Vérification basique des champs
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $status_message = "Tous les champs du formulaire sont obligatoires.";
        $status_class = "text-red-500";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $status_message = "Veuillez entrer une adresse email valide.";
        $status_class = "text-red-500";
    } else {
        // Préparation de l'e-mail
        $to = "info@fruitshop.com"; // Remplacez par votre adresse e-mail de destination
        $email_subject = "Nouveau message de contact : " . $subject;
        $email_body = "Vous avez reçu un nouveau message de votre formulaire de contact.\n\n";
        $email_body .= "Nom: " . $name . "\n";
        $email_body .= "Email: " . $email . "\n";
        $email_body .= "Sujet: " . $subject . "\n";
        $email_body .= "Message:\n" . $message;

        // Entêtes de l'e-mail
        $headers = "From: " . $name . " <" . $email . ">\r\n";
        $headers .= "Reply-To: " . $email . "\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

        // Envoi de l'e-mail
        if (mail($to, $email_subject, $email_body, $headers)) {
            $status_message = "Merci ! Votre message a été envoyé avec succès.";
            $status_class = "text-green-500";
        } else {
            $status_message = "Une erreur est survenue lors de l'envoi du message. Veuillez réessayer plus tard.";
            $status_class = "text-red-500";
        }
    }
}

// Après l'envoi d'un message depuis le formulaire de contact :
$message = "Vous avez reçu un nouveau message de contact.";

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
    <title>Contactez-nous - FruitShop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .btn-primary { background: linear-gradient(135deg, #8BC34A 0%, #7CB342 100%); }
        .btn-primary:hover { background: linear-gradient(135deg, #7CB342 0%, #689F38 100%); }
    </style>
</head>
<body class="bg-gray-50">

    <header class="bg-white shadow-sm sticky top-0 z-50">
        <div class="bg-gray-100 py-2 text-sm">
            <div class="container mx-auto px-4 flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <span class="flex items-center"><i class="fas fa-envelope text-green-600 mr-2"></i>info@fruitshop.com</span>
                    <span class="flex items-center"><i class="fas fa-map-marker-alt text-green-600 mr-2"></i>154, Next Tower, NYC</span>
                </div>
                <div class="flex items-center space-x-4">
                    <span>Français</span>
                    <div class="flex space-x-2">
                        <i class="fab fa-facebook text-gray-600 hover:text-green-600 cursor-pointer"></i>
                        <i class="fab fa-twitter text-gray-600 hover:text-green-600 cursor-pointer"></i>
                        <i class="fab fa-instagram text-gray-600 hover:text-green-600 cursor-pointer"></i>
                        <i class="fab fa-youtube text-gray-600 hover:text-green-600 cursor-pointer"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <nav class="container mx-auto px-4 py-4">
    <div class="flex items-center justify-between">
        <a href="index.php" class="flex items-center space-x-2">
            <i class="fas fa-leaf text-green-600 text-2xl"></i>
            <span class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($settings['store_name'] ?? 'FruitShop') ?></span>
        </a>

        <div class="hidden md:flex space-x-8 text-lg font-semibold">
            <a href="index.php" class="text-gray-700 hover:text-green-600 transition-colors duration-300 <?php echo ($active_page === 'accueil') ? 'text-green-600' : ''; ?>">Accueil</a>
            <a href="products.php" class="text-gray-700 hover:text-green-600 transition-colors duration-300 <?php echo ($active_page === 'produits') ? 'text-green-600' : ''; ?>">Produits</a>
            <a href="blog.php" class="text-gray-700 hover:text-green-600 transition-colors duration-300 <?php echo ($active_page === 'blog') ? 'text-green-600' : ''; ?>">Blog</a>
            <a href="contact.php" class="text-gray-700 hover:text-green-600 transition-colors duration-300 <?php echo ($active_page === 'contact') ? 'text-green-600' : ''; ?>">Contact</a>
            <a href="about.php" class="text-gray-700 hover:text-green-600 transition-colors duration-300 <?php echo ($active_page === 'a-propos') ? 'text-green-600' : ''; ?>">À propos</a>
        </div>
        
        <div class="flex items-center space-x-4">
            <div class="hidden md:flex items-center space-x-4">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="account.php" class="text-gray-700 hover:text-green-600 font-medium <?php echo ($active_page === 'compte') ? 'text-green-600' : ''; ?>">
                        <i class="fas fa-user"></i>
                    </a>
                    <a href="logout.php" class="text-gray-700 hover:text-red-600 font-medium">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="text-gray-700 hover:text-green-600 font-medium <?php echo ($active_page === 'connexion') ? 'text-green-600' : ''; ?>">
                        <i class="fas fa-user"></i>
                    </a>
                    <a href="register.php" class="text-gray-700 hover:text-green-600 font-medium <?php echo ($active_page === 'inscription') ? 'text-green-600' : ''; ?>">
                        <i class="fas fa-user-plus"></i>
                    </a>
                <?php endif; ?>
            </div>
            
            <a href="cart.php" class="text-gray-700 hover:text-green-600 relative <?php echo ($active_page === 'panier') ? 'text-green-600' : ''; ?>">
                <i class="fas fa-shopping-cart text-2xl"></i>
                <span class="absolute top-0 right-0 transform translate-x-1/2 -translate-y-1/2 bg-green-600 text-white text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center">
                    <?php echo isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0; ?>
                </span>
            </a>
        </div>
    </div>
</nav>
    </header>

    <main class="py-16">
        <div class="container mx-auto px-4">
            <h1 class="text-4xl font-bold text-gray-800 mb-4 text-center">Contactez-nous</h1>
            <p class="text-center text-gray-600 mb-8 max-w-2xl mx-auto">
                Vous avez une question ou une suggestion ? N'hésitez pas à nous contacter en remplissant le formulaire ci-dessous. Notre équipe vous répondra dans les plus brefs délais.
            </p>

            <div class="flex flex-col md:flex-row gap-8">
                <div class="md:w-1/2 bg-white p-8 rounded-lg shadow-md">
                    <h2 class="text-2xl font-semibold text-gray-800 mb-4">Envoyez-nous un message</h2>
                    
                    <?php if ($status_message): ?>
                        <div class="p-4 mb-4 text-sm rounded-lg <?php echo $status_class; ?> bg-opacity-20">
                            <?php echo $status_message; ?>
                        </div>
                    <?php endif; ?>

                    <form action="contact.php" method="POST">
                        <div class="mb-4">
                            <label for="name" class="block text-gray-700 font-medium mb-2">Nom complet</label>
                            <input type="text" id="name" name="name" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" required>
                        </div>
                        <div class="mb-4">
                            <label for="email" class="block text-gray-700 font-medium mb-2">Adresse email</label>
                            <input type="email" id="email" name="email" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" required>
                        </div>
                        <div class="mb-4">
                            <label for="subject" class="block text-gray-700 font-medium mb-2">Sujet</label>
                            <input type="text" id="subject" name="subject" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" required>
                        </div>
                        <div class="mb-4">
                            <label for="message" class="block text-gray-700 font-medium mb-2">Votre message</label>
                            <textarea id="message" name="message" rows="5" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500" required></textarea>
                        </div>
                        <div class="text-right">
                            <button type="submit" class="btn-primary text-white px-6 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-300">
                                Envoyer le message
                            </button>
                        </div>
                    </form>
                </div>
                
                <div class="md:w-1/2 bg-white p-8 rounded-lg shadow-md">
                    <h2 class="text-2xl font-semibold text-gray-800 mb-4">Informations de contact</h2>
                    <ul class="space-y-6 text-gray-600">
                        <li class="flex items-start">
                            <i class="fas fa-map-marker-alt text-green-600 text-2xl mr-4 mt-1"></i>
                            <div>
                                <h3 class="font-medium text-gray-800">Adresse</h3>
                                <p>154, Next Tower, New York, NY 10001, USA</p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-phone-alt text-green-600 text-2xl mr-4 mt-1"></i>
                            <div>
                                <h3 class="font-medium text-gray-800">Téléphone</h3>
                                <p>+33 1 23 45 67 89</p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <i class="fas fa-envelope text-green-600 text-2xl mr-4 mt-1"></i>
                            <div>
                                <h3 class="font-medium text-gray-800">Email</h3>
                                <p>info@fruitshop.com</p>
                            </div>
                        </li>
                    </ul>
                    <div class="mt-8">
                        <h3 class="font-medium text-gray-800 mb-2">Suivez-nous</h3>
                        <div class="flex space-x-3">
                            <a href="#" class="text-gray-600 hover:text-green-600 text-2xl"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="text-gray-600 hover:text-green-600 text-2xl"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="text-gray-600 hover:text-green-600 text-2xl"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="text-gray-600 hover:text-green-600 text-2xl"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-white py-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <div class="flex items-center mb-4">
                        <i class="fas fa-leaf text-green-500 text-2xl mr-2"></i>
                        <span class="text-xl font-bold">FruitShop</span>
                    </div>
                    <p class="text-gray-400 mb-4">Votre épicerie en ligne de confiance pour des fruits et légumes frais et biologiques.</p>
                    <div class="flex space-x-3">
                        <i class="fab fa-facebook text-gray-400 hover:text-green-500 cursor-pointer"></i>
                        <i class="fab fa-twitter text-gray-400 hover:text-green-500 cursor-pointer"></i>
                        <i class="fab fa-instagram text-gray-400 hover:text-green-500 cursor-pointer"></i>
                        <i class="fab fa-youtube text-gray-400 hover:text-green-500 cursor-pointer"></i>
                    </div>
                </div>
                
                <div>
                    <h3 class="font-semibold mb-4">Liens Rapides</h3>
                    <ul class="space-y-2 text-gray-400">
                        <li><a href="#" class="hover:text-green-500">Accueil</a></li>
                        <li><a href="#" class="hover:text-green-500">À Propos</a></li>
                        <li><a href="#" class="hover:text-green-500">Produits</a></li>
                        <li><a href="#" class="hover:text-green-500">Contact</a></li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="font-semibold mb-4">Catégories</h3>
                    <ul class="space-y-2 text-gray-400">
                        <li><a href="#" class="hover:text-green-500">Fruits Frais</a></li>
                        <li><a href="#" class="hover:text-green-500">Légumes</a></li>
                        <li><a href="#" class="hover:text-green-500">Produits Bio</a></li>
                        <li><a href="#" class="hover:text-green-500">Jus Naturels</a></li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="font-semibold mb-4">Contact Info</h3>
                    <ul class="space-y-2 text-gray-400">
                        <li class="flex items-center"><i class="fas fa-map-marker-alt mr-2"></i>154, Next Tower, NYC</li>
                        <li class="flex items-center"><i class="fas fa-phone mr-2"></i>+33 1 23 45 67 89</li>
                        <li class="flex items-center"><i class="fas fa-envelope mr-2"></i>info@fruitshop.com</li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; 2025 FruitShop. Tous droits réservés.</p>
            </div>
        </div>
    </footer>
</body>
</html>