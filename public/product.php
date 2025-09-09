<?php
session_start();
require_once '../includes/database.php';
require_once '../src/classes/Product.php';

// Vérifier si un ID de produit est passé dans l'URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php'); // Rediriger si l'ID est manquant ou invalide
    exit;
}

$product_id = intval($_GET['id']);

// Gérer l'ajout au panier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id_post = $_POST['product_id'];
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

    // Initialiser le panier s'il n'existe pas
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Étape 1 : Récupérer la quantité de stock actuelle et le nom du produit
    $stmt_stock = $conn->prepare("SELECT name, stock_quantity FROM products WHERE id = ?");
    $stmt_stock->bind_param("i", $product_id_post);
    $stmt_stock->execute();
    $result_stock = $stmt_stock->get_result();
    $product = $result_stock->fetch_assoc();

    if ($product) {
        $product_name = $product['name'];
        $current_stock = $product['stock_quantity'];

        // Étape 2 : Mettre à jour le panier en mémoire
        if (isset($_SESSION['cart'][$product_id_post])) {
            $_SESSION['cart'][$product_id_post] += $quantity;
        } else {
            $_SESSION['cart'][$product_id_post] = $quantity;
        }

        // Étape 3 : Mettre à jour le stock dans la base de données
        $new_stock = $current_stock - $quantity;
        $stmt_update_stock = $conn->prepare("UPDATE products SET stock_quantity = ? WHERE id = ?");
        $stmt_update_stock->bind_param("ii", $new_stock, $product_id_post);
        $stmt_update_stock->execute();

        // Étape 4 : Gérer les notifications de stock
        if ($new_stock <= 5 && $new_stock > 0) {
            // Insérer une notification pour stock faible
            $notification_type = 'stock';
            $notification_message = "⚠️ Alerte de stock faible : Le produit '{$product_name}' a un stock de seulement {$new_stock} unités.";
            $stmt_notif = $conn->prepare("INSERT INTO notifications (type, message, related_id) VALUES (?, ?, ?)");
            $stmt_notif->bind_param("ssi", $notification_type, $notification_message, $product_id_post);
            $stmt_notif->execute();
        } elseif ($new_stock <= 0) {
            // Insérer une notification pour rupture de stock
            $notification_type = 'stock';
            $notification_message = "❌ Rupture de stock : Le produit '{$product_name}' est maintenant épuisé.";
            $stmt_notif = $conn->prepare("INSERT INTO notifications (type, message, related_id) VALUES (?, ?, ?)");
            $stmt_notif->bind_param("ssi", $notification_type, $notification_message, $product_id_post);
            $stmt_notif->execute();
        }
    }

    // Rediriger pour éviter que le rechargement de la page n'ajoute à nouveau le produit
    header('Location: product.php?id=' . $product_id_post);
    exit;
}

// --------------------------------------------------------------------------------------------------
// Logique d'ajout d'un produit aux favoris et de soumission de commentaires
// --------------------------------------------------------------------------------------------------

// Gérer l'ajout aux favoris
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_favorites'])) {
    if (!isset($_SESSION['user_id'])) {
        // Rediriger vers la page de connexion client si non connecté
        $_SESSION['message'] = "Veuillez vous connecter pour ajouter un produit à vos favoris.";
        $_SESSION['message_type'] = "error";
        header('Location: login.php');
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $product_id_to_add = $_POST['product_id'];

    $sql_check = "SELECT id FROM favorites WHERE user_id = ? AND product_id = ?";
    if ($stmt_check = $conn->prepare($sql_check)) {
        $stmt_check->bind_param("ii", $user_id, $product_id_to_add);
        $stmt_check->execute();
        $stmt_check->store_result();
        if ($stmt_check->num_rows === 0) {
            $sql_insert = "INSERT INTO favorites (user_id, product_id) VALUES (?, ?)";
            if ($stmt_insert = $conn->prepare($sql_insert)) {
                $stmt_insert->bind_param("ii", $user_id, $product_id_to_add);
                $stmt_insert->execute();
                $_SESSION['message'] = "Produit ajouté à vos favoris !";
                $_SESSION['message_type'] = "success";
                $stmt_insert->close();
            }
        } else {
            $_SESSION['message'] = "Ce produit est déjà dans vos favoris.";
            $_SESSION['message_type'] = "info";
        }
        $stmt_check->close();
    }
    header('Location: product.php?id=' . $product_id_to_add);
    exit;
}

