<?php
session_start();

// On inclut le fichier de connexion à la base de données
require_once '../includes/database.php';
// On inclut le fichier de chargement des paramètres pour avoir accès à la variable $settings
require_once '../includes/settings_loader.php';

// Vérifie si l'utilisateur est un administrateur
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login_admin.php");
    exit();
}

// Gérer les messages de session
$message = '';
$message_type = '';
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    $message_type = $_SESSION['message_type'];
    
    // Supprimer les messages de la session pour qu'ils ne s'affichent qu'une seule fois
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

// Récupérer les dernières actions de la base de données (compatible mysqli)
$sql_logs = "SELECT a.email, al.action, al.created_at FROM admin_logs al JOIN admins a ON al.admin_id = a.id ORDER BY al.created_at DESC LIMIT 10";
$stmt_logs = $conn->prepare($sql_logs);
$stmt_logs->execute();
$result_logs = $stmt_logs->get_result();
$recent_actions = $result_logs->fetch_all(MYSQLI_ASSOC);
$stmt_logs->close();

// Récupérer les dernières actions de la base de données (compatible mysqli)
$sql_logs = "SELECT a.email, al.action, al.created_at FROM admin_logs al JOIN admins a ON al.admin_id = a.id ORDER BY al.created_at DESC LIMIT 10";
$stmt_logs = $conn->prepare($sql_logs);
$stmt_logs->execute();
$result_logs = $stmt_logs->get_result();
$recent_actions = $result_logs->fetch_all(MYSQLI_ASSOC);
$stmt_logs->close();

// --- Insérez le code de test ici ---
// Code de test pour insérer une action
$sql_test = "INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)";
$stmt_test = $conn->prepare($sql_test);
$action_text = "Test d'action manuelle.";
$admin_id_test = 1; // Remplacez par l'ID d'un administrateur existant
$stmt_test->bind_param("is", $admin_id_test, $action_text);
$stmt_test->execute();
$stmt_test->close();
// --- Fin du code de test ---

// === REQUÊTES POUR RENDRE LES BLOCS DYNAMIQUES ===

// 1. Catégories
$sql_categories = "SELECT id, name FROM categories ORDER BY name ASC";
$result_categories = $conn->query($sql_categories);
$categories = $result_categories->fetch_all(MYSQLI_ASSOC);

// 2. Produits populaires
$sql_popular_products = "SELECT id, name, price, image FROM products ORDER BY created_at DESC LIMIT 5";
$result_products = $conn->query($sql_popular_products);
$popular_products = $result_products->fetch_all(MYSQLI_ASSOC);

// 3. Boutique de réduction
$sql_promotions = "SELECT id, title, subtitle, image, background_color, button_text FROM promotions ORDER BY id ASC LIMIT 4";
$result_promotions = $conn->query($sql_promotions);
$promotions = $result_promotions->fetch_all(MYSQLI_ASSOC);

// 4. Dernières commandes
$sql_latest_orders = "SELECT oi.price_per_item, oi.quantity, p.name AS product_name, o.order_date FROM order_items oi JOIN orders o ON oi.order_id = o.id JOIN products p ON oi.product_id = p.id ORDER BY o.order_date DESC LIMIT 4";
$result_orders = $conn->query($sql_latest_orders);
$latest_orders = $result_orders->fetch_all(MYSQLI_ASSOC);

// 5. Articles populaires (Blog) - J'ai augmenté la limite pour que la pagination ait un sens
$sql_blog_posts = "SELECT id, title FROM blog_posts ORDER BY created_at DESC LIMIT 6";
$result_blog = $conn->query($sql_blog_posts);
$popular_blog_posts = $result_blog->fetch_all(MYSQLI_ASSOC);

