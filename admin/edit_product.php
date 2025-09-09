<?php
session_start();
require_once '../includes/database.php';
require_once '../includes/settings_loader.php';

// Vérifie si l'utilisateur est un administrateur
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login_admin.php");
    exit();
}

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product_data = null;
$message = '';
$message_type = '';

// Récupérer les données du produit à modifier
if ($product_id > 0) {
    $sql = "SELECT * FROM products WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product_data = $result->fetch_assoc();
    $stmt->close();

    if (!$product_data) {
        $message = "Produit non trouvé.";
        $message_type = 'error';
    }
} else {
    $message = "ID de produit manquant.";
    $message_type = 'error';
}

// Traiter le formulaire de modification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $product_data) {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $stock_quantity = $_POST['stock_quantity'];
    $category_id = $_POST['category_id'];
    $is_on_sale = isset($_POST['is_on_sale']) ? 1 : 0;
    $sale_percentage = $_POST['sale_percentage'];
    $image_url = $product_data['image'];

    // Gère le téléchargement d'une nouvelle image si nécessaire
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../public/assets/images/';
        $image_name = basename($_FILES['image']['name']);
        $image_path = $upload_dir . $image_name;

        // Vérification du type de fichier
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        $imageFileType = strtolower(pathinfo($image_name, PATHINFO_EXTENSION));
        if (!in_array($imageFileType, $allowed_types)) {
            $message = "Seuls les fichiers JPG, JPEG, PNG et GIF sont autorisés.";
            $message_type = 'error';
        } else {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
                $image_url = $image_name;
            } else {
                $message = "Erreur lors du téléchargement de l'image.";
                $message_type = 'error';
            }
        }
    }

    if ($message_type !== 'error') {
        $sql = "UPDATE products SET name = ?, description = ?, price = ?, stock_quantity = ?, category_id = ?, image = ?, is_on_sale = ?, sale_percentage = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdiisidi", $name, $description, $price, $stock_quantity, $category_id, $image_url, $is_on_sale, $sale_percentage, $product_id);

        if ($stmt->execute()) {
            $message = "Produit mis à jour avec succès !";
            $message_type = 'success';
            // Mettre à jour les données affichées après la modification
            $product_data['name'] = $name;
            $product_data['description'] = $description;
            $product_data['price'] = $price;
            $product_data['stock_quantity'] = $stock_quantity;
            $product_data['category_id'] = $category_id;
            $product_data['image'] = $image_url;
            $product_data['is_on_sale'] = $is_on_sale;
            $product_data['sale_percentage'] = $sale_percentage;

            // Log admin
            if (isset($_SESSION['admin_id'])) {
                $admin_id = $_SESSION['admin_id'];
                $action_description = "Produit modifié : " . htmlspecialchars($name);
                $stmt_log = $conn->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)");
                $stmt_log->bind_param("is", $admin_id, $action_description);
                $stmt_log->execute();
                $stmt_log->close();
            }
        } else {
            $message = "Erreur : " . $stmt->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}

