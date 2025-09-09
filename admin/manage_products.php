<?php
session_start();

// On inclut le fichier de connexion à la base de données qui crée la variable $conn
require_once '../includes/database.php';

// On inclut la classe Product pour qu'elle soit disponible
require_once '../src/classes/Product.php';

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

/**
 * Récupère tous les produits de la base de données avec leurs noms de catégorie.
 *
 * @param mysqli $conn L'objet de connexion à la base de données MySQLi.
 * @return array Un tableau d'objets Product avec les noms de catégorie.
 */
function getAllProducts($conn)
{
    $products = [];
    $sql = "SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.name ASC";
    
    // Exécution de la requête avec MySQLi
    $result = $conn->query($sql);

    // Vérification s'il y a des résultats
    if ($result && $result->num_rows > 0) {
        // Boucle sur les résultats et création des objets Product
        while($row = $result->fetch_assoc()) {
            $product = new App\Classes\Product(
                $row['id'],
                $row['name'],
                $row['description'],
                $row['price'],
                $row['image'],
                $row['category_id'],
                $row['stock_quantity'],
                $row['is_on_sale'],
                $row['sale_percentage']
            );
            $product->category_name = $row['category_name'];
            $products[] = $product;
        }
    }
    return $products;
}

// --------------------------------------------------------------------------------------------------
// ✅ CODE CORRIGÉ : Logique de traitement du formulaire et d'enregistrement de l'action
// --------------------------------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_product'])) {
    
    // Récupérer les données du formulaire
    $product_id = $_POST['product_id']; 
    $new_product_name = $_POST['name'];
    $new_price = $_POST['price'];

    // Récupérer les informations existantes du produit avant la mise à jour
    $old_price = 0;
    $old_name = '';
    $sql_select = "SELECT name, price FROM products WHERE id = ?";
    if ($stmt_select = $conn->prepare($sql_select)) {
        $stmt_select->bind_param("i", $product_id);
        $stmt_select->execute();
        $result_select = $stmt_select->get_result();
        if ($old_info = $result_select->fetch_assoc()) {
            $old_name = $old_info['name'];
            $old_price = $old_info['price'];
        }
        $stmt_select->close();
    }

    $sql_update = "UPDATE products SET name = ?, price = ? WHERE id = ?";
    if ($stmt_update = $conn->prepare($sql_update)) {
        $stmt_update->bind_param("sdi", $new_product_name, $new_price, $product_id);

        if ($stmt_update->execute()) {
            // ✅ CODE OPTIMISÉ : Enregistrement de l'action avec détails
            if (isset($_SESSION['admin_id'])) {
                $admin_id = $_SESSION['admin_id'];
                $action_description = "Produit '" . htmlspecialchars($old_name) . "' (ID: " . $product_id . ") mis à jour. Nom: '" . htmlspecialchars($old_name) . "' -> '" . htmlspecialchars($new_product_name) . "'. Prix: " . number_format($old_price, 2) . "€ -> " . number_format($new_price, 2) . "€.";
                
                if ($stmt_action = $conn->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)")) {
                    $stmt_action->bind_param("is", $admin_id, $action_description);
                    $stmt_action->execute();
                    $stmt_action->close();
                }
            }

            $_SESSION['message'] = "Le produit a été mis à jour avec succès.";
            header("Location: manage_products.php");
            exit();
        } else {
            $_SESSION['message'] = "Erreur lors de la mise à jour du produit : " . $stmt_update->error;
        }
        $stmt_update->close();
    } else {
        $_SESSION['message'] = "Erreur de préparation de la requête de mise à jour.";
    }
}
// --------------------------------------------------------------------------------------------------

