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

// Logique pour mettre à jour les paramètres
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_settings'])) {
    $store_name = trim($_POST['store_name']);
    $store_email = trim($_POST['store_email']);
    $store_phone = trim($_POST['store_phone']);
    $store_address = trim($_POST['store_address']);
    
    try {
        // Étape 1 : Récupérer les anciens paramètres pour la journalisation
        $old_settings = [];
        $sql_select = "SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('store_name', 'store_email', 'store_phone', 'store_address')";
        if ($result = $conn->query($sql_select)) {
            while ($row = $result->fetch_assoc()) {
                $old_settings[$row['setting_key']] = $row['setting_value'];
            }
        }

        // Étape 2 : Mettre à jour les paramètres et enregistrer les changements
        $settings_to_update = [
            'store_name' => $store_name,
            'store_email' => $store_email,
            'store_phone' => $store_phone,
            'store_address' => $store_address
        ];

        if (isset($_SESSION['admin_id'])) {
            $admin_id = $_SESSION['admin_id'];
        } else {
            // Gérer le cas où l'ID de l'administrateur n'est pas défini
            $admin_id = null;
        }

        foreach ($settings_to_update as $key => $value) {
            $old_value = $old_settings[$key] ?? '';
            $action_description = "Paramètre '" . htmlspecialchars($key) . "' mis à jour: '" . htmlspecialchars($old_value) . "' -> '" . htmlspecialchars($value) . "'.";

            // Mise à jour de la base de données
            $sql_update = "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?";
            if ($stmt_update = $conn->prepare($sql_update)) {
                $stmt_update->bind_param("sss", $key, $value, $value);
                $stmt_update->execute();
                $stmt_update->close();

                // Enregistrement de l'action dans admin_logs
                if ($admin_id !== null && $old_value !== $value) {
                    if ($stmt_log = $conn->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)")) {
                        $stmt_log->bind_param("is", $admin_id, $action_description);
                        $stmt_log->execute();
                        $stmt_log->close();
                    }
                }
            }
        }

        $_SESSION['message'] = "Paramètres mis à jour avec succès.";
        $_SESSION['message_type'] = "success";
        
    } catch (Exception $e) {
        $_SESSION['message'] = "Erreur lors de la mise à jour des paramètres : " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }

    header("Location: manage_settings.php");
    exit();
}

// Récupère les paramètres existants de la base de données
$sql = "SELECT setting_key, setting_value FROM settings";
$result = $conn->query($sql);
$settings = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les paramètres - FruitShop</title>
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
                        <a href="manage_settings.php" class="flex items-center gap-3 px-3 py-2 rounded-lg bg-fresh-green text-white shadow font-semibold">
                            <i class="fas fa-cog w-5 text-white"></i>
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

                <h2 class="text-2xl font-bold text-fresh-dark">Gérer les paramètres</h2>

                <div class="bg-white rounded-2xl shadow-xl p-8 mb-10">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">Informations sur la boutique</h3>
                    <form action="manage_settings.php" method="POST" class="space-y-4">
                        <div>
                            <label for="store_name" class="block text-sm font-medium text-gray-700">Nom de la boutique</label>
                            <input type="text" name="store_name" id="store_name" value="<?= htmlspecialchars($settings['store_name'] ?? '') ?>" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:ring-fresh-green focus:border-fresh-green sm:text-sm p-2">
                        </div>
                        <div>
                            <label for="store_email" class="block text-sm font-medium text-gray-700">Adresse email</label>
                            <input type="email" name="store_email" id="store_email" value="<?= htmlspecialchars($settings['store_email'] ?? '') ?>" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:ring-fresh-green focus:border-fresh-green sm:text-sm p-2">
                        </div>
                        <div>
                            <label for="store_phone" class="block text-sm font-medium text-gray-700">Numéro de téléphone</label>
                            <input type="text" name="store_phone" id="store_phone" value="<?= htmlspecialchars($settings['store_phone'] ?? '') ?>" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:ring-fresh-green focus:border-fresh-green sm:text-sm p-2">
                        </div>
                        <div>
                            <label for="store_address" class="block text-sm font-medium text-gray-700">Adresse de la boutique</label>
                            <textarea name="store_address" id="store_address" rows="3" class="mt-1 block w-full border-gray-300 rounded-lg shadow-sm focus:ring-fresh-green focus:border-fresh-green sm:text-sm p-2"><?= htmlspecialchars($settings['store_address'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" name="update_settings" class="inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-lg text-white bg-fresh-green hover:bg-fresh-dark focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-fresh-green">
                            Enregistrer les paramètres
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>