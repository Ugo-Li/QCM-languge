<?php
// results_dashboard.php
session_start();

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: admin.php');
    exit;
}

require_once __DIR__ . '/../../src/DB.php';

$results = array(); 
$error = '';
$success_msg = '';

try {
    $pdo = DB::getInstance();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
        $deleteId = (int)$_POST['delete_id'];
        $stmtDelete = $pdo->prepare("DELETE FROM quiz_results WHERE id = :id");
        $stmtDelete->execute(array('id' => $deleteId));
        $success_msg = "Résultat supprimé avec succès.";
    }
    
    $stmt = $pdo->query("
        SELECT id, user_identifier, score, total_possible, time_taken_seconds, created_at 
        FROM quiz_results 
        ORDER BY created_at DESC
    ");
    $results = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = "Erreur : " . $e->getMessage();
}

function format_time($totalSeconds) {
    $minutes = floor($totalSeconds / 60);
    $seconds = $totalSeconds % 60;
    return sprintf('%02d:%02d', $minutes, $seconds);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Résultats - QCM Langues</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f3f4f6; }
        .sidebar { background-color: #1e293b; color: #ffffff; }
        .nav-item:hover, .nav-item.active { background-color: #334155; border-left: 4px solid #3b82f6; }
        /* Modal Transitions */
        .modal { transition: opacity 0.25s ease; }
        body.modal-active { overflow-x: hidden; overflow-y: visible !important; }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-gray-100">

    <!-- OVERLAY MOBILE -->
    <div id="mobile-overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden transition-opacity opacity-0"></div>

    <!-- SIDEBAR -->
    <aside id="sidebar" class="sidebar fixed inset-y-0 left-0 z-50 w-64 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out md:static md:flex flex-col flex-shrink-0 shadow-xl md:shadow-none">
        <div class="h-16 flex items-center justify-center border-b border-slate-700 bg-slate-900 md:bg-transparent relative">
            <h1 class="text-xl font-bold tracking-wider uppercase">KA <span class="text-blue-400">Formation</span></h1>
            <button onclick="toggleSidebar()" class="md:hidden absolute right-4 text-gray-400 hover:text-white">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <nav class="flex-1 overflow-y-auto py-4">
            <a href="home.php" class="nav-item flex items-center px-6 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fas fa-home w-6"></i> <span class="font-medium">Accueil</span>
            </a>
            <a href="toutelesquestions.php" class="nav-item flex items-center px-6 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fas fa-list-ul w-6"></i> <span class="font-medium">Toutes les Quest.</span>
            </a>
            <div class="my-2 border-t border-slate-700 mx-4 opacity-50"></div>
            <a href="results_dashboard.php" class="nav-item active flex items-center px-6 py-3 text-gray-100 bg-slate-700 border-l-4 border-blue-500 transition-colors duration-200">
                <i class="fas fa-trophy w-6"></i> <span class="font-medium">Résultats</span>
            </a>
            <a href="stats.php" class="nav-item flex items-center px-6 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fas fa-chart-pie w-6"></i> <span class="font-medium">Stats</span>
            </a>
            <a href="uploader.php" class="nav-item flex items-center px-6 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fas fa-images w-6"></i> <span class="font-medium">Media</span>
            </a>
        </nav>
        <div class="p-4 border-t border-slate-700">
            <button onclick="toggleLogoutModal()" class="flex items-center justify-center w-full bg-red-600 hover:bg-red-700 text-white py-2 px-4 rounded shadow text-sm font-medium">
                <i class="fas fa-sign-out-alt mr-2"></i> Déconnexion
            </button>
        </div>
    </aside>

    <!-- CONTENT -->
    <div class="flex-1 flex flex-col overflow-hidden w-full">
        <header class="bg-white shadow-sm h-16 flex items-center justify-between px-4 sm:px-6 z-10 flex-shrink-0">
            <div class="flex items-center">
                <button onclick="toggleSidebar()" class="md:hidden text-slate-500 hover:text-blue-600 focus:outline-none mr-4">
                    <i class="fas fa-bars text-2xl"></i>
                </button>
                <div class="hidden md:flex items-center text-slate-500 text-sm">
                    <i class="fas fa-trophy mr-2"></i> / Administration / Résultats
                </div>
                <h2 class="md:hidden text-lg font-bold text-slate-700">Résultats</h2>
            </div>
            <div class="flex items-center space-x-4">
                <span class="bg-blue-100 text-blue-800 py-1 px-3 rounded-full text-xs font-bold hidden sm:inline-block">Admin</span>
                <button onclick="toggleLogoutModal()" class="md:hidden text-slate-400 hover:text-red-500 transition-colors">
                    <i class="fas fa-sign-out-alt text-xl"></i>
                </button>
            </div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-4 sm:p-6">
            <h2 class="text-2xl font-bold text-slate-800 mb-6">Historique</h2>

            <?php if ($error): ?>
                <div class="bg-red-100 text-red-700 p-4 rounded-lg shadow-sm mb-6 border-l-4 border-red-500"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success_msg): ?>
                <div class="bg-green-100 text-green-700 p-4 rounded-lg shadow-sm mb-6 border-l-4 border-green-500"><?php echo htmlspecialchars($success_msg); ?></div>
            <?php endif; ?>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse min-w-[600px]">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-xs font-semibold">
                            <tr>
                                <th class="px-6 py-4">Étudiant</th>
                                <th class="px-6 py-4">Score</th>
                                <th class="px-6 py-4">Temps</th>
                                <th class="px-6 py-4">Date</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($results) && !$error): ?>
                                <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500 italic">Aucun résultat.</td></tr>
                            <?php endif; ?>

                            <?php foreach ($results as $row): 
                                $percent = ($row['total_possible'] > 0) ? round(($row['score']/$row['total_possible'])*100) : 0;
                                $badgeColor = $percent >= 50 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800';
                            ?>
                                <tr class="hover:bg-blue-50 transition duration-150">
                                    <td class="px-6 py-4 font-medium text-slate-700">
                                        <div class="flex items-center">
                                            <div class="h-8 w-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mr-3 text-xs font-bold flex-shrink-0">
                                                <?php echo strtoupper(substr($row['user_identifier'], 0, 1)); ?>
                                            </div>
                                            <span class="truncate max-w-[150px]"><?php echo htmlspecialchars($row['user_identifier']); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-3 py-1 rounded-full text-xs font-bold <?php echo $badgeColor; ?> whitespace-nowrap">
                                            <?php echo $row['score']; ?> / <?php echo $row['total_possible']; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 text-sm whitespace-nowrap">
                                        <i class="far fa-clock mr-1"></i> <?php echo format_time($row['time_taken_seconds']); ?>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 text-sm whitespace-nowrap">
                                        <?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <!-- MODIFICATION : Bouton qui déclenche la modale au lieu du submit direct -->
                                        <button onclick="openDeleteModal(<?php echo $row['id']; ?>)" class="text-gray-400 hover:text-red-600 transition p-2 rounded-full hover:bg-red-50" title="Supprimer">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL 1 : DÉCONNEXION -->
    <div id="logout-modal" class="modal opacity-0 pointer-events-none fixed w-full h-full top-0 left-0 flex items-center justify-center z-[70] px-4">
        <div class="modal-overlay absolute w-full h-full bg-gray-900 opacity-60 backdrop-blur-sm" onclick="toggleLogoutModal()"></div>
        <div class="modal-container bg-white w-full max-w-sm mx-auto rounded-2xl shadow-2xl z-50 overflow-hidden transform transition-all scale-95">
            <div class="p-6 text-center">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4 text-red-500">
                    <i class="fas fa-power-off text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-800 mb-2">Déconnexion</h3>
                <p class="text-slate-500 text-sm mb-6 leading-relaxed">
                    Voulez-vous vraiment quitter l'interface d'administration ?
                </p>
                <div class="flex space-x-3 justify-center">
                    <button onclick="toggleLogoutModal()" class="flex-1 px-5 py-3 bg-gray-100 text-slate-700 font-bold rounded-xl hover:bg-gray-200 transition">
                        Annuler
                    </button>
                    <a href="logout.php" class="flex-1 px-5 py-3 bg-red-600 text-white font-bold rounded-xl hover:bg-red-700 transition shadow-lg shadow-red-200 flex items-center justify-center">
                        Quitter
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 2 : SUPPRESSION RESULTAT (NOUVEAU) -->
    <div id="delete-modal" class="modal opacity-0 pointer-events-none fixed w-full h-full top-0 left-0 flex items-center justify-center z-[70] px-4">
        <div class="modal-overlay absolute w-full h-full bg-gray-900 opacity-60 backdrop-blur-sm" onclick="toggleDeleteModal()"></div>
        <div class="modal-container bg-white w-full max-w-sm mx-auto rounded-2xl shadow-2xl z-50 overflow-hidden transform transition-all scale-95">
            <div class="p-6 text-center">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4 text-red-500">
                    <i class="fas fa-trash-alt text-2xl"></i>
                </div>
                <h3 class="text-xl font-bold text-slate-800 mb-2">Suppression</h3>
                <p class="text-slate-500 text-sm mb-6 leading-relaxed">
                    Voulez-vous vraiment supprimer ce résultat ?<br>Cette action est irréversible.
                </p>
                <form method="POST">
                    <input type="hidden" name="delete_id" id="modal-delete-id" value="">
                    <div class="flex space-x-3 justify-center">
                        <button type="button" onclick="toggleDeleteModal()" class="flex-1 px-5 py-3 bg-gray-100 text-slate-700 font-bold rounded-xl hover:bg-gray-200 transition">
                            Annuler
                        </button>
                        <button type="submit" class="flex-1 px-5 py-3 bg-red-600 text-white font-bold rounded-xl hover:bg-red-700 transition shadow-lg shadow-red-200 flex items-center justify-center">
                            Supprimer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('mobile-overlay');
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                setTimeout(() => overlay.classList.remove('opacity-0'), 10);
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('opacity-0');
                setTimeout(() => overlay.classList.add('hidden'), 300);
            }
        }

        // --- GESTION DES MODALES ---
        function toggleModalCommon(modalId) {
            const modal = document.getElementById(modalId);
            const container = modal.querySelector('.modal-container');
            const isOpen = !modal.classList.contains('opacity-0');

            if (isOpen) {
                modal.classList.add('opacity-0'); modal.classList.add('pointer-events-none');
                document.body.classList.remove('modal-active');
                container.classList.remove('scale-100'); container.classList.add('scale-95');
            } else {
                modal.classList.remove('opacity-0'); modal.classList.remove('pointer-events-none');
                document.body.classList.add('modal-active');
                container.classList.remove('scale-95'); container.classList.add('scale-100');
            }
        }

        function toggleLogoutModal() { toggleModalCommon('logout-modal'); }
        function toggleDeleteModal() { toggleModalCommon('delete-modal'); }

        function openDeleteModal(id) {
            document.getElementById('modal-delete-id').value = id;
            toggleDeleteModal();
        }
    </script>
</body>
</html>