// Gérer la soumission de commentaire et de note
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['message'] = "Veuillez vous connecter pour laisser un commentaire.";
        $_SESSION['message_type'] = "error";
        header('Location: login.php');
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $product_id_to_review = $_POST['product_id'];
    $rating = intval($_POST['rating']);
    $comment = trim($_POST['comment']);

    if (!empty($comment) && $rating > 0 && $rating <= 5) {
        $sql_insert_review = "INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (?, ?, ?, ?)";
        if ($stmt_review = $conn->prepare($sql_insert_review)) {
            $stmt_review->bind_param("iiis", $user_id, $product_id_to_review, $rating, $comment);
            $stmt_review->execute();
            $_SESSION['message'] = "Merci pour votre commentaire !";
            $_SESSION['message_type'] = "success";
            $stmt_review->close();
        } else {
            $_SESSION['message'] = "Erreur de préparation de la requête de commentaire.";
            $_SESSION['message_type'] = "error";
        }
    } else {
        $_SESSION['message'] = "Veuillez remplir le commentaire et donner une note (1 à 5).";
        $_SESSION['message_type'] = "error";
    }
    header('Location: product.php?id=' . $product_id_to_review);
    exit;
}

// --------------------------------------------------------------------------------------------------
// Préparer la requête pour obtenir les détails du produit et sa catégorie
$sql_product = "SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = ?";
if ($stmt_product = $conn->prepare($sql_product)) {
    $stmt_product->bind_param("i", $product_id);
    $stmt_product->execute();
    $result_product = $stmt_product->get_result();
    $product = $result_product->fetch_assoc();
    $stmt_product->close();
    if (!$product) {
        header('Location: index.php');
        exit;
    }
} else {
    // Gérer l'erreur de préparation de la requête
    die("Erreur de préparation de la requête.");
}

