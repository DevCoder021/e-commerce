<?php
session_start();
require_once '../includes/database.php';

// Vérification de la connexion de l'utilisateur. C'est la première étape.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Une fois qu'on a un utilisateur, on vérifie si le panier n'est pas vide.
// S'il n'y a rien dans le panier, le paiement est impossible.
if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

// Le reste du code...
// Récupérer les détails des produits du panier
$cart_products = [];
$total_price = 0;
$product_ids = array_keys($_SESSION['cart']);

if (!empty($product_ids)) {
    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
    $sql = "SELECT id, name, price, image FROM products WHERE id IN ($placeholders)";
    $stmt = $conn->prepare($sql);
    $types = str_repeat('i', count($product_ids));
    $stmt->bind_param($types, ...$product_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $row['quantity'] = $_SESSION['cart'][$row['id']];
        $row['subtotal'] = $row['price'] * $row['quantity'];
        $cart_products[$row['id']] = $row;
        $total_price += $row['subtotal'];
    }
    $stmt->close();
}

// Gérer la soumission du formulaire et enregistrer la commande
$order_placed = false;
$order_id = null; // Initialisation de la variable
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    
    $conn->begin_transaction();
    try {
        // 1. Insérer la commande dans la table `orders`
        $sql_order = "INSERT INTO orders (user_id, total_amount) VALUES (?, ?)";
        $stmt_order = $conn->prepare($sql_order);
        $stmt_order->bind_param("id", $_SESSION['user_id'], $total_price);
        $stmt_order->execute();
        $order_id = $stmt_order->insert_id;
        $stmt_order->close();
        
        // 2. Insérer chaque article du panier dans la table `order_items`
        $sql_items = "INSERT INTO order_items (order_id, product_id, quantity, price_per_item) VALUES (?, ?, ?, ?)";
        $stmt_items = $conn->prepare($sql_items);

        foreach ($cart_products as $product_id => $product_data) {
            $quantity = $product_data['quantity'];
            $price_per_item = $product_data['price'];
            $stmt_items->bind_param("iiid", $order_id, $product_id, $quantity, $price_per_item);
            $stmt_items->execute();
        }
        $stmt_items->close();

        // Valider la transaction si tout est OK
        $conn->commit();
        
        // Vider le panier
        $_SESSION['cart'] = [];
        
        // La commande est placée, nous pouvons afficher le message de succès
        $order_placed = true;
        
    } catch (mysqli_sql_exception $e) {
        $conn->rollback();
        // Afficher une erreur en cas de problème
        echo "Erreur lors du traitement de la commande : " . $e->getMessage();
        exit;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement - FruitShop</title>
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

    <section class="py-16">
        <div class="container mx-auto px-4">
            <?php if ($order_placed): ?>
                <div class="text-center bg-white p-10 rounded-lg product-shadow">
                    <i class="fas fa-check-circle text-green-500 text-5xl mb-4"></i>
                    <h2 class="text-3xl font-bold text-gray-800 mb-2">Commande confirmée !</h2>
                    <p class="text-gray-600">Merci pour votre achat. Votre commande n°<span class="font-bold"><?php echo htmlspecialchars($order_id); ?></span> a été traitée avec succès.</p>
                    <a href="index.php" class="mt-6 inline-block btn-primary text-white px-8 py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-300">
                        Retourner à la boutique
                    </a>
                </div>
            <?php else: ?>
                <h1 class="text-4xl font-bold text-gray-800 mb-8 text-center">Paiement</h1>
                
                <div class="flex flex-col lg:flex-row-reverse gap-8">
                    <div class="lg:w-1/3 bg-white p-6 rounded-lg product-shadow">
                        <h2 class="text-2xl font-bold text-gray-800 mb-4">Votre commande</h2>
                        <ul class="space-y-4 mb-6">
                            <?php 
                            foreach ($cart_products as $product_id => $product): 
                                $quantity = $_SESSION['cart'][$product_id];
                                $subtotal = $product['price'] * $quantity;
                            ?>
                                <li class="flex justify-between items-center border-b border-gray-200 pb-2">
                                    <div class="flex items-center">
                                        <img src="assets/images/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-12 h-12 object-cover rounded-md mr-4">
                                        <div class="text-gray-700">
                                            <p class="font-medium"><?php echo htmlspecialchars($product['name']); ?></p>
                                            <p class="text-sm text-gray-500">x <?php echo htmlspecialchars($quantity); ?></p>
                                        </div>
                                    </div>
                                    <span class="font-semibold text-gray-800"><?php echo number_format($subtotal, 0, ',', '.'); ?> FCFA</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        
                        <div class="flex justify-between items-center text-lg font-bold">
                            <span class="text-gray-800">Total :</span>
                            <span class="text-green-600"><?php echo number_format($total_price, 0, ',', '.'); ?> FCFA</span>
                        </div>
                    </div>

                    <div class="lg:w-2/3 bg-white p-6 rounded-lg product-shadow">
                        <h2 class="text-2xl font-bold text-gray-800 mb-6">Détails de facturation</h2>
                        <form action="checkout.php" method="POST">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                <div>
                                    <label for="first_name" class="block text-gray-700 font-medium mb-2">Prénom</label>
                                    <input type="text" id="first_name" name="first_name" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" required>
                                </div>
                                <div>
                                    <label for="last_name" class="block text-gray-700 font-medium mb-2">Nom de famille</label>
                                    <input type="text" id="last_name" name="last_name" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" required>
                                </div>
                                <div>
                                    <label for="email" class="block text-gray-700 font-medium mb-2">Adresse email</label>
                                    <input type="email" id="email" name="email" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" required>
                                </div>
                                <div>
                                    <label for="phone" class="block text-gray-700 font-medium mb-2">Numéro de téléphone</label>
                                    <input type="tel" id="phone" name="phone" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" required>
                                </div>
                            </div>
                            
                            <h3 class="text-xl font-bold text-gray-800 mb-4">Informations de livraison</h3>
                            <div class="mb-6">
                                <label for="address" class="block text-gray-700 font-medium mb-2">Adresse</label>
                                <input type="text" id="address" name="address" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" required>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                                <div>
                                    <label for="city" class="block text-gray-700 font-medium mb-2">Ville</label>
                                    <input type="text" id="city" name="city" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" required>
                                </div>
                                <div>
                                    <label for="country" class="block text-gray-700 font-medium mb-2">Pays</label>
                                    <input type="text" id="country" name="country" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" required>
                                </div>
                                <div>
                                    <label for="zip" class="block text-gray-700 font-medium mb-2">Code postal</label>
                                    <input type="text" id="zip" name="zip" class="w-full border rounded-lg p-3 focus:outline-none focus:ring-2 focus:ring-green-500" required>
                                </div>
                            </div>

                            <button type="submit" name="place_order" class="btn-primary text-white w-full text-center py-3 rounded-lg font-medium hover:shadow-lg transition-all duration-300">
                                Valider la commande
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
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