// 6. Statistiques (cartes)
// Ventes totales
$sql_sales = "SELECT SUM(total_amount) AS total_sales FROM orders";
$total_sales = $conn->query($sql_sales)->fetch_assoc()['total_sales'] ?? 0;
// Total produits
$sql_products_count = "SELECT COUNT(*) AS total_products FROM products";
$total_products = $conn->query($sql_products_count)->fetch_assoc()['total_products'] ?? 0;
// Nouveaux clients (ce mois-ci)
$start_of_month = date('Y-m-01 00:00:00');
$sql_new_clients = "SELECT COUNT(*) AS new_clients FROM users WHERE created_at >= '$start_of_month'";
$new_clients = $conn->query($sql_new_clients)->fetch_assoc()['new_clients'] ?? 0;
// Commandes en cours (simulation, car il n'y a pas de statut de commande)
$sql_pending_orders = "SELECT COUNT(*) AS pending_orders FROM orders";
$pending_orders = $conn->query($sql_pending_orders)->fetch_assoc()['pending_orders'] ?? 0;

// Requêtes pour les notifications
$sql_unread_notifications_count = "SELECT COUNT(*) AS unread_count FROM notifications WHERE is_read = 0";
$unread_count = $conn->query($sql_unread_notifications_count)->fetch_assoc()['unread_count'] ?? 0;

$sql_latest_notifications = "SELECT * FROM notifications ORDER BY created_at DESC LIMIT 5";
$result_notifications = $conn->query($sql_latest_notifications);
$notifications = $result_notifications->fetch_all(MYSQLI_ASSOC);

// Gérer la notification audio
$play_audio = false;
if (isset($_SESSION['last_unread_count']) && $unread_count > $_SESSION['last_unread_count']) {
    $play_audio = true;
}
$_SESSION['last_unread_count'] = $unread_count;



