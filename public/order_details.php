<?php
session_start();
require_once '../includes/database.php';

// Rediriger si l'utilisateur n'est pas connecté ou si aucun ID de commande n'est fourni
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: account.php'); // Rediriger si l'ID n'est pas valide
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = $_GET['id'];

// Récupérer les informations de la commande
$order_details = null;
$sql_order = "SELECT id, total_amount, order_date FROM orders WHERE id = ? AND user_id = ?";
$stmt_order = $conn->prepare($sql_order);
$stmt_order->bind_param("ii", $order_id, $user_id);
$stmt_order->execute();
$result_order = $stmt_order->get_result();

if ($result_order->num_rows > 0) {
    $order_details = $result_order->fetch_assoc();
}
$stmt_order->close();

// Si la commande n'existe pas ou n'appartient pas à l'utilisateur, on le redirige
if (!$order_details) {
    header('Location: account.php');
    exit;
}

// Récupérer les articles de la commande
$order_items = [];
$sql_items = "SELECT oi.quantity, oi.price_per_item, p.name, p.image 
              FROM order_items oi
              JOIN products p ON oi.product_id = p.id
              WHERE oi.order_id = ?";
$stmt_items = $conn->prepare($sql_items);
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$result_items = $stmt_items->get_result();
while ($row = $result_items->fetch_assoc()) {
    $order_items[] = $row;
}
$stmt_items->close();
$conn->close();

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails de la commande #<?php echo htmlspecialchars($order_id); ?> - FruitShop</title>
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
            <h1 class="text-4xl font-bold text-gray-800 mb-8 text-center">Détails de la commande</h1>
            
            <div class="bg-white p-8 rounded-lg product-shadow max-w-4xl mx-auto">
                <div class="flex justify-between items-center mb-6 border-b pb-4">
                    <div>
                        <p class="text-xl font-semibold text-gray-800">Commande n° <?php echo htmlspecialchars($order_details['id']); ?></p>
                        <p class="text-gray-500 text-sm">Passée le <?php echo date('d/m/Y', strtotime($order_details['order_date'])); ?></p>
                    </div>
                    <div>
                        <a href="account.php" class="text-green-600 hover:underline"><i class="fas fa-arrow-left mr-2"></i>Retour à l'historique</a>
                    </div>
                </div>

                <div class="space-y-4">
                    <h2 class="text-2xl font-bold text-gray-800">Articles commandés</h2>
                    <?php if (!empty($order_items)): ?>
                        <div class="border rounded-lg overflow-hidden">
                            <?php foreach ($order_items as $item): ?>
                                <div class="flex items-center p-4 border-b last:border-b-0">
                                    <img src="assets/images/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="w-16 h-16 object-cover rounded-md mr-6">
                                    <div class="flex-grow">
                                        <p class="font-semibold text-lg text-gray-800"><?php echo htmlspecialchars($item['name']); ?></p>
                                        <p class="text-sm text-gray-500">Prix unitaire : <?php echo number_format($item['price_per_item'], 0, ',', '.'); ?> FCFA</p>
                                    </div>
                                    <div class="flex-shrink-0 text-right">
                                        <p class="font-bold text-gray-800">x <?php echo htmlspecialchars($item['quantity']); ?></p>
                                        <p class="text-lg text-green-600 font-semibold"><?php echo number_format($item['price_per_item'] * $item['quantity'], 0, ',', '.'); ?> FCFA</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-gray-500">Aucun article trouvé pour cette commande.</p>
                    <?php endif; ?>
                </div>

                <div class="flex justify-end mt-8 border-t pt-4">
                    <div class="text-xl font-bold text-gray-800">
                        Total de la commande : <span class="text-green-600"><?php echo number_format($order_details['total_amount'], 0, ',', '.'); ?> FCFA</span>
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