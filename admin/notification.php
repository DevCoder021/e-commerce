<?php
session_start();
require_once '../includes/database.php';

// Fonction pour marquer une notification comme lue
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_as_read'])) {
    $notification_id = intval($_POST['notification_id']);
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
    $stmt->bind_param("i", $notification_id);
    $stmt->execute();
    header('Location: admin_notifications.php'); // Rediriger pour rafraîchir la page
    exit;
}

// Récupérer toutes les notifications, non lues en premier
$notifications = [];
$sql_notifications = "SELECT * FROM notifications ORDER BY is_read ASC, created_at DESC";
$result = $conn->query($sql_notifications);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
}

// Gérer l'action "Tout marquer comme lu"
if (isset($_POST['mark_all_as_read'])) {
    $stmt_read = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE is_read = 0");
    $stmt_read->execute();
    header('Location: dashboard.php'); // Recharger la page pour voir le changement
    exit;
}
$conn->close();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Administration des notifications</title>
    <link href="../css/tailwind.css" rel="stylesheet">
    </head>
<body class="bg-gray-100">

    <div class="container mx-auto p-8">
        <h1 class="text-3xl font-bold mb-6">Notifications du Site</h1>

        <?php if (empty($notifications)): ?>
            <p class="text-gray-500">Aucune notification pour le moment.</p>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($notifications as $notif): ?>
                    <div class="p-4 rounded shadow-md <?php echo $notif['is_read'] ? 'bg-white' : 'bg-yellow-200 border-l-4 border-yellow-500'; ?>">
                        <div class="flex justify-between items-center">
                            <div>
                                <h3 class="font-semibold text-lg"><?= htmlspecialchars($notif['type']) ?></h3>
                                <p class="text-gray-700"><?= htmlspecialchars($notif['message']) ?></p>
                                <span class="text-sm text-gray-500"><?= date("d/m/Y H:i", strtotime($notif['created_at'])) ?></span>
                            </div>
                            <?php if (!$notif['is_read']): ?>
                                <form action="admin_notifications.php" method="POST">
                                    <input type="hidden" name="notification_id" value="<?= $notif['id'] ?>">
                                    <button type="submit" name="mark_as_read" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 transition duration-300">
                                        Marquer comme lu
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>

</body>
</html>