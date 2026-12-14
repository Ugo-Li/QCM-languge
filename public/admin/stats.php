<?php
// stats.php
session_start();

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: admin.php');
    exit;
}

require_once __DIR__ . '/../../src/DB.php';

$stats = array();
$all_students = array(); 
$error = '';

try {
    $pdo = DB::getInstance();
    
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_participants,
            AVG(score) as average_score,
            AVG(total_possible) as average_total,
            AVG(time_taken_seconds) as average_time,
            MAX(score) as best_score,
            MIN(score) as worst_score
        FROM quiz_results
    ");
    $stats = $stmt->fetch();

    $stmtRanking = $pdo->query("
        SELECT user_identifier, score, total_possible, time_taken_seconds, created_at
        FROM quiz_results
        ORDER BY score DESC, time_taken_seconds ASC
    ");
    $all_students = $stmtRanking->fetchAll();

} catch (Exception $e) {
    $error = "Erreur : " . $e->getMessage();
}

function format_time($seconds) {
    // On convertit proprement en entier arrondi pour éviter l'erreur de conversion implicite
    $seconds = (int) round((float) $seconds); 
    
    $m = floor($seconds / 60);
    $s = $seconds % 60;
    return sprintf('%02dm %02ds', $m, $s);
}

$average_percent = 0;
if ($stats['average_total'] > 0) {
    $average_percent = round(($stats['average_score'] / $stats['average_total']) * 100, 1);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stats - QCM Langues</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f3f4f6; }
        .sidebar { background-color: #1e293b; color: #ffffff; }
        .nav-item:hover, .nav-item.active { background-color: #334155; border-left: 4px solid #3b82f6; }
        .stat-card { transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-5px); }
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
            <a href="results_dashboard.php" class="nav-item flex items-center px-6 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fas fa-trophy w-6"></i> <span class="font-medium">Résultats</span>
            </a>
            <a href="stats.php" class="nav-item active flex items-center px-6 py-3 text-gray-100 bg-slate-700 border-l-4 border-blue-500 transition-colors duration-200">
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
                    <i class="fas fa-chart-pie mr-2"></i> / Administration / Stats
                </div>
                <h2 class="md:hidden text-lg font-bold text-slate-700">Statistiques</h2>
            </div>
            <div class="flex items-center space-x-4">
                <span class="bg-blue-100 text-blue-800 py-1 px-3 rounded-full text-xs font-bold hidden sm:inline-block">Admin</span>
                <button onclick="toggleLogoutModal()" class="md:hidden text-slate-400 hover:text-red-500 transition-colors">
                    <i class="fas fa-sign-out-alt text-xl"></i>
                </button>
            </div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-4 sm:p-6">
            <h2 class="text-2xl font-bold text-slate-800 mb-6">Vue d'ensemble</h2>

            <?php if ($error): ?>
                <div class="bg-red-100 text-red-700 p-4 mb-6 rounded border-l-4 border-red-500"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($stats['total_participants'] > 0): ?>
                <!-- KPI Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-8">
                    <!-- Participants -->
                    <div class="stat-card bg-white p-6 rounded-xl shadow-sm border-l-4 border-blue-500">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-wide">Participants</p>
                                <h3 class="text-3xl font-bold text-slate-800 mt-1"><?php echo $stats['total_participants']; ?></h3>
                            </div>
                            <div class="p-2 bg-blue-50 rounded-lg text-blue-600"><i class="fas fa-user-graduate text-xl"></i></div>
                        </div>
                    </div>
                    <!-- Score Moyen -->
                    <div class="stat-card bg-white p-6 rounded-xl shadow-sm border-l-4 border-purple-500">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-wide">Moyenne</p>
                                <h3 class="text-3xl font-bold text-slate-800 mt-1"><?php echo $average_percent; ?>%</h3>
                                <p class="text-xs text-gray-400 mt-1"><?php echo round($stats['average_score'], 1); ?> / <?php echo round($stats['average_total'], 1); ?> pts</p>
                            </div>
                            <div class="p-2 bg-purple-50 rounded-lg text-purple-600"><i class="fas fa-percent text-xl"></i></div>
                        </div>
                    </div>
                    <!-- Temps Moyen -->
                    <div class="stat-card bg-white p-6 rounded-xl shadow-sm border-l-4 border-amber-500">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-wide">Temps Moyen</p>
                                <h3 class="text-3xl font-bold text-slate-800 mt-1"><?php echo format_time($stats['average_time']); ?></h3>
                            </div>
                            <div class="p-2 bg-amber-50 rounded-lg text-amber-600"><i class="fas fa-stopwatch text-xl"></i></div>
                        </div>
                    </div>
                    <!-- Record -->
                    <div class="stat-card bg-white p-6 rounded-xl shadow-sm border-l-4 border-green-500">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-wide">Meilleur Score</p>
                                <h3 class="text-3xl font-bold text-slate-800 mt-1"><?php echo $stats['best_score']; ?></h3>
                            </div>
                            <div class="p-2 bg-green-50 rounded-lg text-green-600"><i class="fas fa-trophy text-xl"></i></div>
                        </div>
                    </div>
                </div>

                <!-- CLASSEMEMENT GENERAL -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-slate-50">
                        <div class="flex items-center">
                            <i class="fas fa-list-ol text-blue-600 mr-2 text-xl"></i>
                            <h3 class="text-lg font-bold text-slate-800">Classement Général</h3>
                        </div>
                        <span class="text-xs font-semibold bg-blue-100 text-blue-800 px-2 py-1 rounded-full whitespace-nowrap">
                            <?php echo count($all_students); ?> inscrits
                        </span>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse min-w-[600px]">
                            <thead class="bg-white text-gray-500 uppercase text-xs font-semibold border-b border-gray-100">
                                <tr>
                                    <th class="px-6 py-3 w-16">Rang</th>
                                    <th class="px-6 py-3">Candidat</th>
                                    <th class="px-6 py-3">Score</th>
                                    <th class="px-6 py-3">Temps</th>
                                    <th class="px-6 py-3">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($all_students as $index => $student): 
                                    $rankIcon = '';
                                    if($index == 0) $rankIcon = '🥇';
                                    elseif($index == 1) $rankIcon = '🥈';
                                    elseif($index == 2) $rankIcon = '🥉';
                                    else $rankIcon = '<span class="font-bold text-slate-500 bg-slate-100 w-8 h-8 flex items-center justify-center rounded-full text-sm">'.($index + 1).'</span>';
                                    $rowClass = $index < 3 ? 'bg-yellow-50/30 hover:bg-yellow-50' : 'hover:bg-blue-50';
                                ?>
                                <tr class="<?php echo $rowClass; ?> transition duration-150">
                                    <td class="px-6 py-4 text-lg"><?php echo $rankIcon; ?></td>
                                    <td class="px-6 py-4 font-medium text-slate-700">
                                        <div class="flex items-center">
                                            <span class="truncate max-w-[150px] sm:max-w-xs"><?php echo htmlspecialchars($student['user_identifier']); ?></span>
                                            <?php if($index < 3): ?><span class="ml-2 text-xs bg-yellow-100 text-yellow-700 px-2 py-0.5 rounded-full border border-yellow-200 hidden sm:inline-block">Top <?php echo $index + 1; ?></span><?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-green-600 whitespace-nowrap"><?php echo $student['score']; ?> / <?php echo $student['total_possible']; ?></td>
                                    <td class="px-6 py-4 text-gray-500 text-sm whitespace-nowrap"><i class="far fa-clock mr-1 text-xs"></i><?php echo format_time($student['time_taken_seconds']); ?></td>
                                    <td class="px-6 py-4 text-gray-400 text-sm whitespace-nowrap"><?php echo date('d/m/Y', strtotime($student['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="flex flex-col items-center justify-center py-20 bg-white rounded-xl border border-dashed border-gray-300 text-center">
                    <div class="bg-gray-100 p-4 rounded-full mb-4"><i class="fas fa-chart-bar text-gray-400 text-2xl"></i></div>
                    <h3 class="text-lg font-medium text-gray-900">Pas encore de données</h3>
                    <p class="text-gray-500 max-w-sm mt-1">Les statistiques apparaîtront ici.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- MODAL LOGOUT -->
    <div id="logout-modal" class="modal opacity-0 pointer-events-none fixed w-full h-full top-0 left-0 flex items-center justify-center z-[60] px-4">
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
        function toggleLogoutModal() {
            const modal = document.getElementById('logout-modal');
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
    </script>
</body>
</html>