?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - <?= htmlspecialchars($settings['store_name'] ?? 'FruitShop') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'fresh-green': '#4ade80',
                        'fresh-dark': '#16a34a',
                        'sidebar-bg': '#f0fdf4'
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-[url('../public/assets/bg-leaf.png')] bg-cover bg-no-repeat bg-fixed bg-gradient-to-br from-green-50 to-emerald-50 min-h-screen">
    <div class="flex h-screen">
        <div class="w-64 bg-white shadow-xl border-r border-green-100 flex flex-col">
            <div class="p-6 border-b border-green-100">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-gradient-to-br from-green-400 to-green-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-leaf text-white text-sm"></i>
                    </div>
                    <span class="font-bold text-xl text-fresh-dark"><?= htmlspecialchars($settings['store_name'] ?? 'FruitShop') ?></span>
                </div>
            </div>
            <nav class="flex flex-col h-full p-4">
                <ul class="flex-1 space-y-2">
                    <li>
                        <a href="dashboard.php" class="flex items-center gap-3 px-3 py-2 rounded-lg bg-fresh-green text-white shadow font-semibold">
                            <i class="fas fa-chart-bar w-5 text-white"></i>
                            <span class="font-medium text-sm">Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="manage_products.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-black hover:bg-fresh-green/10 transition-colors">
                            <i class="fas fa-box-open w-5 text-fresh-green"></i>
                            <span class="font-medium text-sm">Produits</span>
                        </a>
                    </li>
                    <li>
                        <a href="manage_categories.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-black hover:bg-fresh-green/10 transition-colors">
                            <i class="fas fa-tag w-5 text-fresh-green"></i>
                            <span class="font-medium text-sm">Catégories</span>
                        </a>
                    </li>
                    <li>
                        <a href="manage_favorites.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-black hover:bg-fresh-green/10 transition-colors">
                            <i class="fas fa-heart w-5 text-fresh-green"></i>
                            <span class="font-medium text-sm">Favoris</span>
                        </a>
                    </li>
                    <li>
                        <a href="manage_messages.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-black hover:bg-fresh-green/10 transition-colors">
                            <i class="fas fa-envelope w-5 text-fresh-green"></i>
                            <span class="font-medium text-sm">Messages</span>
                        </a>
                    </li>
                    <li>
                        <a href="manage_promotions.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-black hover:bg-fresh-green/10 transition-colors">
                            <i class="fas fa-tags w-5 text-fresh-green"></i>
                            <span class="font-medium text-sm">Promotions</span>
                        </a>
                    </li>
                    <li>
                        <a href="manage_orders.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-black hover:bg-fresh-green/10 transition-colors">
                            <i class="fas fa-shopping-cart w-5 text-fresh-green"></i>
                            <span class="font-medium text-sm">Commandes</span>
                        </a>
                    </li>
                    <li>
                        <a href="manage_users.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-black hover:bg-fresh-green/10 transition-colors">
                            <i class="fas fa-users w-5 text-fresh-green"></i>
                            <span class="font-medium text-sm">Utilisateurs</span>
                        </a>
                    </li>
                    <li>
                        <a href="manage_settings.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-black hover:bg-fresh-green/10 transition-colors">
                            <i class="fas fa-cog w-5 text-fresh-green"></i>
                            <span class="font-medium text-sm">Paramètres</span>
                        </a>
                    </li>
                </ul>
                <div>
                    <a href="logout.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-red-600 hover:bg-red-100 transition-colors font-semibold">
                        <i class="fas fa-sign-out-alt w-5"></i>
                        <span class="font-medium text-sm">Déconnexion</span>
                    </a>
                </div>
            </nav>
        </div>
        <div class="flex-1 overflow-auto">
            <header class="bg-white shadow-sm border-b border-green-100 p-6">
                <div class="flex items-center justify-between">
                    <div class="flex-1 max-w-md">
                        <div class="relative">
                            <input type="text" placeholder="Rechercher produits, catégories..." class="w-full pl-10 pr-4 py-2 border border-green-200 rounded-lg focus:ring-2 focus:ring-fresh-green focus:border-transparent bg-green-50">
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-fresh-green"></i>
                        </div>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="relative">
                            <button onclick="toggleNotifications()" class="p-2 text-fresh-dark hover:bg-fresh-green/10 rounded-lg">
                                <i class="fas fa-bell text-lg"></i>
                                <?php if ($unread_count > 0): ?>
                                <span class="absolute top-1 right-1 h-5 w-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center font-bold">
                                    <?= htmlspecialchars($unread_count) ?>
                                </span>
                                <?php endif; ?>
                            </button>

                            <div id="notifications-dropdown" class="absolute right-0 mt-2 w-80 bg-white rounded-md shadow-lg hidden">
                                <div class="p-4 border-b border-gray-200">
                                    <h3 class="font-semibold text-gray-800">Notifications</h3>
                                </div>
                                <ul class="max-h-64 overflow-y-auto">
                                    <?php if (!empty($notifications)): ?>
                                        <?php foreach ($notifications as $notif): ?>
                                            <li class="p-4 border-b border-gray-100 hover:bg-gray-50">
                                                <p class="<?= $notif['is_read'] ? 'text-gray-500' : 'font-medium text-gray-800' ?> text-sm"><?= htmlspecialchars($notif['message']) ?></p>
                                                <span class="text-xs text-gray-400"><?= date('H:i, d M Y', strtotime($notif['created_at'])) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <li class="p-4 text-center text-gray-500 text-sm">Aucune notification.</li>
                                    <?php endif; ?>
                                </ul>
                                <div class="p-4 border-t border-gray-200 text-center">
                                    <a href="#" class="text-fresh-green text-sm hover:underline" onclick="markAllAsRead()">Tout marquer comme lu</a>
                                </div>
                            </div>
                        </div>
                        <div class="w-10 h-10 bg-gradient-to-br from-green-400 to-green-600 rounded-full flex items-center justify-center">
                            <span class="text-white font-semibold">A</span>
                        </div>
                    </div>
                </div>
            </header>
            <div class="p-8 space-y-10">
                <?php if (!empty($message)): ?>
                    <div class="<?php echo $message_type === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'; ?> px-4 py-3 rounded-md relative mb-4" role="alert">
                        <span class="block sm:inline"><?= htmlspecialchars($message) ?></span>
                    </div>
                <?php endif; ?>

                <section>
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-2xl font-bold text-fresh-dark">Catégories</h2>
                        <button class="flex items-center space-x-2 px-4 py-2 border border-green-300 text-green-700 rounded-lg hover:bg-green-50">
                            <i class="fas fa-filter"></i>
                            <span>Filtrer</span>
                        </button>
                    </div>
                    <div class="grid grid-cols-9 gap-4">
                        <?php if (!empty($categories)): ?>
                            <?php foreach ($categories as $category): ?>
                                <div class="text-center group cursor-pointer">
                                    <a href="manage_products.php?category_id=<?= htmlspecialchars($category['id']) ?>">
                                        <div class="w-16 h-16 mx-auto bg-green-100 rounded-2xl flex items-center justify-center group-hover:bg-green-200 transition-colors">
                                            <i class="fas fa-tag text-2xl text-green-600"></i>
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 mt-2 block"><?= htmlspecialchars($category['name']) ?></span>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="col-span-9 text-gray-500">Aucune catégorie trouvée.</p>
                        <?php endif; ?>
                    </div>
                </section>
                
                <section>
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-2xl font-bold text-fresh-dark">Produits populaires</h2>
                        <a href="manage_products.php" class="text-fresh-green font-medium hover:text-fresh-dark">Voir plus</a>
                    </div>
                    <div class="grid grid-cols-5 gap-6">
                        <?php if (!empty($popular_products)): ?>
                            <?php foreach ($popular_products as $product): ?>
                                <div class="bg-white rounded-2xl shadow hover:shadow-lg transition-shadow p-6 relative">
                                    <button class="absolute top-4 right-4 text-gray-300 hover:text-red-500">
                                        <i class="far fa-heart"></i>
                                    </button>
                                    <div class="text-center mb-4">
                                        <div class="w-20 h-20 mx-auto bg-gray-50 rounded-full flex items-center justify-center mb-3">
                                            <img src="../public/assets/images/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="w-16 h-16 object-contain">
                                        </div>
                                        <h3 class="font-semibold text-gray-800"><?= htmlspecialchars($product['name']) ?></h3>
                                        <p class="text-gray-500 text-sm">
                                            <?php
                                                // Ceci est une simulation car la quantité n'est pas dans la table `products` par défaut.
                                                // Si vous avez une colonne `stock_quantity`, vous pouvez la charger.
                                                echo "1kg";
                                            ?>
                                        </p>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-lg font-bold text-fresh-green"><?= number_format($product['price'], 2, ',', ' ') ?> FCFA</span>
                                        <button class="w-8 h-8 bg-fresh-green hover:bg-fresh-dark rounded-full flex items-center justify-center text-white">
                                            <i class="fas fa-plus text-sm"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="col-span-5 text-gray-500">Aucun produit trouvé.</p>
                        <?php endif; ?>
                    </div>
                </section>
                
                <div class="grid grid-cols-3 gap-8">
                    <div class="col-span-2">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-2xl font-bold text-fresh-dark">Boutique de réduction</h2>
                            <a href="manage_promotions.php" class="text-fresh-green font-medium hover:text-fresh-dark">Voir plus</a>
                        </div>
                        <div class="grid grid-cols-4 gap-4">
                            <?php if (!empty($promotions)): ?>
                                <?php foreach ($promotions as $promo): ?>
                                    <div class="bg-white rounded-2xl p-4 text-black relative overflow-hidden shadow <?= htmlspecialchars($promo['background_color'] ?? '') ?>">
                                        <div class="absolute top-0 right-0 w-20 h-20 bg-black bg-opacity-10 rounded-full -translate-y-6 translate-x-6"></div>
                                        <h3 class="font-bold text-lg mb-1"><?= htmlspecialchars($promo['title']) ?></h3>
                                        <p class="text-gray-600 text-sm mb-3"><?= htmlspecialchars($promo['subtitle'] ?? '') ?></p>
                                        <button class="bg-white text-green-600 px-3 py-1 rounded-lg text-sm font-medium hover:bg-green-50">
                                            <?= htmlspecialchars($promo['button_text'] ?? 'Acheter')
                                                ?>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="col-span-4 text-gray-500">Aucune promotion trouvée.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div>
                        <h2 class="text-2xl font-bold text-fresh-dark mb-6">Dernières commandes</h2>
                        <div class="space-y-4">
                            <?php if (!empty($latest_orders)): ?>
                                <?php foreach ($latest_orders as $order): ?>
                                    <div class="flex items-center space-x-3 p-3 bg-white rounded-lg shadow">
                                        <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-shopping-cart text-red-600"></i>
                                        </div>
                                        <div class="flex-1">
                                            <p class="font-medium text-gray-800"><?= htmlspecialchars($order['product_name']) ?></p>
                                            <p class="text-sm text-gray-500">Commandé le <?= date('d M Y', strtotime($order['order_date'])) ?></p>
                                        </div>
                                        <span class="text-fresh-green font-semibold"><?= number_format($order['price_per_item'] * $order['quantity'], 2, ',', ' ') ?> FCFA</span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-gray-500 text-sm">Aucune commande récente.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <section>
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-2xl font-bold text-fresh-dark">Articles populaires</h2>
                        <div class="flex space-x-2">
                            <button onclick="changePage(-1)" class="w-8 h-8 bg-fresh-green hover:bg-fresh-dark rounded-full flex items-center justify-center text-white">
                                <i class="fas fa-chevron-left text-sm"></i>
                            </button>
                            <button onclick="changePage(1)" class="w-8 h-8 bg-fresh-green hover:bg-fresh-dark rounded-full flex items-center justify-center text-white">
                                <i class="fas fa-chevron-right text-sm"></i>
                            </button>
                        </div>
                    </div>
                    <div id="blog-posts-container" class="grid grid-cols-3 gap-4">
                        <?php if (!empty($popular_blog_posts)): ?>
                            <?php foreach ($popular_blog_posts as $post): ?>
                                <div class="blog-post h-32 bg-gradient-to-r from-fresh-green to-fresh-dark rounded-2xl flex items-center justify-center shadow">
                                    <span class="text-white font-bold text-lg"><?= htmlspecialchars($post['title']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="col-span-3 text-gray-500">Aucun article de blog trouvé.</p>
                        <?php endif; ?>
                    </div>
                </section>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mt-8">
                    <div class="bg-white rounded-2xl shadow-xl p-6">
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-sm font-medium text-gray-500">Ventes Totales</span>
                            <div class="p-2 bg-green-100 rounded-lg text-green-600">
                                <i class="fas fa-shopping-cart"></i>
                            </div>
                        </div>
                        <p class="text-3xl font-bold text-gray-900"><?= number_format($total_sales, 2, ',', ' ') ?> FCFA</p>
                        <p class="text-sm text-gray-400 mt-1">+12% depuis hier</p>
                    </div>
                    <div class="bg-white rounded-2xl shadow-xl p-6">
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-sm font-medium text-gray-500">Total Produits</span>
                            <div class="p-2 bg-blue-100 rounded-lg text-blue-600">
                                <i class="fas fa-box-open"></i>
                            </div>
                        </div>
                        <p class="text-3xl font-bold text-gray-900"><?= number_format($total_products, 0, ',', ' ') ?></p>
                        <p class="text-sm text-gray-400 mt-1">Nombre de produits en stock</p>
                    </div>
                    <div class="bg-white rounded-2xl shadow-xl p-6">
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-sm font-medium text-gray-500">Nouveaux clients</span>
                            <div class="p-2 bg-yellow-100 rounded-lg text-yellow-600">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                        <p class="text-3xl font-bold text-gray-900"><?= number_format($new_clients, 0, ',', ' ') ?></p>
                        <p class="text-sm text-gray-400 mt-1">Inscriptions ce mois-ci</p>
                    </div>
                    <div class="bg-white rounded-2xl shadow-xl p-6">
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-sm font-medium text-gray-500">Commandes en cours</span>
                            <div class="p-2 bg-purple-100 rounded-lg text-purple-600">
                                <i class="fas fa-shipping-fast"></i>
                            </div>
                        </div>
                        <p class="text-3xl font-bold text-gray-900"><?= number_format($pending_orders, 0, ',', ' ') ?></p>
                        <p class="text-sm text-gray-400 mt-1">Commandes en transit</p>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-xl p-8 mt-10">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-xl font-bold text-fresh-dark">Actions Récentes</h2>
                        <button onclick="window.location.reload();" class="flex items-center space-x-2 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-100 transition-colors">
                            <i class="fas fa-sync-alt"></i>
                            <span>Actualiser</span>
                        </button>
                    </div>
                    <ul class="space-y-4">
                        <?php if (!empty($recent_actions)): ?>
                            <?php foreach ($recent_actions as $action): ?>
                                <li class="flex items-start space-x-3 text-gray-700">
                                    <span class="flex-shrink-0 text-fresh-green mt-1"><i class="fas fa-check-circle"></i></span>
                                    <span>
                                        <span class="font-semibold"><?= htmlspecialchars($action['action']) ?></span>
                                        <br>
                                        <span class="text-sm text-gray-500">Par <?= htmlspecialchars($action['email']) ?> - <?= date('H:i', strtotime($action['created_at'])) ?>, le <?= date('d M Y', strtotime($action['created_at'])) ?></span>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li class="text-gray-500 text-sm">
                                Aucune action récente.
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <audio id="notification-sound" src="../public/assets/audio/notification.mp3" preload="auto"></audio>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('blog-posts-container');
        const posts = container.getElementsByClassName('blog-post');
        const postsPerPage = 3;
        let currentPage = 0;
        
        function showPage(page) {
            const totalPages = Math.ceil(posts.length / postsPerPage);
            currentPage = Math.max(0, Math.min(page, totalPages - 1));

            const start = currentPage * postsPerPage;
            const end = start + postsPerPage;

            for (let i = 0; i < posts.length; i++) {
                if (i >= start && i < end) {
                    posts[i].style.display = 'block';
                } else {
                    posts[i].style.display = 'none';
                }
            }
        }

        window.changePage = function(direction) {
            showPage(currentPage + direction);
        };

        showPage(0);
    });

    // Notifications dropdown logic
    function toggleNotifications() {
        const dropdown = document.getElementById('notifications-dropdown');
        const audio = document.getElementById('notification-sound');

        const unreadCount = <?= $unread_count ?>;
        const lastUnreadCount = <?= $_SESSION['last_unread_count'] ?>;

        if (unreadCount > lastUnreadCount) {
            audio.play().catch(e => console.error("La lecture audio a échoué :", e));
        }
        
        dropdown.classList.toggle('hidden');
    }

    // Marquer toutes les notifications comme lues
    function markAllAsRead() {
        fetch('mark_notifications_as_read.php', {
            method: 'POST'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                console.error("Erreur lors de la mise à jour des notifications :", data.error);
                alert("Une erreur est survenue. Veuillez réessayer.");
            }
        })
        .catch(e => {
            console.error("La requête a échoué :", e);
            alert("Une erreur de connexion est survenue. Veuillez vérifier votre connexion.");
        });
    }

    // Fermer le dropdown si on clique en dehors
    window.onclick = function(event) {
        if (!event.target.matches('.fa-bell') && !event.target.closest('.relative')) {
            const dropdown = document.getElementById('notifications-dropdown');
            if (dropdown && !dropdown.classList.contains('hidden')) {
                dropdown.classList.add('hidden');
            }
        }
    }
</script>
</body>
</html>