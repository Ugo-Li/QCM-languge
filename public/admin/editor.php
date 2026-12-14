<?php
// public/admin/editor.php
// Gère l'affichage d'un DOSSIER SPÉCIFIQUE
session_start();

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: admin.php');
    exit;
}

require_once __DIR__ . '/../../src/QuestionModel.php';
$model = new QuestionModel();

// 1. Récupération du dossier courant
$folderId = isset($_GET['folder_id']) ? (int)$_GET['folder_id'] : null;
$contextName = isset($_GET['context']) ? htmlspecialchars($_GET['context']) : "Dossier Inconnu";

// Si aucun dossier n'est spécifié, on redirige vers la vue globale
if (!$folderId) {
    header('Location: toutelesquestions.php');
    exit;
}

// 2. Récupération des infos pour le formulaire
$allTests = $model->getAllTests(); // Pour les cases à cocher

// On essaie de retrouver la couleur du dossier courant pour le style
$currentFolderColor = 'bg-blue-600';
foreach($allTests as $t) {
    if($t['id'] == $folderId && isset($t['color'])) {
        $currentFolderColor = $t['color'];
        break;
    }
}
// Version "border" de la couleur pour le design
$borderColor = str_replace('bg-', 'border-', $currentFolderColor);
$textColor = str_replace('bg-', 'text-', $currentFolderColor);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $contextName; ?> - Édition</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f3f4f6; }
        .sidebar { background-color: #1e293b; color: #ffffff; }
        .nav-item:hover, .nav-item.active { background-color: #334155; border-left: 4px solid #3b82f6; }
        
        /* Style spécifique pour différencier du global */
        .folder-header { border-bottom: 4px solid; }
        
        .question-card { transition: all 0.2s ease; border: 1px solid #e2e8f0; }
        .question-card:hover { transform: translateY(-4px); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); border-color: #cbd5e1; }
        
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
        /* Mobile adjustment for modal */
        @media (max-width: 640px) {
            .edit-container { margin: 0; height: 100vh; max-height: 100vh; border-radius: 0; }
        }

        #full-editor-overlay.active .edit-container { transform: scale(1); }
        .color-swatch { width: 36px; height: 36px; border-radius: 50%; cursor: pointer; border: 3px solid transparent; transition: all 0.2s; }
        .color-swatch:hover { transform: scale(1.1); }
        .color-swatch.selected { border-color: #1e293b; box-shadow: 0 0 0 2px #cbd5e1; }
        .folder-checkbox:checked + div { background-color: #eff6ff; border-color: #3b82f6; color: #1e40af; }
        
        /* Logout Modal */
        .modal { transition: opacity 0.25s ease; }
        body.modal-active { overflow-x: hidden; overflow-y: visible !important; }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-gray-100">

    <!-- OVERLAY MOBILE -->
    <div id="mobile-overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden transition-opacity opacity-0"></div>

    <!-- SIDEBAR (Mobile & Desktop) -->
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
            <a href="stats.php" class="nav-item flex items-center px-6 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fas fa-chart-pie w-6"></i> <span class="font-medium">Stats</span>
            </a>
            <a href="uploader.php" class="nav-item flex items-center px-6 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fas fa-images w-6"></i> <span class="font-medium">Media</span>
            </a>
        </nav>
        <div class="p-4 border-t border-slate-700">
            <button onclick="toggleLogoutModal()" class="flex items-center justify-center w-full bg-red-600 hover:bg-red-700 text-white py-2 px-4 rounded shadow transition duration-150 text-sm font-medium">
                <i class="fas fa-sign-out-alt mr-2"></i> Déconnexion
            </button>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="flex-1 flex flex-col overflow-hidden relative w-full">
        <header class="bg-white shadow-sm h-16 flex items-center justify-between px-4 sm:px-6 z-10 folder-header <?php echo $borderColor; ?>">
            <div class="flex items-center">
                 <!-- Bouton Burger Mobile -->
                 <button onclick="toggleSidebar()" class="md:hidden text-slate-500 hover:text-blue-600 focus:outline-none mr-4">
                    <i class="fas fa-bars text-2xl"></i>
                </button>
                <div class="hidden md:flex items-center text-slate-500 text-sm">
                    <i class="fas fa-folder-open mr-2 <?php echo $textColor; ?>"></i> / Édition Dossier / <strong class="ml-1 <?php echo $textColor; ?>"><?php echo $contextName; ?></strong>
                </div>
                <div class="md:hidden text-sm font-bold <?php echo $textColor; ?> truncate max-w-[150px]">
                    <?php echo $contextName; ?>
                </div>
            </div>
            <div class="flex items-center space-x-4">
                <span class="<?php echo str_replace('bg-', 'bg-', $currentFolderColor); ?>/10 <?php echo $textColor; ?> py-1 px-3 rounded-full text-xs font-bold border border-current">Mode Dossier</span>
                <button onclick="toggleLogoutModal()" class="md:hidden text-slate-400 hover:text-red-500 transition-colors">
                    <i class="fas fa-sign-out-alt text-xl"></i>
                </button>
            </div>
        </header>

        <main id="main-content" class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-4 sm:p-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <div>
                    <div class="flex items-center">
                        <a href="home.php" class="mr-3 text-gray-400 hover:text-blue-600 transition bg-white p-2 rounded-full shadow-sm"><i class="fas fa-arrow-left text-lg"></i></a>
                        <div>
                            <p class="hidden sm:block text-xs text-gray-400 font-bold uppercase tracking-wider">Dossier en cours</p>
                            <div class="flex items-center flex-wrap">
                                <h2 class="text-2xl sm:text-3xl font-bold text-slate-800 mr-2"><?php echo $contextName; ?></h2>
                                <span id="folder-count" class="text-xs font-bold text-slate-500 bg-slate-100 px-2 py-1 rounded-full border border-slate-200 whitespace-nowrap">0 questions</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="w-full sm:w-auto">
                    <button onclick="openEditor(null)" class="w-full sm:w-auto <?php echo $currentFolderColor; ?> hover:opacity-90 text-white font-medium py-3 px-6 rounded-xl shadow-lg transition duration-150 flex items-center justify-center transform hover:-translate-y-1">
                        <i class="fas fa-plus mr-2"></i> Ajouter
                    </button>
                </div>
            </div>

            <div id="questions-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6 pb-10">
                <p class="col-span-full text-center text-gray-500 p-8">Chargement des questions du dossier...</p>
            </div>
        </main>
    </div>

    <!-- MODAL D'ÉDITION -->
    <div id="full-editor-overlay">
        <div class="edit-container flex flex-col">
            <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-white rounded-t-xl sticky top-0 z-10">
                <h2 id="editor-title" class="text-lg font-bold text-slate-800">Question</h2>
                <button onclick="closeEditor()" class="text-gray-400 hover:text-gray-600 transition p-2"><i class="fas fa-times text-xl"></i></button>
            </div>
            
            <div class="p-6 overflow-y-auto custom-scrollbar flex-1">
                <form id="editor-form" onsubmit="handleFormSubmit(event)" class="space-y-6">
                    <input type="hidden" id="question-id-input" name="id">
                    
                    <!-- SÉLECTEUR DE DOSSIERS -->
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200">
                        <label class="block text-sm font-bold text-slate-700 mb-3"><i class="fas fa-folder-tree mr-2 text-blue-500"></i>Dossiers :</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 max-h-32 overflow-y-auto pr-2 custom-scrollbar">
                            <?php foreach($allTests as $test): ?>
                            <label class="cursor-pointer relative group">
                                <input type="checkbox" name="test_ids[]" value="<?php echo $test['id']; ?>" class="folder-checkbox sr-only">
                                <div class="bg-white border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-600 group-hover:border-blue-300 transition flex items-center shadow-sm">
                                    <div class="w-4 h-4 rounded border border-slate-300 mr-2 flex items-center justify-center check-indicator transition-colors">
                                        <i class="fas fa-check text-[10px] text-white opacity-0"></i>
                                    </div>
                                    <span class="truncate font-medium"><?php echo htmlspecialchars($test['name']); ?></span>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <style>
                            .folder-checkbox:checked + div { background-color: #eff6ff; border-color: #3b82f6; color: #1e40af; }
                            .folder-checkbox:checked + div .check-indicator { background-color: #3b82f6; border-color: #3b82f6; }
                            .folder-checkbox:checked + div .check-indicator i { opacity: 1; }
                        </style>
                    </div>
                    <!-- ... (reste du formulaire identique à avant) ... -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Niveau</label>
                            <select id="level" name="level" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 py-2">
                                <option value="A1">A1 (Débutant)</option><option value="A2">A2 (Intermédiaire)</option><option value="B1">B1 (Seuil)</option><option value="B2">B2 (Avancé)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Type</label>
                            <select id="type" name="type" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 py-2" onchange="handleTypeChange()">
                                <option value="QCM_SIMPLE">QCM Texte</option><option value="QCM_MULTIPLE">Choix Multiples</option><option value="QCM_AUDIO">Audio</option><option value="QCM_IMAGE">Image</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Énoncé</label>
                        <textarea id="question" name="question" rows="3" required class="w-full border-gray-300 rounded-lg shadow-sm p-3 focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Question..."></textarea>
                    </div>
                    
                    <div class="bg-slate-50 p-4 rounded-lg border border-slate-200">
                        <label class="block text-sm font-bold text-slate-700 mb-2"><i class="fas fa-photo-video mr-2 text-purple-500"></i>Média</label>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="text" id="image" name="image" class="flex-1 border-gray-300 rounded-lg text-sm px-3 py-2" placeholder="Chemin (ex: images/chat.jpg)">
                            <a href="uploader.php" target="_blank" class="bg-white hover:bg-gray-50 text-slate-700 px-4 py-2 rounded-lg border shadow-sm text-sm font-medium flex items-center justify-center"><i class="fas fa-upload mr-2"></i> Galerie</a>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-4 items-end">
                        <div><label class="block text-sm font-semibold mb-1">Points</label><input type="number" id="points" name="points" value="1" step="0.5" class="w-full border-gray-300 rounded-lg shadow-sm py-2 px-3"></div>
                        <div class="pb-2">
                            <label class="inline-flex items-center cursor-pointer p-2 hover:bg-gray-100 rounded-lg w-full transition">
                                <input type="checkbox" id="is_active" name="is_active" class="sr-only peer" checked>
                                <div class="relative w-11 h-6 bg-gray-200 peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 peer-checked:bg-green-500 transition-colors"></div>
                                <span class="ms-3 text-sm font-medium text-gray-700">Visible</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold mb-2">Couleur Quiz</label>
                        <input type="hidden" id="color" name="color" value="bg-blue-600">
                        <div id="color-swatch-container" class="flex gap-2 py-1 flex-wrap"></div>
                    </div>
                    
                    <div>
                        <div class="flex justify-between items-center mb-2 border-b pb-2">
                            <h3 class="text-md font-bold text-slate-800">Réponses</h3>
                            <button type="button" onclick="addOptionField()" class="text-xs bg-blue-50 text-blue-600 hover:bg-blue-100 px-3 py-1 rounded-full font-bold transition">+ Option</button>
                        </div>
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
                    <button type="button" onclick="document.getElementById('editor-form').requestSubmit()" id="save-button" class="flex-1 sm:flex-none <?php echo $currentFolderColor; ?> hover:opacity-90 text-white font-medium px-6 py-2 rounded-lg shadow transition flex items-center justify-center"><i class="fas fa-save mr-2"></i> Sauver</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL LOGOUT (NOUVEAU) -->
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
        // --- SIDEBAR MOBILE ---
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
                modal.classList.add('opacity-0'); modal.classList.add('pointer-events-none');
                document.body.classList.remove('modal-active');
                container.classList.remove('scale-100'); container.classList.add('scale-95');
            } else {
                modal.classList.remove('opacity-0'); modal.classList.remove('pointer-events-none');
                document.body.classList.add('modal-active');
                container.classList.remove('scale-95'); container.classList.add('scale-100');
            }
        }

        const API_URL = '../../api/questions.php'; 
        const PRESET_COLORS = ['bg-blue-600', 'bg-indigo-600', 'bg-purple-600', 'bg-pink-600', 'bg-red-600', 'bg-orange-600', 'bg-amber-500', 'bg-green-600', 'bg-teal-600', 'bg-slate-600'];
        let questions = [];
        const currentFolderId = <?php echo $folderId ? $folderId : 'null'; ?>;

        document.addEventListener('DOMContentLoaded', () => {
            fetchQuestions();
            renderSwatches();
        });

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
            grid.innerHTML = '<div class="col-span-full flex justify-center py-12"><i class="fas fa-spinner fa-spin text-3xl text-blue-300"></i></div>';
            try {
                const url = `${API_URL}?mode=editor&test_id=${currentFolderId}`;
                const data = await secureFetch(url);
                if(data.error) throw new Error(data.error);
                questions = data;
                renderGrid();
            } catch(e) {
                grid.innerHTML = `<p class="col-span-full text-center text-red-500 bg-red-50 p-4 rounded-lg border border-red-100">${e.message}</p>`;
            }
        }

        function renderGrid() {
            const grid = document.getElementById('questions-grid');
            const countBadge = document.getElementById('folder-count');
            if(countBadge) countBadge.textContent = questions.length + " questions";

            grid.innerHTML = '';
            if(questions.length === 0) return grid.innerHTML = `
                <div class="col-span-full text-center py-12 flex flex-col items-center">
                    <div class="bg-gray-100 rounded-full p-4 mb-3 text-gray-400"><i class="fas fa-folder-open text-3xl"></i></div>
                    <p class="text-gray-500 font-medium">Dossier vide.</p>
                    <button onclick="openEditor(null)" class="mt-4 text-blue-600 hover:text-blue-800 font-bold text-sm">Créer une question</button>
                </div>`;
            
            questions.forEach(q => {
                let otherBadges = '';
                if(q.test_ids && q.test_ids.length > 1) {
                     const otherCount = q.test_ids.length - 1;
                     if(otherCount > 0) otherBadges = `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-700 ml-2">+${otherCount}</span>`;
                }

                const html = `
                <div class="question-card bg-white rounded-xl overflow-hidden flex flex-col h-full relative group cursor-pointer" onclick="openEditor(${q.id})">
                    <div class="h-2 ${q.color||'bg-gray-500'} w-full"></div>
                    <div class="p-4 flex-grow">
                        <div class="flex justify-between items-start mb-2">
                            <div class="flex items-center flex-wrap gap-y-1">
                                <span class="px-2 py-0.5 rounded text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">${q.level}</span>
                                ${otherBadges}
                            </div>
                            ${q.is_active ? '<i class="fas fa-eye text-green-500 text-xs"></i>' : '<i class="fas fa-eye-slash text-gray-300 text-xs"></i>'}
                        </div>
                        <h3 class="text-sm font-semibold mb-2 line-clamp-3 text-slate-700 leading-snug">${q.question || '<em class="text-gray-400">...</em>'}</h3>
                    </div>
                    <div class="px-4 py-2 bg-gray-50 border-t border-gray-100 flex justify-between items-center text-xs text-gray-400">
                        <span>${q.type.replace('QCM_', '')}</span>
                        <span>${q.points} pts</span>
                    </div>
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
                const q = questions.find(x => x.id === id);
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
                
                document.querySelectorAll('.color-swatch').forEach(el => el.classList.remove('selected'));
                const activeSwatch = document.querySelector(`.color-swatch.${q.color}`);
                if(activeSwatch) activeSwatch.classList.add('selected');

            } else {
                document.getElementById('editor-title').textContent = 'Nouvelle Question';
                if(currentFolderId) {
                    const cb = document.querySelector(`input[name="test_ids[]"][value="${currentFolderId}"]`);
                    if(cb) cb.checked = true;
                    const nextNum = questions.length + 1;
                    document.getElementById('question').value = "Question " + nextNum;
                }
                addOptionField(); addOptionField();
                document.querySelectorAll('.color-swatch').forEach(el => el.classList.remove('selected'));
                document.querySelector('.color-swatch.bg-blue-600').classList.add('selected');
            }
            handleTypeChange();
            document.getElementById('full-editor-overlay').classList.add('active');
            document.body.style.overflow = 'hidden'; // Prevent background scroll
        }

        function closeEditor() {
            document.getElementById('full-editor-overlay').classList.remove('active');
            document.body.style.overflow = '';
        }

        function deleteFromEditor() {
            const id = document.getElementById('question-id-input').value;
            if (!id) return;
            if (!confirm("Supprimer ?")) return;
            secureFetch(`${API_URL}?id=${id}`, { method: 'DELETE' })
                .then(d => { if(d.error) throw new Error(d.error); closeEditor(); fetchQuestions(); })
                .catch(e => alert(e.message));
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
            } catch (e) { alert("Erreur : " + e.message); }
        }

        function addOptionField(txt='', cor=false) {
            const div = document.createElement('div');
            div.className = 'option-row flex items-center gap-2 bg-white p-2 rounded border border-gray-200 shadow-sm';
            div.innerHTML = `
                <input type="checkbox" class="w-5 h-5 text-blue-600 rounded" ${cor?'checked':''}>
                <input type="text" value="${txt}" class="flex-1 border-0 bg-transparent text-sm focus:ring-0 placeholder-gray-400 font-medium text-slate-700 w-full min-w-0" required placeholder="Réponse...">
                <button type="button" onclick="this.parentElement.remove()" class="text-gray-300 hover:text-red-500 px-2"><i class="fas fa-trash"></i></button>
            `;
            document.getElementById('options-container').appendChild(div);
        }

        function handleTypeChange() {
            const type = document.getElementById('type').value;
            const isImg = type === 'QCM_IMAGE';
            document.querySelectorAll('.option-row input[type="text"]').forEach(i => {
                i.placeholder = isImg ? 'URL Image' : 'Texte Réponse';
            });
        }
    </script>
</body>
</html>