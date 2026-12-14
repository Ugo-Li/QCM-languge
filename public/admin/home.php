<?php
// public/admin/home.php
session_start();

// Vérification de sécurité
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: admin.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - QCM Langues</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f3f4f6; }
        .sidebar { background-color: #1e293b; color: #ffffff; }
        .nav-item:hover, .nav-item.active { background-color: #334155; border-left: 4px solid #3b82f6; }
        .folder-card { transition: all 0.2s ease; display: block; }
        .folder-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .folder-tab { width: 40%; height: 12px; border-radius: 8px 8px 0 0; margin-bottom: -1px; }
        /* Classes utilitaires pour les modales */
        .modal { transition: opacity 0.25s ease; }
        body.modal-active { overflow-x: hidden; overflow-y: visible !important; }
    </style>
</head>
<body class="flex h-screen overflow-hidden bg-gray-100">

    <!-- OVERLAY MOBILE -->
    <div id="mobile-overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden transition-opacity opacity-0"></div>

    <!-- SIDEBAR (Mobile & Desktop) -->
    <aside id="sidebar" class="sidebar fixed inset-y-0 left-0 z-50 w-64 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out md:static md:flex flex-col flex-shrink-0 shadow-xl md:shadow-none">
        <div class="h-16 flex items-center justify-center border-b border-slate-700 bg-slate-900 md:bg-transparent">
            <h1 class="text-xl font-bold tracking-wider uppercase">KA <span class="text-blue-400">Formation</span></h1>
            <button onclick="toggleSidebar()" class="md:hidden absolute right-4 text-gray-400 hover:text-white">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <nav class="flex-1 overflow-y-auto py-4">
            <a href="home.php" class="nav-item active flex items-center px-6 py-3 text-gray-100 bg-slate-700 border-l-4 border-blue-500 transition-colors duration-200">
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
            <!-- MODIFICATION : Appel de toggleLogoutModal() au lieu du lien direct -->
            <button onclick="toggleLogoutModal()" class="flex items-center justify-center w-full bg-red-600 hover:bg-red-700 text-white py-2 px-4 rounded shadow text-sm font-medium transition-colors">
                <i class="fas fa-sign-out-alt mr-2"></i> Déconnexion
            </button>
        </div>
    </aside>

    <!-- CONTENT -->
    <div class="flex-1 flex flex-col overflow-hidden relative w-full">
        <!-- HEADER -->
        <header class="bg-white shadow-sm h-16 flex items-center justify-between px-4 sm:px-6 z-10">
            <div class="flex items-center">
                <!-- Bouton Burger Mobile -->
                <button onclick="toggleSidebar()" class="md:hidden text-slate-500 hover:text-blue-600 focus:outline-none mr-4">
                    <i class="fas fa-bars text-2xl"></i>
                </button>
                
                <div class="hidden md:flex items-center text-slate-500 text-sm">
                    <i class="fas fa-home mr-2"></i> / Administration / Accueil
                </div>
                <h2 class="md:hidden text-lg font-bold text-slate-700">Accueil</h2>
            </div>
            
            <div class="flex items-center space-x-3">
                <span class="bg-blue-100 text-blue-800 py-1 px-3 rounded-full text-xs font-bold hidden sm:inline-block">Admin</span>
                <!-- MODIFICATION : Bouton Mobile aussi -->
                <button onclick="toggleLogoutModal()" class="md:hidden text-slate-400 hover:text-red-500 transition-colors">
                    <i class="fas fa-sign-out-alt text-xl"></i>
                </button>
            </div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-4 sm:p-8">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4 pl-1 border-l-4 border-blue-500">
                <h3 class="text-lg font-bold text-slate-700 leading-none">&nbsp;Mes Tests / Dossiers</h3>
                <button onclick="toggleCreateModal()" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold py-3 sm:py-2 px-4 rounded shadow flex justify-center items-center transition-colors">
                    <i class="fas fa-plus mr-2"></i> Créer un Dossier
                </button>
            </div>

            <!-- Grille des tests -->
            <div id="tests-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <div class="col-span-full text-center py-10 text-gray-400">Chargement...</div>
            </div>
        </main>
    </div>

    <!-- MODAL 1 : CRÉATION DE DOSSIER -->
    <div id="create-modal" class="modal opacity-0 pointer-events-none fixed w-full h-full top-0 left-0 flex items-center justify-center z-50 px-4">
        <div class="modal-overlay absolute w-full h-full bg-gray-900 opacity-50" onclick="toggleCreateModal()"></div>
        <div class="modal-container bg-white w-full max-w-md mx-auto rounded shadow-lg z-50 overflow-y-auto transform transition-all scale-95">
            <div class="modal-content py-4 text-left px-6">
                <div class="flex justify-between items-center pb-3">
                    <p class="text-2xl font-bold text-slate-700">Nouveau Dossier</p>
                    <div class="cursor-pointer z-50 p-2 text-gray-500 hover:text-gray-700" onclick="toggleCreateModal()">
                        <i class="fas fa-times text-xl"></i>
                    </div>
                </div>
                <form id="create-test-form" class="space-y-4 mt-4" onsubmit="event.preventDefault(); submitCreateTest();">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Nom</label>
                        <input class="shadow appearance-none border rounded w-full py-3 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500" id="test-name" type="text" placeholder="Nom du dossier (ex: Grammaire)" required>
                    </div>
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Couleur</label>
                        <div class="flex flex-wrap gap-3">
                            <div onclick="selectColor('bg-blue-500')" class="color-option cursor-pointer w-8 h-8 rounded-full bg-blue-500 ring-2 ring-blue-500 border-2 border-white shadow"></div>
                            <div onclick="selectColor('bg-indigo-500')" class="color-option cursor-pointer w-8 h-8 rounded-full bg-indigo-500 border-2 border-white shadow"></div>
                            <div onclick="selectColor('bg-purple-500')" class="color-option cursor-pointer w-8 h-8 rounded-full bg-purple-500 border-2 border-white shadow"></div>
                            <div onclick="selectColor('bg-green-500')" class="color-option cursor-pointer w-8 h-8 rounded-full bg-green-500 border-2 border-white shadow"></div>
                            <div onclick="selectColor('bg-red-500')" class="color-option cursor-pointer w-8 h-8 rounded-full bg-red-500 border-2 border-white shadow"></div>
                            <div onclick="selectColor('bg-amber-500')" class="color-option cursor-pointer w-8 h-8 rounded-full bg-amber-500 border-2 border-white shadow"></div>
                        </div>
                        <input type="hidden" id="test-color" value="bg-blue-500">
                    </div>
                    <div class="flex justify-end pt-6 space-x-3">
                        <button type="button" onclick="toggleCreateModal()" class="px-4 py-2 bg-gray-200 text-gray-600 rounded-lg hover:bg-gray-300">Annuler</button>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 shadow">Créer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 2 : CONFIRMATION DÉCONNEXION (NOUVEAU) -->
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
        const API_TESTS_URL = '../../api/tests.php';
        let selectedColor = 'bg-blue-500';

        // --- GESTION SIDEBAR MOBILE ---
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

        // --- GESTION MODALES (Refactorisée pour gérer plusieurs modales) ---
        function toggleModalCommon(modalId) {
            const modal = document.getElementById(modalId);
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

        function toggleCreateModal() { toggleModalCommon('create-modal'); }
        function toggleLogoutModal() { toggleModalCommon('logout-modal'); }

        // --- RESTE DU JS ---
        function selectColor(c) {
            selectedColor = c;
            document.getElementById('test-color').value = c;
            document.querySelectorAll('.color-option').forEach(el => {
                el.classList.remove('ring-2');
                el.style.borderColor = el.classList.contains(c) ? '#333' : 'white';
            });
        }

        async function handleResponse(response) {
            const text = await response.text();
            try {
                const json = JSON.parse(text);
                if (json.error) throw new Error(json.error);
                return json;
            } catch (e) {
                console.error("Réponse brute serveur :", text);
                throw new Error("Erreur Serveur : " + text.substring(0, 100) + "..."); 
            }
        }

        function openQuiz(e, id) {
            e.preventDefault(); e.stopPropagation();
            window.open(`../quiz.html?test_id=${id}`, '_blank');
        }

        async function loadTests() {
            const grid = document.getElementById('tests-grid');
            try {
                const res = await fetch(API_TESTS_URL);
                const data = await handleResponse(res);
                
                grid.innerHTML = '';
                if (data.length === 0) {
                    grid.innerHTML = '<div class="col-span-full text-center text-gray-400 py-10">Aucun dossier. Créez-en un !</div>';
                }
                
                data.forEach(t => {
                    const c = t.color || 'bg-blue-500';
                    const link = `editor.php?folder_id=${t.id}&context=${encodeURIComponent(t.name)}`;
                    
                    grid.insertAdjacentHTML('beforeend', `
                    <a href="${link}" class="folder-card relative pt-3 group block">
                        <div class="folder-tab ${c} opacity-80 ml-0 group-hover:opacity-100 transition-opacity"></div>
                        <div class="bg-white rounded-r-lg rounded-bl-lg p-6 shadow-sm border border-gray-100 relative z-10 h-40 flex flex-col justify-between border-t-4 ${c.replace('bg-', 'border-t-')}">
                            <div class="flex justify-between items-start">
                                <div class="bg-gray-50 p-2 rounded text-gray-400"><i class="fas fa-folder-open text-2xl ${c.replace('bg-', 'text-')}"></i></div>
                                <div class="flex space-x-1">
                                    <button onclick="openQuiz(event, ${t.id})" class="bg-green-50 text-green-600 hover:bg-green-100 hover:text-green-700 transition p-2 rounded-full shadow-sm border border-green-100" title="Lancer l'examen">
                                        <i class="fas fa-play"></i>
                                    </button>
                                    <button onclick="deleteTest(event, ${t.id})" class="text-gray-300 hover:text-red-500 transition p-2 rounded-full hover:bg-red-50" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <h4 class="text-xl font-bold text-slate-800 group-hover:text-blue-600 truncate" title="${t.name}">${t.name}</h4>
                                <p class="text-sm text-gray-400 mt-1">${t.count || 0} Questions</p>
                            </div>
                        </div>
                    </a>`);
                });
                
                // Carte d'ajout (Nouveau Dossier) qui ouvre la modale de création
                grid.insertAdjacentHTML('beforeend', `
                <div class="folder-card cursor-pointer relative pt-3 opacity-50 hover:opacity-100" onclick="toggleCreateModal()">
                    <div class="folder-tab bg-gray-300 ml-0"></div>
                    <div class="bg-gray-50 rounded-r-lg rounded-bl-lg p-6 shadow-none border-2 border-dashed border-gray-300 h-40 flex flex-col justify-center items-center text-gray-400">
                        <i class="fas fa-plus text-3xl mb-2"></i>
                        <span class="text-sm font-medium">Nouveau</span>
                    </div>
                </div>`);
                
            } catch (e) { grid.innerHTML = `<div class="col-span-full bg-red-100 text-red-700 p-4 rounded border-l-4 border-red-500"><strong>Erreur :</strong> ${e.message}</div>`; }
        }

        async function submitCreateTest() {
            const n = document.getElementById('test-name').value;
            const c = document.getElementById('test-color').value;
            if(!n.trim()) return alert('Le nom est requis');
            
            try {
                const res = await fetch(API_TESTS_URL, { 
                    method: 'POST', 
                    headers:{'Content-Type':'application/json'}, 
                    body:JSON.stringify({name:n, color:c}) 
                });
                const data = await handleResponse(res);
                if(data.success) { 
                    toggleCreateModal(); 
                    document.getElementById('test-name').value=''; 
                    loadTests(); 
                }
            } catch(e) { alert(e.message); }
        }

        async function deleteTest(e, id) {
            e.preventDefault(); e.stopPropagation();
            if(!confirm("Supprimer ce dossier et toutes ses questions ?")) return;
            try { 
                const res = await fetch(`${API_TESTS_URL}?id=${id}`, {method:'DELETE'}); 
                const data = await handleResponse(res);
                if(data.success) loadTests(); 
            } catch(e) { alert(e.message); }
        }

        document.addEventListener('DOMContentLoaded', () => { loadTests(); selectColor('bg-blue-500'); });
    </script>
</body>
</html>