<?php
// public/admin/toutelesquestions.php
session_start();

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: admin.php');
    exit;
}

// On charge le modèle
require_once __DIR__ . '/../../src/QuestionModel.php';
$model = new QuestionModel();
$allTests = $model->getAllTests(); 

$contextName = isset($_GET['context']) ? htmlspecialchars($_GET['context']) : null;
$folderId = isset($_GET['folder_id']) ? (int)$_GET['folder_id'] : null;
$pageTitle = $contextName ? $contextName : "Toutes les Questions";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - QCM Langues</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f3f4f6; }
        .sidebar { background-color: #1e293b; color: #ffffff; }
        .nav-item:hover, .nav-item.active { background-color: #334155; border-left: 4px solid #3b82f6; }
        .question-card { transition: all 0.2s ease; border: 1px solid #e2e8f0; }
        .question-card:hover { transform: translateY(-4px); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); border-color: #cbd5e1; }
        
        /* Modal Overlay */
        #full-editor-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px);
            z-index: 60; display: none; opacity: 0; transition: opacity 0.3s ease;
        }
        #full-editor-overlay.active { display: flex; justify-content: center; align-items: flex-start; opacity: 1; }
        .edit-container {
            width: 100%; max-width: 900px; background: white; border-radius: 0.75rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); margin-top: 2rem; margin-bottom: 2rem;
            transform: scale(0.95); transition: transform 0.3s ease;
            display: flex; flex-direction: column; max-height: 90vh;
        }
        @media (max-width: 640px) {
            .edit-container { margin: 0; height: 100vh; max-height: 100vh; border-radius: 0; }
        }
        #full-editor-overlay.active .edit-container { transform: scale(1); }
        .color-swatch { width: 36px; height: 36px; border-radius: 50%; cursor: pointer; border: 3px solid transparent; transition: all 0.2s; }
        .color-swatch.selected { border-color: #1e293b; box-shadow: 0 0 0 2px #cbd5e1; }
        
        .folder-checkbox:checked + div { background-color: #eff6ff; border-color: #3b82f6; color: #1e40af; }
        .filter-checkbox:checked + div { background-color: #2563eb; border-color: #2563eb; }
        .filter-checkbox:checked + div i { opacity: 1; color: white !important; }
        .filter-checkbox:checked + div + span { color: #2563eb; font-weight: 700; }
        
        /* Logout Modal */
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
            <h1 class="text-xl font-bold tracking-wider uppercase">QCM Langues <span class="text-blue-400">Formation</span></h1>
            <button onclick="toggleSidebar()" class="md:hidden absolute right-4 text-gray-400 hover:text-white">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <nav class="flex-1 overflow-y-auto py-4">
            <a href="home.php" class="nav-item flex items-center px-6 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fas fa-home w-6"></i> <span class="font-medium">Accueil</span>
            </a>
            <a href="toutelesquestions.php" class="nav-item active flex items-center px-6 py-3 text-gray-100 bg-slate-700 border-l-4 border-blue-500 transition-colors duration-200">
                <i class="fas fa-list-ul w-6"></i> <span class="font-medium">Toutes les Quest.</span>
            </a>
            <div class="my-2 border-t border-slate-700 mx-4 opacity-50"></div>
            <a href="results_dashboard.php" class="nav-item flex items-center px-6 py-3 text-gray-300 hover:text-white transition-colors duration-200">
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
            <!-- Bouton Déconnexion avec Modal -->
            <button onclick="toggleLogoutModal()" class="flex items-center justify-center w-full bg-red-600 hover:bg-red-700 text-white py-2 px-4 rounded shadow transition duration-150 text-sm font-medium">
                <i class="fas fa-sign-out-alt mr-2"></i> Déconnexion
            </button>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="flex-1 flex flex-col overflow-hidden relative w-full">
        <header class="bg-white shadow-sm h-16 flex items-center justify-between px-4 sm:px-6 z-10 flex-shrink-0">
            <div class="flex items-center">
                <button onclick="toggleSidebar()" class="md:hidden text-slate-500 hover:text-blue-600 focus:outline-none mr-4">
                    <i class="fas fa-bars text-2xl"></i>
                </button>
                <div class="hidden md:flex items-center text-slate-500 text-sm">
                    <i class="fas fa-list-ul mr-2"></i> / Administration / <?php echo $pageTitle; ?>
                </div>
                <h2 class="md:hidden text-lg font-bold text-slate-700">Questions</h2>
            </div>
            <div class="flex items-center space-x-3">
                <span class="bg-blue-100 text-blue-800 py-1 px-3 rounded-full text-xs font-bold hidden sm:inline-block">Admin</span>
                <button onclick="toggleLogoutModal()" class="md:hidden text-slate-400 hover:text-red-500 transition-colors">
                    <i class="fas fa-sign-out-alt text-xl"></i>
                </button>
            </div>
        </header>

        <main id="main-content" class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-4 sm:p-6">
            
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <div>
                    <div class="flex items-center">
                        <h2 class="text-xl sm:text-2xl font-bold text-slate-800">
                            <?php echo $pageTitle; ?> 
                            <span id="total-count" class="ml-2 text-sm font-normal text-gray-400 bg-gray-100 px-2 py-1 rounded-full whitespace-nowrap">0 questions</span>
                        </h2>
                    </div>
                </div>
                <button onclick="openEditor(null)" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 sm:py-2 px-6 rounded-lg shadow-md transition duration-150 flex items-center justify-center">
                    <i class="fas fa-plus mr-2"></i> <span class="hidden sm:inline">Nouvelle Question</span><span class="sm:hidden">Ajouter</span>
                </button>
            </div>

            <!-- LAYOUT -->
            <div class="flex flex-col lg:flex-row gap-6">
                
                <!-- Toggle Filtres Mobile -->
                <button onclick="toggleFilters()" class="lg:hidden w-full bg-white border border-slate-200 p-3 rounded-lg text-slate-600 font-bold flex justify-between items-center shadow-sm">
                    <span><i class="fas fa-filter text-blue-500 mr-2"></i> Filtrer par dossier</span>
                    <i id="filter-arrow" class="fas fa-chevron-down transition-transform"></i>
                </button>

                <!-- PANNEAU DE FILTRES -->
                <div id="filter-panel" class="hidden lg:block w-full lg:w-64 flex-shrink-0 transition-all">
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 sm:p-5 sticky top-0">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="font-bold text-slate-700 flex items-center">Dossiers</h3>
                            <button onclick="resetFilters()" class="text-xs text-slate-400 hover:text-blue-600 underline">Tout voir</button>
                        </div>
                        
                        <div class="space-y-2 max-h-[40vh] lg:max-h-[60vh] overflow-y-auto pr-1 custom-scrollbar">
                            <?php foreach($allTests as $test): ?>
                            <label class="flex items-center justify-between group cursor-pointer p-2 hover:bg-slate-50 rounded-lg transition-colors border border-transparent hover:border-slate-100">
                                <div class="flex items-center overflow-hidden">
                                    <input type="checkbox" onchange="applyFilters()" value="<?php echo $test['id']; ?>" class="filter-checkbox sr-only">
                                    <div class="w-5 h-5 flex-shrink-0 rounded border border-slate-300 mr-3 flex items-center justify-center bg-white transition-all group-hover:border-blue-400">
                                        <i class="fas fa-check text-[10px] text-white opacity-0 transition-opacity"></i>
                                    </div>
                                    <span class="text-sm text-slate-600 transition-colors group-hover:text-slate-800 truncate"><?php echo htmlspecialchars($test['name']); ?></span>
                                </div>
                                <span id="count-badge-<?php echo $test['id']; ?>" class="text-[10px] font-bold bg-slate-100 text-slate-400 px-2 py-0.5 rounded-full flex-shrink-0">0</span>
                            </label>
                            <?php endforeach; ?>
                            
                            <label class="flex items-center justify-between group cursor-pointer p-2 hover:bg-slate-50 rounded-lg transition-colors border-t border-dashed border-slate-200 mt-2 pt-2">
                                <div class="flex items-center">
                                    <input type="checkbox" onchange="applyFilters()" value="-1" class="filter-checkbox sr-only">
                                    <div class="w-5 h-5 flex-shrink-0 rounded border border-slate-300 mr-3 flex items-center justify-center bg-white transition-all group-hover:border-slate-400">
                                        <i class="fas fa-check text-[10px] text-white opacity-0 transition-opacity !text-slate-500"></i>
                                    </div>
                                    <span class="text-sm text-slate-500 italic">Sans dossier</span>
                                </div>
                                <span id="count-badge-orphan" class="text-[10px] font-bold bg-slate-100 text-slate-400 px-2 py-0.5 rounded-full">0</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- GRILLE DES QUESTIONS -->
                <div class="flex-1">
                    <div id="questions-grid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-6 pb-10">
                        <p class="col-span-full text-center text-gray-500 p-8">Chargement des questions...</p>
                    </div>
                    <div id="no-results" class="hidden flex flex-col items-center justify-center py-12 bg-white rounded-xl border border-dashed border-gray-300 text-center">
                        <div class="bg-gray-50 p-4 rounded-full mb-3 text-gray-300"><i class="fas fa-search text-2xl"></i></div>
                        <p class="text-gray-500 font-medium">Aucune question ne correspond.</p>
                        <button onclick="resetFilters()" class="mt-2 text-blue-600 hover:text-blue-800 text-sm font-bold">Réinitialiser</button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL D'ÉDITION -->
    <div id="full-editor-overlay">
        <!-- ... Contenu Modal Édition ... -->
        <div class="edit-container flex flex-col">
            <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-white rounded-t-xl sticky top-0 z-10">
                <h2 id="editor-title" class="text-lg font-bold text-slate-800">Modifier</h2>
                <button onclick="closeEditor()" class="text-gray-400 hover:text-gray-600 transition p-2"><i class="fas fa-times text-xl"></i></button>
            </div>
            
            <div class="p-6 overflow-y-auto custom-scrollbar flex-1">
                <form id="editor-form" onsubmit="handleFormSubmit(event)" class="space-y-6">
                    <input type="hidden" id="question-id-input" name="id">
                    
                    <div class="bg-blue-50 p-4 rounded-lg border border-blue-100">
                        <label class="block text-sm font-bold text-blue-800 mb-2"><i class="fas fa-folder-open mr-2"></i>Dossiers associés</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 max-h-32 overflow-y-auto pr-2 custom-scrollbar">
                            <?php foreach($allTests as $test): ?>
                            <label class="cursor-pointer relative">
                                <input type="checkbox" name="test_ids[]" value="<?php echo $test['id']; ?>" class="folder-checkbox sr-only">
                                <div class="bg-white border border-blue-200 rounded-md px-3 py-2 text-sm text-slate-600 hover:bg-white/80 transition flex items-center select-none">
                                    <i class="fas fa-check-circle mr-2 opacity-30 text-blue-500"></i>
                                    <span class="truncate"><?php echo htmlspecialchars($test['name']); ?></span>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Niveau</label>
                            <select id="level" name="level" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 py-2">
                                <option value="A1">A1</option><option value="A2">A2</option><option value="B1">B1</option><option value="B2">B2</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Type</label>
                            <select id="type" name="type" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 py-2" onchange="handleTypeChange()">
                                <option value="QCM_SIMPLE">Simple</option><option value="QCM_MULTIPLE">Multiple</option><option value="QCM_AUDIO">Audio</option><option value="QCM_IMAGE">Image</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Énoncé</label>
                        <textarea id="question" name="question" rows="3" required class="w-full border-gray-300 rounded-lg shadow-sm p-3"></textarea>
                    </div>
                    <div class="bg-slate-50 p-4 rounded-lg border border-slate-200">
                        <label class="block text-sm font-bold text-slate-700 mb-2"><i class="fas fa-paperclip mr-2"></i>Média</label>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="text" id="image" name="image" class="flex-1 border-gray-300 rounded-lg text-sm px-3 py-2" placeholder="Ex: images/photo.jpg">
                            <a href="uploader.php" target="_blank" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg border text-sm font-medium flex items-center justify-center">Upload</a>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="block text-sm font-semibold mb-1">Points</label><input type="number" id="points" name="points" value="1" step="0.5" class="w-full border-gray-300 rounded-lg py-2"></div>
                        <div class="pt-6"><label class="inline-flex items-center cursor-pointer"><input type="checkbox" id="is_active" name="is_active" class="sr-only peer" checked><div class="relative w-11 h-6 bg-gray-200 peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 peer-checked:bg-blue-600"></div><span class="ms-3 text-sm font-medium text-gray-700">Active</span></label></div>
                    </div>

                    <div>
                        <input type="hidden" id="color" name="color" value="bg-blue-600">
                        <div id="color-swatch-container" class="flex gap-2 py-1 flex-wrap"></div>
                    </div>
                    <div>
                        <div class="flex justify-between items-center mb-2 border-b pb-2"><h3 class="text-md font-bold text-slate-800">Réponses</h3><button type="button" onclick="addOptionField()" class="text-xs text-blue-600 hover:text-blue-800 font-bold bg-blue-50 px-2 py-1 rounded">+ Option</button></div>
                        <div id="options-container" class="space-y-2"></div>
                    </div>
                </form>
            </div>
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex flex-col sm:flex-row justify-between items-center gap-3 rounded-b-xl sticky bottom-0 z-10">
                <button type="button" onclick="deleteFromEditor()" class="w-full sm:w-auto text-red-500 hover:text-red-700 font-medium text-sm flex items-center justify-center px-3 py-2 rounded hover:bg-red-50 transition">
                    <i class="fas fa-trash-alt mr-2"></i> Supprimer
                </button>
                
                <div class="flex space-x-3 w-full sm:w-auto">
                    <button type="button" onclick="closeEditor()" class="flex-1 sm:flex-none px-4 py-2 bg-white border border-gray-300 text-gray-700 font-medium rounded-lg shadow-sm hover:bg-gray-50 transition">Annuler</button>
                    <button type="button" onclick="document.getElementById('editor-form').requestSubmit()" id="save-button" class="flex-1 sm:flex-none px-6 py-2 bg-blue-600 text-white font-medium rounded-lg shadow hover:bg-blue-700 transition flex items-center justify-center"><i class="fas fa-save mr-2"></i> Sauver</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL CONFIRMATION DÉCONNEXION -->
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

        // --- GESTION MODALE DÉCONNEXION ---
        function toggleLogoutModal() {
            const modal = document.getElementById('logout-modal');
            const container = modal.querySelector('.modal-container');
            const isOpen = !modal.classList.contains('opacity-0');

            if (isOpen) {
                // Fermer
                modal.classList.add('opacity-0');
                modal.classList.add('pointer-events-none');
                document.body.classList.remove('modal-active');
                container.classList.remove('scale-100');
                container.classList.add('scale-95');
            } else {
                // Ouvrir
                modal.classList.remove('opacity-0');
                modal.classList.remove('pointer-events-none');
                document.body.classList.add('modal-active');
                container.classList.remove('scale-95');
                container.classList.add('scale-100');
            }
        }

        function toggleFilters() {
            const p = document.getElementById('filter-panel');
            const a = document.getElementById('filter-arrow');
            p.classList.toggle('hidden');
            a.classList.toggle('rotate-180');
        }

        const API_URL = '../../api/questions.php'; 
        const PRESET_COLORS = ['bg-blue-600', 'bg-indigo-600', 'bg-purple-600', 'bg-pink-600', 'bg-red-600', 'bg-orange-600', 'bg-amber-500', 'bg-green-600', 'bg-teal-600', 'bg-slate-600'];
        
        let allQuestions = []; 
        let filteredQuestions = [];
        const currentFolderId = <?php echo $folderId ? $folderId : 'null'; ?>;

        document.addEventListener('DOMContentLoaded', () => {
            fetchQuestions();
            renderSwatches();
        });

        // ... [Reste du code JS pour la gestion des questions, identique au fichier original mais préservé pour la logique] ...
        // (Le code ci-dessous est celui qui gère les fetch, editor, etc. Il est inclus dans le fichier complet généré)
        
        async function secureFetch(url, options = {}) {
            const res = await fetch(url, options);
            const text = await res.text();
            try { return JSON.parse(text); } 
            catch (e) { 
                let cleanMsg = text.replace(/<style[^>]*>[\s\S]*?<\/style>/gi, '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
                if(cleanMsg.length > 300) cleanMsg = cleanMsg.substring(0, 300) + "...";
                throw new Error("Erreur Serveur : " + (cleanMsg || "Réponse invalide"));
            }
        }

        function updateCounts() {
            const counts = {};
            let orphanCount = 0;
            allQuestions.forEach(q => {
                if (q.test_ids && q.test_ids.length > 0) {
                    q.test_ids.forEach(tid => { counts[tid] = (counts[tid] || 0) + 1; });
                } else { orphanCount++; }
            });
            document.querySelectorAll('[id^="count-badge-"]').forEach(badge => {
                const id = badge.id.replace('count-badge-', '');
                badge.textContent = (id === 'orphan') ? orphanCount : (counts[id] || 0);
            });
            document.getElementById('total-count').textContent = allQuestions.length + " questions";
        }

        function applyFilters() {
            const checkedBoxes = document.querySelectorAll('.filter-checkbox:checked');
            const selectedIds = Array.from(checkedBoxes).map(cb => cb.value);
            if (selectedIds.length === 0) {
                filteredQuestions = allQuestions;
            } else {
                filteredQuestions = allQuestions.filter(q => {
                    const isOrphan = (!q.test_ids || q.test_ids.length === 0);
                    const wantOrphan = selectedIds.includes("-1");
                    if (wantOrphan && isOrphan) return true;
                    if (q.test_ids && q.test_ids.length > 0) return q.test_ids.some(tid => selectedIds.includes(tid.toString()));
                    return false;
                });
            }
            renderGrid();
        }

        function resetFilters() {
            document.querySelectorAll('.filter-checkbox').forEach(cb => cb.checked = false);
            applyFilters();
        }

        function renderSwatches() {
            const c = document.getElementById('color-swatch-container');
            c.innerHTML = '';
            PRESET_COLORS.forEach(col => {
                const s = document.createElement('div');
                s.className = `color-swatch ${col}`;
                s.onclick = () => { 
                    document.getElementById('color').value = col; 
                    document.querySelectorAll('.color-swatch').forEach(el => el.classList.remove('selected'));
                    s.classList.add('selected');
                };
                c.appendChild(s);
            });
        }

        async function fetchQuestions() {
            const grid = document.getElementById('questions-grid');
            grid.innerHTML = '<p class="col-span-full text-center p-8">Chargement...</p>';
            try {
                const url = `${API_URL}?mode=editor`;
                const data = await secureFetch(url);
                if(data.error) throw new Error(data.error);
                allQuestions = data;
                updateCounts();
                applyFilters(); 
            } catch(e) {
                grid.innerHTML = `<div class="col-span-full text-center text-red-500 bg-red-50 p-4 rounded border border-red-200">Erreur: ${e.message}</div>`;
            }
        }

        function renderGrid() {
            const grid = document.getElementById('questions-grid');
            const noRes = document.getElementById('no-results');
            grid.innerHTML = '';
            
            if(filteredQuestions.length === 0) {
                grid.classList.add('hidden'); noRes.classList.remove('hidden'); return;
            } else {
                grid.classList.remove('hidden'); noRes.classList.add('hidden');
            }
            
            filteredQuestions.forEach(q => {
                let folderBadges = '';
                if(q.test_ids && q.test_ids.length > 0) {
                     folderBadges = `<span class="px-2 py-0.5 rounded-full text-xs bg-blue-100 text-blue-700 mr-1 font-semibold flex items-center"><i class="fas fa-folder mr-1"></i>${q.test_ids.length}</span>`;
                }

                const html = `
                <div class="question-card bg-white rounded-xl overflow-hidden flex flex-col h-full relative group cursor-pointer" onclick="openEditor(${q.id})">
                    <div class="h-3 ${q.color||'bg-gray-500'} w-full"></div>
                    <div class="p-4 flex-grow">
                        <div class="flex justify-between mb-2">
                            <div class="flex items-center">
                                <span class="px-2 py-0.5 rounded-full text-xs bg-gray-100 mr-2 border border-slate-200 font-bold text-slate-600">${q.level}</span>
                                ${folderBadges}
                            </div>
                            ${q.is_active ? '<span class="w-2 h-2 bg-green-500 rounded-full"></span>' : '<span class="w-2 h-2 bg-gray-300 rounded-full"></span>'}
                        </div>
                        <h3 class="text-sm font-semibold mb-2 line-clamp-3 text-slate-700 leading-snug">${q.question || '<em class="text-gray-400">...</em>'}</h3>
                    </div>
                    <button onclick="event.stopPropagation(); deleteQuestion(${q.id})" class="absolute top-4 right-4 text-gray-300 hover:text-red-500 p-2 bg-white rounded-full shadow-sm opacity-0 group-hover:opacity-100 transition transform hover:scale-110">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>`;
                grid.insertAdjacentHTML('beforeend', html);
            });
        }

        function openEditor(id) {
            const form = document.getElementById('editor-form');
            form.reset();
            document.getElementById('options-container').innerHTML = '';
            document.getElementById('question-id-input').value = '';
            document.querySelectorAll('input[name="test_ids[]"]').forEach(cb => cb.checked = false);
            
            if (id) {
                const q = allQuestions.find(x => x.id === id);
                document.getElementById('editor-title').textContent = `Modifier #${id}`;
                document.getElementById('question-id-input').value = q.id;
                document.getElementById('level').value = q.level;
                document.getElementById('type').value = q.type;
                document.getElementById('question').value = q.question;
                document.getElementById('points').value = q.points;
                document.getElementById('image').value = q.image || '';
                document.getElementById('color').value = q.color;
                document.getElementById('is_active').checked = q.is_active;
                
                if (q.test_ids && Array.isArray(q.test_ids)) {
                    q.test_ids.forEach(tid => {
                        const cb = document.querySelector(`input[name="test_ids[]"][value="${tid}"]`);
                        if(cb) cb.checked = true;
                    });
                }
                
                if(q.options) q.options.forEach(o => addOptionField(o.text, o.isCorrect));
                document.querySelectorAll('.color-swatch').forEach(el => {
                    el.classList.toggle('selected', el.classList.contains(q.color));
                });
            } else {
                document.getElementById('editor-title').textContent = 'Nouvelle Question';
                const activeFilters = document.querySelectorAll('.filter-checkbox:checked');
                if(activeFilters.length === 1 && activeFilters[0].value !== '-1') {
                     const targetId = activeFilters[0].value;
                     const cb = document.querySelector(`input[name="test_ids[]"][value="${targetId}"]`);
                     if(cb) cb.checked = true;
                }
                addOptionField(); addOptionField();
                document.querySelectorAll('.color-swatch').forEach(el => el.classList.remove('selected'));
                document.querySelector('.color-swatch.bg-blue-600').classList.add('selected');
            }
            handleTypeChange();
            document.getElementById('full-editor-overlay').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeEditor() {
            document.getElementById('full-editor-overlay').classList.remove('active');
            document.body.style.overflow = '';
        }

        function deleteFromEditor() {
            const id = document.getElementById('question-id-input').value;
            if (!id) return;
            deleteQuestion(id);
        }

        async function deleteQuestion(id) {
            if (!confirm("Supprimer ?")) return;
            try {
                const json = await secureFetch(`${API_URL}?id=${id}`, { method: 'DELETE' });
                if (json.error) throw new Error(json.error);
                closeEditor(); fetchQuestions(); 
            } catch (e) { alert("Erreur: " + e.message); }
        }

        async function handleFormSubmit(e) {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = {};
            formData.forEach((value, key) => {
                if (key.endsWith('[]')) {
                    const cleanKey = key.slice(0, -2);
                    if (!data[cleanKey]) data[cleanKey] = [];
                    data[cleanKey].push(value);
                } else { data[key] = value; }
            });

            data.is_active = document.getElementById('is_active').checked;
            data.points = parseFloat(data.points);
            if (!data.secondary_image_url) data.secondary_image_url = '';
            data.options = [];
            document.querySelectorAll('.option-row').forEach(row => {
                const txt = row.querySelector('input[type="text"]').value;
                const cor = row.querySelector('input[type="checkbox"]').checked;
                data.options.push({ text: txt, isCorrect: cor });
            });

            const id = data.id;
            const method = id ? 'PUT' : 'POST';
            const url = id ? `${API_URL}?id=${id}` : API_URL;

            try {
                const json = await secureFetch(url, {
                    method: method,
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
                if(json.error) throw new Error(json.error);
                closeEditor(); fetchQuestions();
            } catch (e) { alert("Échec: " + e.message); }
        }

        function addOptionField(txt='', cor=false) {
            const div = document.createElement('div');
            div.className = 'option-row flex items-center gap-2 bg-gray-50 p-2 rounded border border-gray-200';
            div.innerHTML = `
                <input type="checkbox" class="w-5 h-5 text-blue-600 rounded" ${cor?'checked':''}>
                <input type="text" value="${txt}" class="flex-1 border rounded px-3 py-1.5 text-sm focus:ring-1 focus:ring-blue-500 outline-none w-full min-w-0" required placeholder="Réponse...">
                <button type="button" onclick="this.parentElement.remove()" class="text-gray-400 hover:text-red-500 px-2"><i class="fas fa-trash"></i></button>
            `;
            document.getElementById('options-container').appendChild(div);
        }

        function handleTypeChange() {
            const type = document.getElementById('type').value;
            const isImg = type === 'QCM_IMAGE';
            document.querySelectorAll('.option-row input[type="text"]').forEach(i => {
                i.placeholder = isImg ? 'URL Image' : 'Texte';
            });
        }
    </script>
</body>
</html>