// Récupère les catégories pour la liste déroulante
$categories = [];
$sql_categories = "SELECT id, name FROM categories";
$result_categories = $conn->query($sql_categories);
if ($result_categories && $result_categories->num_rows > 0) {
    while($row = $result_categories->fetch_assoc()) {
        $categories[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier le produit - <?= htmlspecialchars($settings['store_name'] ?? 'FruitShop') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
                        <a href="manage_reviews.php" class="flex items-center gap-3 px-3 py-2 rounded-lg bg-fresh-green text-white shadow font-semibold">
                            <i class="fas fa-comments w-5 text-white"></i>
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
                            <input type="text" placeholder="Rechercher..." class="w-full pl-10 pr-4 py-2 border border-green-200 rounded-lg focus:ring-2 focus:ring-fresh-green focus:border-transparent bg-green-50">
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
            
            <div class="p-6 space-y-6">
                <div class="flex items-center justify-between">
                    <h1 class="text-3xl font-bold text-gray-800">Modifier le produit</h1>
                    <a href="manage_products.php" class="bg-gray-200 text-gray-700 px-6 py-3 rounded-full hover:bg-gray-300 transition-colors shadow-lg">
                        <i class="fas fa-arrow-left mr-2"></i> Retour aux produits
                    </a>
                </div>
                
                <div class="max-w-3xl mx-auto bg-white rounded-2xl shadow-xl p-8 mt-8">
                    <h2 class="text-2xl font-bold text-green-700 mb-6 flex items-center gap-3">
                        <i class="fas fa-edit text-green-500"></i>
                        Modifier le produit
                    </h2>

                    <?php if (!empty($message)): ?>
                        <div class="<?php echo $message_type === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'; ?> px-4 py-3 rounded-md relative mb-4" role="alert">
                            <span class="block sm:inline"><?php echo $message; ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($product_data): ?>
                    <form action="edit_product.php?id=<?php echo $product_id; ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <div class="space-y-4">
                                <div>
                                    <label for="name" class="block text-sm font-semibold text-gray-700 mb-1">Nom du produit</label>
                                    <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($product_data['name']); ?>" required class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50">
                                </div>
                                <div>
                                    <label for="price" class="block text-sm font-semibold text-gray-700 mb-1">Prix (FCFA)</label>
                                    <input type="number" step="0.01" name="price" id="price" value="<?php echo htmlspecialchars($product_data['price']); ?>" required class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50">
                                </div>
                                <div>
                                    <label for="stock_quantity" class="block text-sm font-semibold text-gray-700 mb-1">Quantité en stock</label>
                                    <input type="number" name="stock_quantity" id="stock_quantity" value="<?php echo htmlspecialchars($product_data['stock_quantity']); ?>" required class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50">
                                </div>
                                <div>
                                    <label for="category_id" class="block text-sm font-semibold text-gray-700 mb-1">Catégorie</label>
                                    <select name="category_id" id="category_id" required class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50">
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo htmlspecialchars($category['id']); ?>" <?php echo ($product_data['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Image actuelle</label>
                                    <img src="../public/assets/images/<?php echo htmlspecialchars($product_data['image']); ?>" alt="Image du produit" class="w-32 h-32 object-contain rounded-lg border-2 border-green-300 p-2 mx-auto">
                                </div>
                                <div>
                                    <label for="image" class="block text-sm font-semibold text-gray-700 mb-1">Nouvelle image (optionnel)</label>
                                    <input type="file" name="image" id="image" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50">
                                </div>
                                <div class="flex items-center space-x-2 mt-2">
                                    <input type="checkbox" name="is_on_sale" id="is_on_sale" <?= $product_data['is_on_sale'] ? 'checked' : '' ?> class="h-5 w-5 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                                    <label for="is_on_sale" class="text-sm font-semibold text-gray-700">En promotion</label>
                                </div>
                                <div>
                                    <label for="sale_percentage" class="block text-sm font-semibold text-gray-700 mb-1">Pourcentage de réduction (%)</label>
                                    <input type="number" name="sale_percentage" id="sale_percentage" value="<?= htmlspecialchars($product_data['sale_percentage']) ?>" step="0.01" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50">
                                </div>
                            </div>
                        </div>
                        <div>
                            <label for="description" class="block text-sm font-semibold text-gray-700 mb-1">Description</label>
                            <textarea name="description" id="description" rows="4" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50"><?php echo htmlspecialchars($product_data['description']); ?></textarea>
                        </div>
                        <div class="flex items-center justify-between mt-6">
                            <button type="submit" class="inline-flex items-center justify-center py-3 px-8 border border-transparent shadow-lg text-base font-bold rounded-full text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition">
                                <i class="fas fa-save mr-2"></i> Mettre à jour le produit
                            </button>
                            <a href="manage_products.php" class="inline-block align-baseline font-bold text-sm text-gray-500 hover:text-gray-800">
                                Annuler
                            </a>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>