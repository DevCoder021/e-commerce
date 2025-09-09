<?php
// On inclut le fichier de connexion à la base de données qui crée la variable $conn

session_start();
require_once '../includes/database.php';
// On inclut la classe Product pour qu'elle soit disponible
require_once '../src/classes/Product.php';
// Vérifie si l'utilisateur est un administrateur
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login_admin.php");
    exit();
}

// Récupérer les catégories pour le menu déroulant
$categories = [];
$sql = "SELECT id, name FROM categories ORDER BY name ASC";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Initialisation des variables pour le formulaire
$name = $description = $price = $category_id = $stock_quantity = '';
$is_on_sale = 0;
$sale_percentage = 0;
$image = '';
$errors = [];
$success_message = '';

// Traitement du formulaire lorsque le bouton est cliqué
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Nettoyer les données du formulaire
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $stock_quantity = intval($_POST['stock_quantity']);
    $is_on_sale = isset($_POST['is_on_sale']) ? 1 : 0;
    
    // Si le produit n'est pas en solde, le pourcentage de réduction doit être 0
    if ($is_on_sale == 0) {
        $sale_percentage = 0;
    } else {
        $sale_percentage = floatval($_POST['sale_percentage']);
    }

    // Validation des données
    if (empty($name)) {
        $errors[] = "Le nom du produit est requis.";
    }
    if ($price <= 0) {
        $errors[] = "Le prix doit être supérieur à zéro.";
    }
    if ($category_id <= 0) {
        $errors[] = "Veuillez sélectionner une catégorie.";
    }

    // Traitement de l'image
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../public/assets/images/';
        $image_info = pathinfo($_FILES['image']['name']);
        $image_extension = strtolower($image_info['extension']);
        $image_name = uniqid() . '-' . time() . '.' . $image_extension; // Nom unique
        $image_path = $upload_dir . $image_name;
        
        // Vérifier le type de fichier
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($image_extension, $allowed_types)) {
            $errors[] = "Seuls les fichiers JPG, JPEG, PNG et GIF sont autorisés.";
        }
        
        // Vérifier si le fichier existe déjà (redondant avec uniqid, mais bonne pratique)
        if (file_exists($image_path)) {
            $errors[] = "Un fichier avec ce nom existe déjà. Veuillez en choisir un autre.";
        }
        
        // Si aucune erreur, déplacer le fichier
        if (empty($errors)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
                $image = $image_name;
            } else {
                $errors[] = "Erreur lors du téléchargement de l'image. Vérifiez les permissions du dossier.";
            }
        }
    } else {
        $errors[] = "Veuillez télécharger une image pour le produit.";
    }
    
    // Si aucune erreur, insérer le produit dans la base de données
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO products (name, description, price, image, category_id, stock_quantity, is_on_sale, sale_percentage) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdsiidd", $name, $description, $price, $image, $category_id, $stock_quantity, $is_on_sale, $sale_percentage);
        
        if ($stmt->execute()) {
            $success_message = "Produit ajouté avec succès !";
            
            // Log admin
            if (isset($_SESSION['admin_id'])) {
                $admin_id = $_SESSION['admin_id'];
                $action_description = "Nouveau produit ajouté : " . htmlspecialchars($name);
                $stmt_log = $conn->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)");
                $stmt_log->bind_param("is", $admin_id, $action_description);
                $stmt_log->execute();
                $stmt_log->close();
            }

            // Réinitialiser les champs après l'envoi réussi
            $name = $description = $price = $category_id = $stock_quantity = $image = '';
            $is_on_sale = 0;
            $sale_percentage = 0;
        } else {
            $errors[] = "Erreur lors de l'ajout du produit : " . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un produit - FruitShop Admin</title>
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
<body class="bg-gradient-to-br from-green-50 to-emerald-50 min-h-screen">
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
                            <input type="text" placeholder="Rechercher produits, catégories..." class="w-full pl-10 pr-4 py-2 border border-green-200 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                            <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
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
                    <h1 class="text-3xl font-bold text-gray-800">Ajouter un nouveau produit</h1>
                    <a href="manage_products.php" class="bg-gray-200 text-gray-700 px-6 py-3 rounded-full hover:bg-gray-300 transition-colors shadow-lg">
                        <i class="fas fa-arrow-left mr-2"></i> Retour aux produits
                    </a>
                </div>
                
                <div class="max-w-3xl mx-auto bg-white rounded-2xl shadow-xl p-8 mt-8">
    <h2 class="text-2xl font-bold text-green-700 mb-6 flex items-center gap-3">
        <i class="fas fa-plus-circle text-green-500"></i>
        Ajouter un produit
    </h2>

    <?php if (!empty($errors)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
            <strong class="font-bold">Erreur !</strong>
            <ul class="mt-2 list-disc list-inside">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
            <strong class="font-bold">Succès !</strong>
            <span class="block sm:inline"><?= htmlspecialchars($success_message) ?></span>
        </div>
    <?php endif; ?>

    <form action="add_product.php" method="POST" enctype="multipart/form-data" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-4">
                <div>
                    <label for="name" class="block text-sm font-semibold text-gray-700 mb-1">Nom du produit</label>
                    <input type="text" name="name" id="name" value="<?= htmlspecialchars($name) ?>" required class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50">
                </div>
                <div>
                    <label for="price" class="block text-sm font-semibold text-gray-700 mb-1">Prix (FCFA)</label>
                    <input type="number" name="price" id="price" value="<?= htmlspecialchars($price) ?>" step="0.01" required class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50">
                </div>
                <div>
                    <label for="category_id" class="block text-sm font-semibold text-gray-700 mb-1">Catégorie</label>
                    <select id="category_id" name="category_id" required class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50">
                        <option value="">Sélectionner une catégorie</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat['id']) ?>" <?= ($category_id == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="stock_quantity" class="block text-sm font-semibold text-gray-700 mb-1">Quantité en stock</label>
                    <input type="number" name="stock_quantity" id="stock_quantity" value="<?= htmlspecialchars($stock_quantity) ?>" required class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50">
                </div>
            </div>
            <div class="space-y-4">
                <div>
                    <label for="image" class="block text-sm font-semibold text-gray-700 mb-1">Image du produit</label>
                    <input type="file" name="image" id="image" required class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50">
                </div>
                <div class="flex items-center space-x-2 mt-2">
                    <input type="checkbox" name="is_on_sale" id="is_on_sale" <?= $is_on_sale ? 'checked' : '' ?> class="h-5 w-5 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                    <label for="is_on_sale" class="text-sm font-semibold text-gray-700">En promotion</label>
                </div>
                <div>
                    <label for="sale_percentage" class="block text-sm font-semibold text-gray-700 mb-1">Pourcentage de réduction (%)</label>
                    <input type="number" name="sale_percentage" id="sale_percentage" value="<?= htmlspecialchars($sale_percentage) ?>" step="0.01" class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50">
                </div>
            </div>
        </div>
        <div>
            <label for="description" class="block text-sm font-semibold text-gray-700 mb-1">Description</label>
            <textarea id="description" name="description" rows="3" required class="block w-full rounded-xl border-gray-200 shadow-sm focus:border-green-500 focus:ring-green-500 text-base px-4 py-2 bg-green-50"><?= htmlspecialchars($description) ?></textarea>
        </div>
        <div class="text-right">
            <button type="submit" class="inline-flex items-center justify-center py-3 px-8 border border-transparent shadow-lg text-base font-bold rounded-full text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition">
                <i class="fas fa-plus mr-2"></i> Ajouter le produit
            </button>
        </div>
    </form>
</div>
            </div>
        </div>
    </div>
</body>
</html>