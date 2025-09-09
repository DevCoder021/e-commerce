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
// Logique de traitement pour marquer un message comme lu ou le supprimer
// --------------------------------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Marquer un message comme lu
    if (isset($_POST['mark_as_read'])) {
        $message_id = $_POST['message_id'];
        if ($stmt = $conn->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?")) {
            $stmt->bind_param("i", $message_id);
            if ($stmt->execute()) {
                $_SESSION['message'] = "Message marqué comme lu.";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Erreur lors de la mise à jour du message.";
                $_SESSION['message_type'] = "error";
            }
            $stmt->close();
        } else {
            $_SESSION['message'] = "Erreur de préparation de la requête de mise à jour.";
            $_SESSION['message_type'] = "error";
        }
    }
    
    // Supprimer un message
    if (isset($_POST['delete_message'])) {
        $message_id = $_POST['message_id'];

        // --- DÉBUT DU CODE AJOUTÉ PAR GEMINI ---
        // Étape 1 : Récupérer le nom et l'email de l'expéditeur avant de le supprimer
        $sender_name = 'Expéditeur inconnu';
        $sender_email = 'Email inconnu';
        $sql_select = "SELECT name, email FROM contact_messages WHERE id = ?";
        if ($stmt_select = $conn->prepare($sql_select)) {
            $stmt_select->bind_param("i", $message_id);
            $stmt_select->execute();
            $result_select = $stmt_select->get_result();
            $message_info = $result_select->fetch_assoc();
            $stmt_select->close();

            if ($message_info) {
                $sender_name = htmlspecialchars($message_info['name']);
                $sender_email = htmlspecialchars($message_info['email']);
            }
        }
        
        // Étape 2 : Suppression du message
        $sql_delete = "DELETE FROM contact_messages WHERE id = ?";
        if ($stmt_delete = $conn->prepare($sql_delete)) {
            $stmt_delete->bind_param("i", $message_id);
            if ($stmt_delete->execute()) {
                // Log admin après la suppression
                if (isset($_SESSION['admin_id'])) {
                    $admin_id = $_SESSION['admin_id'];
                    $action_description = "Message de '" . $sender_name . " (" . $sender_email . ")' supprimé.";
                    if ($stmt_log = $conn->prepare("INSERT INTO admin_logs (admin_id, action) VALUES (?, ?)")) {
                        $stmt_log->bind_param("is", $admin_id, $action_description);
                        $stmt_log->execute();
                        $stmt_log->close();
                    }
                }
                $_SESSION['message'] = "Message supprimé avec succès.";
                $_SESSION['message_type'] = "success";
            } else {
                $_SESSION['message'] = "Erreur lors de la suppression du message.";
                $_SESSION['message_type'] = "error";
            }
            $stmt_delete->close();
        } else {
            $_SESSION['message'] = "Erreur de préparation de la requête de suppression.";
            $_SESSION['message_type'] = "error";
        }
    }
    // --- FIN DU CODE AJOUTÉ PAR GEMINI ---

    // Rediriger pour éviter la re-soumission du formulaire
    header("Location: manage_messages.php");
    exit();
}

// Récupère la liste des messages de contact
$sql = "SELECT id, name, email, subject, message, is_read, created_at FROM contact_messages ORDER BY created_at DESC";

$result = $conn->query($sql);
$messages = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer les messages - FruitShop</title>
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
                        <a href="manage_messages.php" class="flex items-center gap-3 px-3 py-2 rounded-lg bg-fresh-green text-white shadow font-semibold">
                            <i class="fas fa-envelope w-5 text-white"></i>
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

            <div class="p-8 space-y-10">
                <?php if (!empty($message)): ?>
                    <div class="<?php echo $message_type === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'; ?> px-4 py-3 rounded-md relative mb-4" role="alert">
                        <span class="block sm:inline"><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>

                <h2 class="text-2xl font-bold text-fresh-dark">Gérer les messages</h2>

                <div class="bg-white rounded-2xl shadow-xl p-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">Messages reçus</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Statut
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Envoyé par
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Sujet
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Message
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Date
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (!empty($messages)): ?>
                                    <?php foreach ($messages as $msg): ?>
                                        <tr class="<?= $msg['is_read'] ? '' : 'bg-green-50 font-semibold' ?>">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                <i class="fas <?= $msg['is_read'] ? 'fa-envelope-open text-gray-500' : 'fa-envelope text-fresh-dark' ?>"></i>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?= htmlspecialchars($msg['name']) ?><br>
                                                <span class="text-xs text-gray-400"><?= htmlspecialchars($msg['email']) ?></span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?= htmlspecialchars($msg['subject']) ?>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-500 max-w-xs overflow-hidden text-ellipsis">
                                                <?= nl2br(htmlspecialchars(substr($msg['message'], 0, 100))) ?>...
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <?= date('d M Y', strtotime($msg['created_at'])) ?>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex space-x-2">
                                                    <?php if (!$msg['is_read']): ?>
                                                        <form action="manage_messages.php" method="POST" class="inline-block">
                                                            <input type="hidden" name="message_id" value="<?= htmlspecialchars($msg['id']) ?>">
                                                            <button type="submit" name="mark_as_read" class="text-fresh-green hover:text-green-900">
                                                                Lire
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form action="manage_messages.php" method="POST" class="inline-block">
                                                        <input type="hidden" name="message_id" value="<?= htmlspecialchars($msg['id']) ?>">
                                                        <button type="submit" name="delete_message" class="text-red-600 hover:text-red-900" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce message ?');">
                                                            Supprimer
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                                            Aucun message trouvé.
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