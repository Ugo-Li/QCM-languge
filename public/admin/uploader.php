<?php
// uploader.php
session_start();

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: admin.php');
    exit;
}

$message = '';
$messageType = 'info';
$newFilePath = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!isset($_FILES['media_file'])) throw new Exception("Aucun fichier reçu.");
        if ($_FILES['media_file']['error'] !== UPLOAD_ERR_OK) throw new Exception("Erreur upload PHP code: " . $_FILES['media_file']['error']);
        
        $file = $_FILES['media_file'];
        $fileType = mime_content_type($file['tmp_name']);

        $allowedAudio = array('audio/mpeg', 'audio/mp3');
        $allowedImage = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
        $allowedVideo = array('video/mp4', 'video/webm'); 

        $targetDir = '';
        $relativePath = '';

        if (in_array($fileType, $allowedAudio)) {
            $targetDir = __DIR__ . '/../../audio/';
            $relativePath = 'audio/';
        } elseif (in_array($fileType, $allowedImage)) {
            $targetDir = __DIR__ . '/../../images/';
            $relativePath = 'images/';
        } elseif (in_array($fileType, $allowedVideo)) {
            $targetDir = __DIR__ . '/../../videos/';
            $relativePath = 'videos/';
        } else {
            throw new Exception("Format non supporté ($fileType).");
        }

        if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

        $safeFileName = preg_replace("/[^a-zA-Z0-9-_\.]/", "", basename($file['name']));
        $newFileName = uniqid() . '-' . $safeFileName;
        $targetPath = $targetDir . $newFileName;

        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            $messageType = 'success';
            $newFilePath = $relativePath . $newFileName;
            $message = 'Fichier envoyé avec succès !';
        } else {
            throw new Exception("Erreur lors de l'écriture du fichier.");
        }

    } catch (Exception $e) {
        $messageType = 'error';
        $message = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Médiathèque - QCM Langues</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f3f4f6; }
        .sidebar { background-color: #1e293b; color: #ffffff; }
        .nav-item:hover, .nav-item.active { background-color: #334155; border-left: 4px solid #3b82f6; }
        .dashed-border { background-image: url("data:image/svg+xml,%3csvg width='100%25' height='100%25' xmlns='http://www.w3.org/2000/svg'%3e%3crect width='100%25' height='100%25' fill='none' rx='16' ry='16' stroke='%23CBD5E1FF' stroke-width='2' stroke-dasharray='12%2c 12' stroke-dashoffset='0' stroke-linecap='square'/%3e%3c/svg%3e"); }
        /* Modal */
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
            <a href="stats.php" class="nav-item flex items-center px-6 py-3 text-gray-300 hover:text-white transition-colors duration-200">
                <i class="fas fa-chart-pie w-6"></i> <span class="font-medium">Stats</span>
            </a>
            <a href="uploader.php" class="nav-item active flex items-center px-6 py-3 text-gray-100 bg-slate-700 border-l-4 border-blue-500 transition-colors duration-200">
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
                    <i class="fas fa-images mr-2"></i> / Administration / Médiathèque
                </div>
                <h2 class="md:hidden text-lg font-bold text-slate-700">Médiathèque</h2>
            </div>
            <div class="flex items-center space-x-4">
                <span class="bg-blue-100 text-blue-800 py-1 px-3 rounded-full text-xs font-bold hidden sm:inline-block">Admin</span>
                <button onclick="toggleLogoutModal()" class="md:hidden text-slate-400 hover:text-red-500 transition-colors">
                    <i class="fas fa-sign-out-alt text-xl"></i>
                </button>
            </div>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-4 sm:p-6">
            <div class="max-w-3xl mx-auto">
                <div class="text-center mb-6 sm:mb-8">
                    <h2 class="text-xl sm:text-2xl font-bold text-slate-800">Ajouter un Média</h2>
                    <p class="text-slate-500 mt-2 text-sm">Importez des images, sons ou vidéos.</p>
                </div>

                <?php if ($message): ?>
                    <div class="mb-6 p-4 rounded-lg flex items-center <?php echo $messageType === 'success' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-red-100 text-red-700 border border-red-200'; ?>">
                        <i class="<?php echo $messageType === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-circle'; ?> mr-3 text-xl"></i>
                        <span class="text-sm"><?php echo htmlspecialchars($message); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($newFilePath): ?>
                    <div class="bg-white p-6 rounded-xl shadow-sm border border-blue-100 mb-8 text-center animate-fade-in">
                        <p class="text-sm font-bold text-slate-600 mb-3">Fichier disponible ! Copiez ce lien :</p>
                        <div class="flex flex-col sm:flex-row items-center justify-center space-y-2 sm:space-y-0 sm:space-x-2">
                            <code id="copy-path-text" class="bg-slate-100 text-blue-600 px-4 py-2 rounded border border-slate-200 font-mono text-sm select-all w-full sm:w-auto break-all"><?php echo htmlspecialchars($newFilePath); ?></code>
                            <button onclick="copyToClipboard()" id="copy-btn" class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow transition flex items-center justify-center">
                                <i class="fas fa-copy mr-2"></i> Copier
                            </button>
                        </div>
                        <div class="mt-4">
                            <?php if(strpos($newFilePath, 'images/') !== false): ?>
                                <img src="../../<?php echo $newFilePath; ?>" class="h-32 mx-auto object-contain rounded border bg-gray-50">
                            <?php elseif(strpos($newFilePath, 'audio/') !== false): ?>
                                <audio controls src="../../<?php echo $newFilePath; ?>" class="mx-auto mt-2 w-full"></audio>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="bg-white p-6 sm:p-8 rounded-2xl shadow-lg border border-gray-100">
                    <div class="dashed-border rounded-2xl p-6 sm:p-10 text-center hover:bg-slate-50 transition relative cursor-pointer group">
                        <input type="file" id="media_file" name="media_file" required class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" onchange="updateFileName(this)">
                        <div class="flex flex-col items-center justify-center space-y-3">
                            <div class="h-12 w-12 sm:h-16 sm:w-16 bg-blue-50 text-blue-500 rounded-full flex items-center justify-center mb-2 group-hover:scale-110 transition"><i class="fas fa-cloud-upload-alt text-2xl sm:text-3xl"></i></div>
                            <h3 class="text-base sm:text-lg font-medium text-slate-800">Glissez ou cliquez</h3>
                            <p class="text-xs sm:text-sm text-slate-400">MP3, JPG, PNG (Max 50 Mo)</p>
                            <p id="file-name-display" class="text-blue-600 font-semibold mt-2 hidden text-sm break-all"></p>
                        </div>
                    </div>
                    <div class="mt-6">
                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-xl shadow-md transition flex justify-center items-center"><i class="fas fa-paper-plane mr-2"></i> Envoyer</button>
                    </div>
                </form>
            </div>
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
        function updateFileName(input) { const d = document.getElementById('file-name-display'); if (input.files && input.files.length > 0) { d.textContent = input.files[0].name; d.classList.remove('hidden'); } else { d.classList.add('hidden'); } }
        function copyToClipboard() { navigator.clipboard.writeText(document.getElementById('copy-path-text').innerText).then(() => { const b = document.getElementById('copy-btn'); const h = b.innerHTML; b.innerHTML = '<i class=\"fas fa-check mr-2\"></i> Copié !'; b.classList.replace('bg-blue-600', 'bg-green-600'); setTimeout(() => { b.innerHTML = h; b.classList.replace('bg-green-600', 'bg-blue-600'); }, 2000); }); }
    </script>
</body>
</html>