// Récupérer les commentaires et les notes
$reviews = [];
$average_rating = 0;
$sql_reviews = "SELECT r.comment, r.rating, r.created_at, CONCAT(u.first_name, ' ', u.last_name) AS user_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC";
if ($stmt_reviews = $conn->prepare($sql_reviews)) {
    $stmt_reviews->bind_param("i", $product_id);
    $stmt_reviews->execute();
    $result_reviews = $stmt_reviews->get_result();
    $total_rating = 0;
    $review_count = $result_reviews->num_rows;
    if ($review_count > 0) {
        while ($row = $result_reviews->fetch_assoc()) {
            $reviews[] = $row;
            $total_rating += $row['rating'];
        }
        $average_rating = round($total_rating / $review_count, 1);
    }
    $stmt_reviews->close();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> - FruitShop</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        .product-shadow { box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .btn-primary { background: linear-gradient(135deg, #8BC34A 0%, #7CB342 100%); }
        .btn-primary:hover { background: linear-gradient(135deg, #7CB342 0%, #689F38 100%); }
        .rating-star { color: #facc15; }
        .star-rating .far { color: #d1d5db; }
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

    <main class="container mx-auto px-4 py-12">
        <div class="lg:flex lg:space-x-12">
            <div class="lg:w-1/2 flex justify-center items-center p-8 bg-white rounded-2xl product-shadow mb-8 lg:mb-0">
                <img src="assets/images/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="rounded-lg max-h-96 w-auto">
            </div>

            <div class="lg:w-1/2">
                <p class="text-sm text-gray-500 mb-2"><?= htmlspecialchars($product['category_name']) ?></p>
                <h1 class="text-4xl font-bold text-gray-800 mb-4"><?= htmlspecialchars($product['name']) ?></h1>
                
                <div class="flex items-center mb-4">
                    <span class="text-yellow-400">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <?php if ($i <= $average_rating): ?>
                                <i class="fas fa-star"></i>
                            <?php else: ?>
                                <i class="far fa-star"></i>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </span>
                    <span class="text-gray-600 ml-2">(<?= $review_count ?> avis)</span>
                </div>
                
                <div class="flex items-baseline space-x-2 mb-6">
                    <span class="text-3xl font-bold text-green-600">
                        <?= number_format($product['price'], 0, ',', '.') ?> FCFA
                    </span>
                    <span class="text-sm text-gray-500 line-through">
                        <?php if (isset($product['original_price']) && $product['original_price'] > $product['price']): ?>
        <?= number_format($product['original_price'], 0, ',', '.') ?> FCFA
    <?php endif; ?>
                    </span>
                </div>

                <p class="text-gray-600 mb-6"><?= nl2br(htmlspecialchars($product['description'])) ?></p>

                <div class="bg-white p-6 rounded-xl border border-gray-200">
                    <form action="product.php?id=<?= htmlspecialchars($product['id']) ?>" method="POST" class="flex items-center space-x-4 mb-4">
                        <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['id']) ?>">
                        <div class="flex items-center border border-gray-300 rounded-full px-3 py-2">
                            <button type="button" onclick="this.parentNode.querySelector('input[type=number]').stepDown()" class="text-gray-600 hover:text-green-600"><i class="fas fa-minus"></i></button>
                            <input type="number" name="quantity" value="1" min="1" max="<?= htmlspecialchars($product['stock_quantity']) ?>" class="w-16 text-center border-none focus:ring-0">
                            <button type="button" onclick="this.parentNode.querySelector('input[type=number]').stepUp()" class="text-gray-600 hover:text-green-600"><i class="fas fa-plus"></i></button>
                        </div>
                        <button type="submit" name="add_to_cart" class="btn-primary text-white font-semibold py-3 px-6 rounded-full transition-transform transform hover:scale-105">
                            <i class="fas fa-shopping-cart mr-2"></i>Ajouter au panier
                        </button>
                    </form>
                    
                    <div class="text-gray-500 mb-4">
                        <?php if ($product['stock_quantity'] > 5): ?>
                            <span class="text-green-600">En stock (<?= htmlspecialchars($product['stock_quantity']) ?>)</span>
                        <?php elseif ($product['stock_quantity'] > 0): ?>
                            <span class="text-yellow-600">Stock faible (<?= htmlspecialchars($product['stock_quantity']) ?>)</span>
                        <?php else: ?>
                            <span class="text-red-600">Rupture de stock</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <form action="product.php?id=<?= htmlspecialchars($product['id']) ?>" method="POST" class="mt-4">
                    <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['id']) ?>">
                    <button type="submit" name="add_to_favorites" class="text-gray-600 hover:text-red-500 flex items-center space-x-2">
                        <i class="fas fa-heart"></i>
                        <span>Ajouter aux favoris</span>
                    </button>
                </form>
            </div>
        </div>

        <div class="mt-20">
            <h2 class="text-3xl font-bold text-gray-800 mb-8">Avis des clients</h2>
            <div class="bg-white p-8 rounded-2xl product-shadow">
                <?php if (!empty($reviews)): ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="border-b border-gray-200 pb-6 mb-6 last:border-b-0 last:pb-0 last:mb-0">
                            <div class="flex justify-between items-center mb-2">
                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($review['user_name']) ?></div>
                                <div class="text-yellow-400">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php if ($i <= $review['rating']): ?>
                                            <i class="fas fa-star"></i>
                                        <?php else: ?>
                                            <i class="far fa-star"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <p class="text-gray-600 mb-2"><?= nl2br(htmlspecialchars($review['comment'])) ?></p>
                            <span class="text-sm text-gray-500"><?= date('d F Y', strtotime($review['created_at'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-gray-500 text-center">Aucun commentaire pour le moment. Soyez le premier à laisser un avis !</p>
                <?php endif; ?>
                
                <div class="mt-8">
                    <h3 class="text-xl font-bold mb-4">Laissez votre avis</h3>
                    <form action="product.php?id=<?= htmlspecialchars($product['id']) ?>" method="POST">
                        <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['id']) ?>">
                        <div class="mb-4">
                            <label for="rating" class="block text-gray-700 font-semibold mb-2">Votre note :</label>
                            <div class="star-rating text-3xl">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="far fa-star cursor-pointer hover:text-yellow-400 transition-colors" data-rating="<?= $i ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" name="rating" id="rating-value" value="0">
                        </div>
                        <div class="mb-4">
                            <label for="comment" class="block text-gray-700 font-semibold mb-2">Votre commentaire :</label>
                            <textarea id="comment" name="comment" rows="4" class="w-full p-4 border rounded-xl focus:ring-green-500 focus:border-green-500"></textarea>
                        </div>
                        <button type="submit" name="submit_review" class="btn-primary text-white font-semibold py-3 px-6 rounded-full transition-transform transform hover:scale-105">
                            Soumettre le commentaire
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-gray-900 text-gray-300 py-12 mt-20">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <h3 class="font-semibold mb-4">À Propos</h3>
                    <p class="text-sm text-gray-400">FruitShop est votre destination unique pour les fruits et légumes les plus frais. Nous livrons de la ferme à votre porte, en garantissant qualité et fraîcheur à chaque commande.</p>
                </div>
                
                <div>
                    <h3 class="font-semibold mb-4">Liens Rapides</h3>
                    <ul class="space-y-2 text-gray-400">
                        <li><a href="index.php" class="hover:text-green-500">Accueil</a></li>
                        <li><a href="products.php" class="hover:text-green-500">Produits</a></li>
                        <li><a href="blog.php" class="hover:text-green-500">Blog</a></li>
                        <li><a href="contact.php" class="hover:text-green-500">Contact</a></li>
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

    <script>
        // JS pour la notation par étoiles
        const ratingStars = document.querySelectorAll('.star-rating .fa-star');
        const ratingInput = document.getElementById('rating-value');

        ratingStars.forEach(star => {
            star.addEventListener('click', () => {
                const rating = star.dataset.rating;
                ratingInput.value = rating;

                ratingStars.forEach(s => {
                    if (s.dataset.rating <= rating) {
                        s.classList.remove('far');
                        s.classList.add('fas');
                    } else {
                        s.classList.remove('fas');
                        s.classList.add('far');
                    }
                });
            });
        });
    </script>
</body>
</html>