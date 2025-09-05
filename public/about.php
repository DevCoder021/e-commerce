<?php
session_start();

// On inclut le fichier de connexion à la base de données qui crée la variable $conn
require_once '../includes/database.php';

// On inclut le fichier de chargement des paramètres pour avoir accès à la variable $settings
require_once '../includes/settings_loader.php';

// Définit la page active pour la navigation
$active_page = 'a-propos'; 

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>À propos de nous - <?= htmlspecialchars($settings['store_name'] ?? 'FruitShop') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">

    <header class="bg-white shadow-sm sticky top-0 z-50">
        <div class="bg-gray-100 py-2 text-sm">
            <div class="container mx-auto px-4 flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <span class="flex items-center"><i class="fas fa-envelope text-green-600 mr-2"></i><?= htmlspecialchars($settings['contact_email'] ?? 'info@fruitshop.com') ?></span>
                    <span class="flex items-center"><i class="fas fa-map-marker-alt text-green-600 mr-2"></i><?= htmlspecialchars($settings['store_address'] ?? '154, Next Tower, NYC') ?></span>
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
            <h1 class="text-4xl font-bold text-gray-800 mb-8 text-center">À propos de notre boutique</h1>
            <div class="bg-white rounded-lg p-8 shadow-md">
                <p class="text-gray-600 mb-4">Bienvenue sur **<?= htmlspecialchars($settings['store_name'] ?? 'votre boutique e-commerce') ?>**. Nous sommes passionnés par les produits de haute qualité et nous nous engageons à offrir à nos clients la meilleure expérience d'achat en ligne possible.</p>

                <p class="text-gray-600 mb-4">Notre mission est de vous proposer une sélection de produits uniques et durables, tout en vous garantissant un service client exceptionnel. Que vous cherchiez des produits technologiques, des vêtements ou des articles pour la maison, nous avons ce qu'il vous faut.</p>

                <h2 class="text-2xl font-bold text-gray-800 mb-4">Notre équipe</h2>
                <p class="text-gray-600 mb-4">Notre équipe est composée de professionnels dévoués, experts dans leur domaine, qui travaillent sans relâche pour dénicher les meilleurs produits et vous les proposer au meilleur prix.</p>

                <h2 class="text-2xl font-bold text-gray-800 mb-4">Nos valeurs</h2>
                <ul class="list-disc list-inside text-gray-600 space-y-2">
                    <li>**Qualité :** Nous ne sélectionnons que des produits fiables et de haute qualité.</li>
                    <li>**Clientèle :** La satisfaction de nos clients est notre priorité absolue.</li>
                    <li>**Innovation :** Nous cherchons constamment à améliorer notre service et notre catalogue.</li>
                </ul>
                
                <p class="text-gray-600 mt-6">Merci de faire partie de notre aventure !</p>
            </div>
        </div>
    </main>
    
    <footer class="bg-gray-800 text-white py-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <div class="flex items-center mb-4">
                        <i class="fas fa-leaf text-green-500 text-2xl mr-2"></i>
                        <span class="text-xl font-bold"><?= htmlspecialchars($settings['store_name'] ?? 'FruitShop') ?></span>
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
                        <li class="flex items-center"><i class="fas fa-map-marker-alt mr-2"></i><?= htmlspecialchars($settings['store_address'] ?? '154, Next Tower, NYC') ?></li>
                        <li class="flex items-center"><i class="fas fa-phone mr-2"></i><?= htmlspecialchars($settings['contact_phone'] ?? '+33 1 23 45 67 89') ?></li>
                        <li class="flex items-center"><i class="fas fa-envelope mr-2"></i><?= htmlspecialchars($settings['contact_email'] ?? 'info@fruitshop.com') ?></li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; 2025 <?= htmlspecialchars($settings['store_name'] ?? 'FruitShop') ?>. Tous droits réservés.</p>
            </div>
        </div>
    </footer>
</body>
</html>