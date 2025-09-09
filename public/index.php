<?php
// Note: Le session_start() doit être la première instruction
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Assurez-vous d'inclure votre fichier de connexion à la base de données
require_once '../includes/database.php';

// Définit la page active pour l'en-tête
$active_page = 'accueil';

// Récupérer les données de la table 'promotions'
$promotions = [];
$promotions_sql = "SELECT title, subtitle, background_color, image, button_text, is_special FROM promotions";
$result_promotions = $conn->query($promotions_sql);
if ($result_promotions && $result_promotions->num_rows > 0) {
    while ($row = $result_promotions->fetch_assoc()) {
        $promotions[] = $row;
    }
}

// Récupérer les catégories de la base de données
$categories_sql = "SELECT DISTINCT category FROM products";
$result_categories = $conn->query($categories_sql);
$categories = [];
if ($result_categories) {
    while ($row = $result_categories->fetch_assoc()) {
        $categories[] = $row['category'];
    }
}

// Traitement des filtres (catégorie et stock)
$selected_category = isset($_GET['category']) ? $_GET['category'] : 'all';

// On commence la requête en filtrant d'abord sur la quantité en stock
$sql_products = "SELECT * FROM products WHERE stock_quantity > 0";
$params = [];
$types = '';

if ($selected_category != 'all') {
    $sql_products .= " AND category = ?";
    $params[] = $selected_category;
    $types .= 's';
}

$stmt_products = $conn->prepare($sql_products);
if ($types) {
    $stmt_products->bind_param($types, ...$params);
}
$stmt_products->execute();
$result_products = $stmt_products->get_result();

// ... (le reste de votre code HTML pour afficher les produits)
    



