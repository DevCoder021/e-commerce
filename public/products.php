<?php
session_start();
require_once '../includes/database.php';

// Définit la page active pour l'en-tête
$active_page = 'produits';

// Initialise un tableau pour stocker les catégories
$categories = [];
$sql_categories = "SELECT id, name FROM categories ORDER BY name ASC";
$result_categories = $conn->query($sql_categories);
while ($row = $result_categories->fetch_assoc()) {
    $categories[] = $row;
}

// Récupère l'ID de la catégorie depuis l'URL (si elle existe)
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;

// Requête SQL pour récupérer les produits
$products = [];
$sql_products = "SELECT id, name, price, image FROM products";

if ($category_id) {
    // Si une catégorie est sélectionnée, on ajoute un filtre
    $sql_products .= " WHERE category_id = ?";
    $stmt = $conn->prepare($sql_products);
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result_products = $stmt->get_result();
} else {
    // Sinon, on récupère tous les produits
    $result_products = $conn->query($sql_products);
}

while ($row = $result_products->fetch_assoc()) {
    $products[] = $row;
}

if (isset($stmt)) {
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produits par Catégorie - FruitShop</title>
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
            <h1 class="text-4xl font-bold text-gray-800 mb-8 text-center">Nos Produits</h1>
            
            <div class="bg-white p-4 rounded-lg product-shadow mb-8 flex justify-center flex-wrap gap-4">
                <a href="products.php" class="py-2 px-6 rounded-full font-medium transition-colors duration-300
                    <?php echo (!$category_id) ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-green-500 hover:text-white'; ?>">
                    Toutes les catégories
                </a>
                <?php foreach ($categories as $category): ?>
                    <a href="products.php?category=<?php echo htmlspecialchars($category['id']); ?>" class="py-2 px-6 rounded-full font-medium transition-colors duration-300
                        <?php echo ($category_id == $category['id']) ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-green-500 hover:text-white'; ?>">
                        <?php echo htmlspecialchars($category['name']); ?>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                <?php if (empty($products)): ?>
                    <p class="col-span-full text-center text-gray-500">Aucun produit ne correspond à cette catégorie.</p>
                <?php endif; ?>

                <?php foreach ($products as $product): ?>
                <div class="bg-white rounded-lg overflow-hidden product-shadow transition-transform transform hover:scale-105">
                    <a href="product.php?id=<?php echo htmlspecialchars($product['id']); ?>">
                        <img src="assets/images/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-full h-48 object-cover">
                    </a>
                    <div class="p-4 text-center">
                        <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="text-green-600 font-bold mt-1"><?php echo number_format($product['price'], 0, ',', '.'); ?> FCFA</p>
                        <a href="product.php?id=<?php echo htmlspecialchars($product['id']); ?>" class="inline-block mt-4 btn-primary text-white px-4 py-2 rounded-lg font-medium hover:shadow-lg transition-all duration-300">
                            Voir le produit
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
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