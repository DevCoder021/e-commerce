<?php
session_start();
require_once '../includes/database.php';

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
    
    unset($_SESSION['message']);
    unset($_SESSION['message_type']);
}

// --------------------------------------------------------------------------------------------------
// Logique de traitement des formulaires d'ajout et de suppression de promotion
// --------------------------------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Logique d'ajout d'une nouvelle promotion
    if (isset($_POST['add_promotion'])) {
        $title = trim($_POST['title']);
        $discount = $_POST['discount_percentage'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        
        if (!empty($title) && is_numeric($discount) && !empty($start_date) && !empty($end_date)) {
            $sql_insert = "INSERT INTO discounts (title, discount_percentage, start_date, end_date) VALUES (?, ?, ?, ?)";
            if ($stmt = $conn->prepare($sql_insert)) {
                $stmt->bind_param("siss", $title, $discount, $start_date, $end_date);
                if ($stmt->execute()) {
                    // Enregistrement de l'action dans admin_logs
                    if (isset($_SESSION['admin_id'])) {
                        $admin_id = $_SESSION['admin_id'];
                        $action_description = "Nouvelle promotion ajoutée : " . htmlspecialchars($title);
                        if ($stmt_log = $conn->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)")) {
                            $stmt_log->bind_param("is", $admin_id, $action_description);
                            $stmt_log->execute();
                            $stmt_log->close();
                        }
                    }

                    $_SESSION['message'] = "Promotion ajoutée avec succès.";
                    $_SESSION['message_type'] = "success";
                } else {
                    $_SESSION['message'] = "Erreur lors de l'ajout de la promotion : " . $stmt->error;
                    $_SESSION['message_type'] = "error";
                }
                $stmt->close();
            } else {
                $_SESSION['message'] = "Erreur de préparation de la requête d'ajout.";
                $_SESSION['message_type'] = "error";
            }
        } else {
            $_SESSION['message'] = "Veuillez remplir tous les champs correctement.";
            $_SESSION['message_type'] = "error";
        }
    }

    // Logique de suppression d'une promotion
    if (isset($_POST['delete_promotion'])) {
        $promo_id = $_POST['promo_id'];

        // Étape 1 : Récupérer le titre de la promotion avant de la supprimer
        $promo_title = 'Promotion inconnue';
        $sql_select = "SELECT title FROM discounts WHERE id = ?";
        if ($stmt_select = $conn->prepare($sql_select)) {
            $stmt_select->bind_param("i", $promo_id);
            $stmt_select->execute();
            $result_select = $stmt_select->get_result();
            if ($promo_info = $result_select->fetch_assoc()) {
                $promo_title = htmlspecialchars($promo_info['title']);
            }
            $stmt_select->close();
        }

        // Étape 2 : Suppression de la promotion
        $sql_delete = "DELETE FROM discounts WHERE id = ?";
        if ($stmt_delete = $conn->prepare($sql_delete)) {
            $stmt_delete->bind_param("i", $promo_id);
            if ($stmt_delete->execute()) {
                // Enregistrement de l'action dans admin_logs
                if (isset($_SESSION['admin_id'])) {
                    $admin_id = $_SESSION['admin_id'];
                    $action_description = "Promotion '" . $promo_title . "' (ID: " . $promo_id . ") supprimée.";
                    if ($stmt_log = $conn->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)")) {
                        $stmt_log->bind_param("is", $admin_id, $action_description);
                        $stmt_log->execute();
                        $stmt_log->close();
                    }
                }
                $_SESSION['message'] = "Promotion supprimée avec succès.";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Erreur lors de la suppression de la promotion.";
                $_SESSION['message_type'] = "error";
            }
            $stmt_delete->close();
        } else {
            $_SESSION['message'] = "Erreur de préparation de la requête de suppression.";
            $_SESSION['message_type'] = "error";
        }
    }

    header("Location: manage_promotions.php");
    exit();
}

// Récupère toutes les promotions de la base de données
$sql = "SELECT id, title, discount_percentage, start_date, end_date FROM discounts ORDER BY start_date DESC";
$result = $conn->query($sql);
$promotions = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $promotions[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les promotions - FruitShop</title>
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
                        <a href="manage_promotions.php" class="flex items-center gap-3 px-3 py-2 rounded-lg bg-fresh-green text-white shadow font-semibold">
                            <i class="fas fa-tags w-5 text-white"></i>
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

            <div class="p-8 space-y-10">
                <?php if (!empty($message)): ?>
                    <div class="<?php echo $message_type === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'; ?> px-4 py-3 rounded-md relative mb-4" role="alert">
                        <span class="block sm:inline"><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>

                <h2 class="text-2xl font-bold text-fresh-dark">Gérer les promotions</h2>

                <div class="bg-white rounded-2xl shadow-xl p-8 mb-10">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">Ajouter une nouvelle promotion</h3>
                    <form action="manage_promotions.php" method="POST" class="space-y-4">
                        <div>
                            <label for="title" class="block text-sm font-medium text-gray-700">Nom de la promotion</label>
                            <input type="text" name="title" id="title" required class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:ring-fresh-green focus:border-fresh-green sm:text-sm p-2">
                        </div>
                        <div>
                            <label for="discount_percentage" class="block text-sm font-medium text-gray-700">Pourcentage de réduction (%)</label>
                            <input type="number" name="discount_percentage" id="discount_percentage" required min="0" max="100" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:ring-fresh-green focus:border-fresh-green sm:text-sm p-2">
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="start_date" class="block text-sm font-medium text-gray-700">Date de début</label>
                                <input type="date" name="start_date" id="start_date" required class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:ring-fresh-green focus:border-fresh-green sm:text-sm p-2">
                            </div>
                            <div>
                                <label for="end_date" class="block text-sm font-medium text-gray-700">Date de fin</label>
                                <input type="date" name="end_date" id="end_date" required class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:ring-fresh-green focus:border-fresh-green sm:text-sm p-2">
                            </div>
                        </div>
                        <button type="submit" name="add_promotion" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-lg text-white bg-fresh-green hover:bg-fresh-dark focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-fresh-green">
                            Ajouter la promotion
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-2xl shadow-xl p-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">Promotions existantes</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Nom
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Réduction (%)
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Début
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Fin
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (!empty($promotions)): ?>
                                    <?php foreach ($promotions as $promo): ?>
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                <?= htmlspecialchars($promo['title']) ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?= htmlspecialchars($promo['discount_percentage']) ?>%
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?= date('d M Y', strtotime($promo['start_date'])) ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?= date('d M Y', strtotime($promo['end_date'])) ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <form action="manage_promotions.php" method="POST" class="inline-block">
                                                    <input type="hidden" name="promo_id" value="<?= htmlspecialchars($promo['id']) ?>">
                                                    <button type="submit" name="delete_promotion" class="text-red-600 hover:text-red-900" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette promotion ?');">
                                                        Supprimer
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                                            Aucune promotion trouvée.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>