?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FruitShop - Épicerie en ligne</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .hero-bg { background: linear-gradient(135deg, #f8f9f4 0%, #e8edd5 100%); }
        .product-shadow { box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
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
            <?php require_once '../includes/settings_loader.php'; ?>
            <span class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($settings['store_name'] ?? 'FruitShop') ?>w</span>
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

    <section class="hero-bg py-20">
        <div class="container mx-auto px-4">
            <div class="flex flex-col lg:flex-row items-center justify-between">
                <div class="lg:w-1/2 mb-10 lg:mb-0">
                    <p class="text-green-600 font-medium mb-4">100% Produits Biologiques</p>
                    <h1 class="text-5xl font-bold text-gray-800 mb-6 leading-tight">
                        <span class="text-green-600">Savoureux & Sains</span><br>
                        Aliments Biologiques
                    </h1>
                    <a href="#our-products" class="btn-primary text-white px-8 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-300">
                        Acheter Maintenant
                    </a>
                </div>
                <div class="lg:w-1/2 flex justify-center">
                    <div class="relative">
                        <img src="assets/images/epicerie.jpeg" alt="Légumes frais" class="rounded-lg">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-16">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php
                if (!empty($promotions)) {
                    foreach ($promotions as $promo) {
                        if ($promo['is_special']) {
                            ?>
                            <div class="<?php echo htmlspecialchars($promo['background_color']); ?> rounded-2xl p-8 relative overflow-hidden">
                                <div class="relative z-10">
                                    <h3 class="text-2xl font-bold text-gray-800 mb-2"><?php echo nl2br(htmlspecialchars($promo['title'])); ?></h3>
                                    <p class="text-gray-600 mb-4"><?php echo nl2br(htmlspecialchars($promo['subtitle'])); ?></p>
                                    <?php if ($promo['button_text']) { ?>
                                        <button class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition-colors">
                                            <?php echo htmlspecialchars($promo['button_text']); ?>
                                        </button>
                                    <?php } ?>
                                </div>
                                <div class="absolute right-0 bottom-0">
                                    <img src="assets/images/<?php echo htmlspecialchars($promo['image']); ?>" alt="<?php echo htmlspecialchars($promo['title']); ?>" class="w-32 h-32 object-cover">
                                </div>
                            </div>
                            <?php
                        } else {
                            ?>
                            <div class="<?php echo htmlspecialchars($promo['background_color']); ?> rounded-2xl p-6 product-shadow flex flex-col items-center">
                                <img src="assets/images/<?php echo htmlspecialchars($promo['image']); ?>" alt="<?php echo htmlspecialchars($promo['title']); ?>" class="w-24 h-24 object-cover mx-auto mb-4">
                                <h3 class="text-lg font-bold text-gray-800 mb-2 text-center"><?php echo htmlspecialchars($promo['title']); ?></h3>
                                <?php if ($promo['subtitle']) { ?>
                                    <p class="text-green-600 font-bold text-xl"><?php echo htmlspecialchars($promo['subtitle']); ?></p>
                                <?php } ?>
                                <?php if ($promo['button_text']) { ?>
                                    <button class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition-colors mt-4">
                                        <?php echo htmlspecialchars($promo['button_text']); ?>
                                    </button>
                                <?php } ?>
                            </div>
                            <?php
                        }
                    }
                }
                ?>
            </div>
        </div>
    </section>

    <section class="py-16 bg-white" id="our-products">
        <div class="container mx-auto px-4">
            <h2 class="text-4xl font-bold text-center text-gray-800 mb-12">Nos Produits</h2>
            
            <div class="flex justify-center flex-wrap gap-4 mb-4">
                <div class="flex flex-wrap justify-center space-x-4 bg-gray-100 rounded-full p-2">
                    <a href="index.php#our-products" class="px-6 py-2 rounded-full font-medium <?php echo ($selected_category == 'all') ? 'bg-green-600 text-white' : 'text-gray-600 hover:text-green-600'; ?>">Tous les produits</a>
                    <?php foreach ($categories as $category) { ?>
                        <a href="?category=<?php echo urlencode($category); ?>#our-products" class="px-6 py-2 rounded-full font-medium <?php echo ($selected_category == $category) ? 'bg-green-600 text-white' : 'text-gray-600 hover:text-green-600'; ?>">
                            <?php echo htmlspecialchars(strtoupper($category)); ?>
                        </a>
                    <?php } ?>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php
                if ($result_products && $result_products->num_rows > 0) {
                    while($row = $result_products->fetch_assoc()) {
                        ?>
                        <div class="bg-white rounded-xl product-shadow overflow-hidden hover:shadow-xl transition-shadow duration-300">
                            <div class="relative">
                                <a href="product.php?id=<?php echo $row['id']; ?>">
                                    <img class="w-full h-48 object-cover object-center" src="assets/images/<?php echo $row['image']; ?>" alt="<?php echo $row['name']; ?>">
                                </a>
                                <span class="absolute top-3 left-3 bg-green-600 text-white text-xs px-2 py-1 rounded">FRESH</span>
                            </div>
                            <div class="p-4">
                                <div class="flex text-yellow-500 mb-2">
                                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                                </div>
                                <h3 class="font-semibold text-gray-800 mb-2"><?php echo $row['name']; ?></h3>
                                <div class="flex items-center space-x-2">
                                    <p class="text-green-600 font-bold text-lg"><?php echo number_format($row['price'], 0, ',', '.'); ?> FCFA</p>
                                </div>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    echo "<p class='text-center'>Aucun produit n'a été trouvé.</p>";
                }
                ?>
            </div>
        </div>
    </section>

    <section class="bg-green-50 py-16">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-3xl font-bold text-gray-800 mb-4">Restez informé de nos dernières offres</h2>
            <p class="text-gray-600 mb-8">Inscrivez-vous à notre newsletter et recevez 10% de réduction sur votre première commande</p>
            <div class="max-w-md mx-auto flex">
                <input type="email" placeholder="Votre adresse email" class="flex-1 px-4 py-3 rounded-l-lg border border-gray-300 focus:outline-none focus:border-green-500">
                <button class="bg-green-600 text-white px-6 py-3 rounded-r-lg hover:bg-green-700 transition-colors">
                    S'inscrire
                </button>
            </div>
        </div>
    </section>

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
<?php
// Fermer la connexion à la base de données à la toute fin du script
if (isset($stmt_products)) {
    $stmt_products->close();
}
if (isset($result_categories)) {
    $result_categories->close();
}
if (isset($result_promotions)) {
    $result_promotions->close();
}
$conn->close();
?>