// --------------------------------------------------------------------------------------------------
// ✅ CODE CORRIGÉ : Logique pour gérer la variable $products
// --------------------------------------------------------------------------------------------------
$products = getAllProducts($conn);
// --------------------------------------------------------------------------------------------------

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les produits - FruitShop Admin</title>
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
                    <?php require_once '../includes/settings_loader.php'; ?>
                   <span class="font-bold text-xl text-fresh-dark"><?= htmlspecialchars($settings['store_name'] ?? 'FruitShop') ?></span>
                </div>
            </div>
            <nav class="flex flex-col h-full p-4">
                <ul class="flex-1 space-y-2">
                    <li>
                        <a href="dashboard.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-black hover:bg-fresh-green/10 transition-colors">
                            <i class="fas fa-chart-bar w-5 text-fresh-green"></i>
                            <span class="font-medium text-sm">Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="manage_products.php" class="flex items-center gap-3 px-3 py-2 rounded-lg bg-fresh-green text-white shadow font-semibold">
                            <i class="fas fa-box-open w-5 text-white"></i>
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
                        <a href="manage_reviews.php" class="flex items-center gap-3 px-3 py-2 rounded-lg text-black hover:bg-fresh-green/10 transition-colors">
                            <i class="fas fa-comments w-5 text-fresh-green"></i>
                            <span class="font-medium text-sm">Commentaires</span>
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
                        <div class="w-10 h-10 bg-gradient-to-br from-green-400 to-green-600 rounded-full flex items-center justify-center">
                            <span class="text-white font-semibold">A</span>
                        </div>
                    </div>
                </div>
            </header>
            <div class="p-8 space-y-8">
                <?php if (!empty($message)): ?>
                    <div class="<?php echo $message_type === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'; ?> px-4 py-3 rounded-md relative mb-4" role="alert">
                        <span class="block sm:inline"><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>
                <div class="flex items-center justify-between">
                    <h1 class="text-3xl font-bold text-fresh-dark">Gestion des produits</h1>
                    <a href="add_product.php" class="bg-fresh-green text-white px-8 py-3 rounded-full hover:bg-fresh-dark transition-colors shadow-lg font-semibold flex items-center gap-2">
                        <i class="fas fa-plus"></i> Ajouter un produit
                    </a>
                </div>
                <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
                    <table class="min-w-full divide-y divide-green-100">
                        <thead class="bg-green-50">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-fresh-dark uppercase tracking-wider">
                                    Image
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-fresh-dark uppercase tracking-wider">
                                    Nom du produit
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-fresh-dark uppercase tracking-wider">
                                    Catégorie
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-fresh-dark uppercase tracking-wider">
                                    Prix
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-fresh-dark uppercase tracking-wider">
                                    Stock
                                </th>
                                <th scope="col" class="px-6 py-4 text-center text-xs font-bold text-fresh-dark uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-green-50">
                            <?php if (count($products) > 0): ?>
                                <?php foreach ($products as $product): ?>
                                    <tr class="hover:bg-green-50 transition">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex-shrink-0 h-12 w-12">
                                                <img class="h-12 w-12 rounded-full border-2 border-fresh-green object-cover" src="../public/assets/images/<?= htmlspecialchars($product->image) ?>" alt="">
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-base font-semibold text-fresh-dark"><?= htmlspecialchars($product->name) ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-base text-gray-600"><?= htmlspecialchars($product->category_name) ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php if ($product->is_on_sale): ?>
                                                <span class="text-base font-semibold text-red-500 line-through mr-2"><?= number_format($product->price, 2) ?> FCFA</span>
                                                <span class="text-base font-bold text-fresh-green"><?= number_format($product->getSalePrice(), 2) ?> FCFA</span>
                                            <?php else: ?>
                                                <span class="text-base font-bold text-fresh-dark"><?= number_format($product->price, 2) ?> FCFA</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-base text-gray-500">
                                            <?= htmlspecialchars($product->stock_quantity) ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center text-base font-medium">
                                            <a href="edit_product.php?id=<?= htmlspecialchars($product->id) ?>" class="inline-flex items-center px-4 py-2 rounded-full bg-fresh-green/10 text-fresh-dark hover:bg-fresh-green/20 transition mr-2">
                                                <i class="fas fa-edit mr-1"></i> Modifier
                                            </a>
                                            <a href="delete_product.php?id=<?= htmlspecialchars($product->id) ?>" class="inline-flex items-center px-4 py-2 rounded-full bg-red-50 text-red-600 hover:bg-red-100 transition" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce produit ?');">
                                                <i class="fas fa-trash-alt mr-1"></i> Supprimer
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-8 whitespace-nowrap text-center text-base text-gray-400">
                                        Aucun produit trouvé.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>