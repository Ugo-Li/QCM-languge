<?php
// public/admin/admin.php
session_start();
require_once __DIR__ . '/../../src/DB.php';

// Redirection si déjà connecté
if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) { 
    header('Location: home.php'); 
    exit; 
}

$error = '';
$success = '';

// TRAITEMENT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = DB::getInstance();
    
    // --- 1. LOGIN (Email + Mot de passe) ---
    if (isset($_POST['action']) && $_POST['action'] === 'login') {
        $email = $_POST['email'];
        $password = $_POST['password'];

        // Recherche de l'admin
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
        $stmt->execute(array($email));
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['is_admin'] = true;
            $_SESSION['admin_email'] = $admin['email'];
            header('Location: home.php');
            exit;
        } else {
            $error = 'Identifiants incorrects.';
            sleep(1); // Sécurité anti brute-force
        }
    }

    // --- 2. MOT DE PASSE OUBLIÉ (Processus Réaliste) ---
    if (isset($_POST['action']) && $_POST['action'] === 'forgot') {
        $email = $_POST['email'];
        
        // Anti-spam (1 demande par minute)
        if (isset($_SESSION['last_reset_time']) && (time() - $_SESSION['last_reset_time'] < 60)) {
            $error = "Veuillez patienter une minute avant de refaire une demande.";
        } else {
            $_SESSION['last_reset_time'] = time();
            
            $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
            $stmt->execute(array($email));
            $user = $stmt->fetch();

            // Message de sécurité standard (ne révèle pas si le compte existe)
            $genericMessage = "Si cette adresse est associée à un compte administrateur, vous recevrez un email avec les instructions.";

            if ($user) {
                // Création du token
                $token = bin2hex(openssl_random_pseudo_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + 1800); // 30 min

                $update = $pdo->prepare("UPDATE admins SET reset_token = ?, reset_expires = ? WHERE id = ?");
                $update->execute(array($token, $expires, $user['id']));

                // Génération du lien absolu
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
                $link = $protocol . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;
                
                // --- CONSTRUCTION EMAIL PROFESSIONNEL (HTML) ---
                $subject = "Réinitialisation de mot de passe - Administration QCM";
                
                $headers  = "MIME-Version: 1.0" . "\r\n";
                $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
                $headers .= "From: QCM Langues <admin@exemple.com>" . "\r\n";
                $headers .= "X-Mailer: PHP/" . phpversion();

                $message = '
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Réinitialisation de mot de passe</title>
                    <style>
                        body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; background-color: #f1f5f9; margin: 0; padding: 20px; }
                        .email-container { max-width: 500px; margin: 0 auto; background-color: #ffffff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
                        .header { text-align: center; margin-bottom: 30px; }
                        .icon { font-size: 40px; color: #3b82f6; margin-bottom: 10px; }
                        h2 { color: #1e293b; margin-top: 0; font-size: 24px; }
                        p { color: #475569; font-size: 16px; line-height: 1.6; margin-bottom: 20px; }
                        .btn-container { text-align: center; margin: 30px 0; }
                        .btn { background-color: #2563eb; color: #ffffff !important; padding: 14px 28px; text-decoration: none; border-radius: 8px; font-weight: 600; display: inline-block; box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.3); }
                        .btn:hover { background-color: #1d4ed8; }
                        .footer { margin-top: 30px; pt: 20px; border-top: 1px solid #e2e8f0; text-align: center; font-size: 12px; color: #94a3b8; }
                        .link-fallback { font-size: 12px; color: #cbd5e1; word-break: break-all; margin-top: 20px; }
                    </style>
                </head>
                <body>
                    <div class="email-container">
                        <div class="header">
                            <div class="icon">🔒</div>
                            <h2>Mot de passe oublié ?</h2>
                        </div>
                        <p>Bonjour,</p>
                        <p>Nous avons reçu une demande de réinitialisation de mot de passe pour votre accès administrateur.</p>
                        <p>Si vous êtes à l\'origine de cette demande, cliquez sur le bouton ci-dessous pour sécuriser votre compte :</p>
                        
                        <div class="btn-container">
                            <a href="'.$link.'" class="btn">Réinitialiser mon mot de passe</a>
                        </div>
                        
                        <p>Ce lien est temporaire et expirera dans 30 minutes.</p>
                        <p>Si vous n\'avez pas demandé cette action, vous pouvez ignorer cet email en toute sécurité.</p>
                        
                        <div class="footer">
                            &copy; '.date('Y').' QCM Langues • Système Sécurisé
                            <div class="link-fallback">Lien direct : '.$link.'</div>
                        </div>
                    </div>
                </body>
                </html>
                ';

                // Envoi réel
                @mail($email, $subject, $message, $headers);
                
                // POUR LE DÉVELOPPEMENT LOCAL (WAMP/MAMP) :
                // Comme le mail ne part pas en local par défaut, on écrit le lien dans les logs PHP
                // Consultez votre fichier "php_error.log" pour voir le lien.
                error_log(" [QCM-SECURITY] Lien de reset pour $email : $link");
                
                $success = $genericMessage;
            } else {
                // Simulation d'attente réseau (entre 0.5s et 1.5s)
                // Cela empêche un attaquant de savoir si l'email existe en mesurant le temps de réponse
                usleep(rand(500000, 1500000));
                
                $success = $genericMessage;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Administration QCM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; }
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        .bg-pattern {
            background-color: #0f172a;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%231e293b' fill-opacity='0.4'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center bg-pattern p-4">

    <!-- Card Container -->
    <div class="w-full max-w-md glass-effect rounded-2xl shadow-2xl overflow-hidden border border-slate-700/50 relative z-10">
        
        <!-- Decorative Top Bar -->
        <div class="h-2 bg-gradient-to-r from-blue-500 via-purple-500 to-pink-500 w-full"></div>

        <div class="p-8 sm:p-10">
            <!-- Logo & Header -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-slate-100 mb-6 shadow-inner">
                    <img src="../../images/logo.png?v=3" alt="Logo" class="h-12 object-contain" 
                         onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=QCM&background=0D8ABC&color=fff&size=128';">
                </div>
                <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Espace Administration</h1>
                <p class="text-slate-500 text-sm mt-2">Veuillez vous identifier pour accéder au tableau de bord.</p>
            </div>

            <!-- Messages d'erreur/succès -->
            <?php if ($error): ?>
                <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r flex items-center">
                    <i class="fas fa-exclamation-circle text-red-500 mr-3 text-xl"></i>
                    <span class="text-red-700 text-sm font-medium"><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 rounded-r flex items-center">
                    <i class="fas fa-check-circle text-green-500 mr-3 text-xl"></i>
                    <span class="text-green-700 text-sm font-medium"><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <!-- Formulaire de Connexion -->
            <form method="POST" action="admin.php" class="space-y-5">
                <input type="hidden" name="action" value="login">
                
                <!-- Champ Email -->
                <div>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-user text-slate-400 group-focus-within:text-blue-500 transition-colors"></i>
                        </div>
                        <input type="email" name="email" required 
                               class="w-full pl-11 pr-4 py-4 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all shadow-sm" 
                               placeholder="Adresse Email">
                    </div>
                </div>

                <!-- Champ Mot de passe -->
                <div>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i class="fas fa-lock text-slate-400 group-focus-within:text-blue-500 transition-colors"></i>
                        </div>
                        <input type="password" name="password" required 
                               class="w-full pl-11 pr-4 py-4 bg-slate-50 border border-slate-200 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all shadow-sm" 
                               placeholder="Mot de passe">
                    </div>
                    <!-- Lien Mot de passe oublié -->
                    <div class="flex justify-end mt-2">
                        <button type="button" onclick="toggleModal('forgotPasswordModal')" class="text-sm text-slate-500 hover:text-blue-600 font-medium transition-colors focus:outline-none">
                            Mot de passe oublié ?
                        </button>
                    </div>
                </div>

                <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white font-bold py-4 rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 transform hover:-translate-y-0.5 flex items-center justify-center group">
                    <span>Connexion</span>
                    <i class="fas fa-arrow-right ml-2 group-hover:translate-x-1 transition-transform"></i>
                </button>
            </form>
        </div>

        <!-- Footer -->
        <div class="bg-slate-50 py-4 text-center border-t border-slate-100">
            <p class="text-xs text-slate-400 font-medium">
                &copy; <?php echo date('Y'); ?> QCM Langues &bull; Système Sécurisé
            </p>
        </div>
    </div>

    <!-- MODALE MOT DE PASSE OUBLIÉ (FONCTIONNELLE) -->
    <div id="forgotPasswordModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <!-- Fond flou -->
        <div class="fixed inset-0 bg-slate-900/75 backdrop-blur-sm transition-opacity opacity-0" id="modalBackdrop"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg opacity-0 scale-95" id="modalPanel">
                
                <!-- Formulaire de récupération -->
                <form method="POST" action="admin.php">
                    <input type="hidden" name="action" value="forgot">
                    
                    <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                                <i class="fas fa-paper-plane text-blue-600"></i>
                            </div>
                            <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left w-full">
                                <h3 class="text-lg font-semibold leading-6 text-slate-900" id="modal-title">Réinitialisation</h3>
                                <div class="mt-2">
                                    <p class="text-sm text-slate-500 mb-4">
                                        Saisissez votre adresse email administrateur. Nous vous enverrons un lien sécurisé pour définir un nouveau mot de passe.
                                    </p>
                                    
                                    <!-- Input Email Modal -->
                                    <div class="relative group">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i class="fas fa-envelope text-slate-400"></i>
                                        </div>
                                        <input type="email" name="email" required placeholder="admin@exemple.com" class="w-full pl-10 pr-3 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition text-sm">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-slate-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 border-t border-slate-100">
                        <button type="submit" class="inline-flex w-full justify-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 sm:ml-3 sm:w-auto transition-colors">
                            Envoyer le lien
                        </button>
                        <button type="button" onclick="toggleModal('forgotPasswordModal')" class="mt-3 inline-flex w-full justify-center rounded-lg bg-white px-3 py-2 text-sm font-semibold text-slate-900 shadow-sm ring-1 ring-inset ring-slate-300 hover:bg-slate-50 sm:mt-0 sm:w-auto transition-colors">
                            Annuler
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <script>
        function toggleModal(modalID) {
            const modal = document.getElementById(modalID);
            const backdrop = document.getElementById('modalBackdrop');
            const panel = document.getElementById('modalPanel');
            
            if (modal.classList.contains('hidden')) {
                // Ouverture
                modal.classList.remove('hidden');
                setTimeout(() => {
                    backdrop.classList.remove('opacity-0');
                    panel.classList.remove('opacity-0', 'scale-95');
                    panel.classList.add('opacity-100', 'scale-100');
                }, 10);
            } else {
                // Fermeture
                backdrop.classList.add('opacity-0');
                panel.classList.remove('opacity-100', 'scale-100');
                panel.classList.add('opacity-0', 'scale-95');
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 300);
            }
        }
    </script>
</body>
</html>