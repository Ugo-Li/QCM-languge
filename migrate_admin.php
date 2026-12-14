<?php
// migrate_admin.php
require_once __DIR__ . '/src/DB.php';

try {
    $pdo = DB::getInstance();
    echo "<h3>🚀 Configuration de la table Admin (Correctif WAMP)...</h3>";

    // 1. Création de la table
    // CORRECTION : email VARCHAR(191) au lieu de 255 pour éviter l'erreur "Key too long"
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(191) NOT NULL UNIQUE, 
            password_hash VARCHAR(255) NOT NULL,
            reset_token VARCHAR(255) NULL,
            reset_expires DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 2. Création de l'admin par défaut
    $email = "admin@exemple.com"; 
    
    // --- SÉCURITÉ RENFORCÉE ---
    // Modifiez ce mot de passe ci-dessous AVANT de lancer le script si vous le souhaitez
    $password_clair = "exemple123"; 
    
    // Génération dynamique du hash (nécessite PHP 5.5+)
    $hash = password_hash($password_clair, PASSWORD_DEFAULT);

    // On vérifie s'il existe déjà
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
    $stmt->execute(array($email));
    
    if (!$stmt->fetch()) {
        $insert = $pdo->prepare("INSERT INTO admins (email, password_hash) VALUES (?, ?)");
        $insert->execute(array($email, $hash));
        echo "✅ Administrateur créé : <strong>$email</strong><br>";
        echo "🔑 Mot de passe sécurisé défini : <strong>$password_clair</strong> (Notez-le ou supprimez ce fichier après usage !)<br>";
    } else {
        // Optionnel : Si vous voulez forcer la mise à jour du mot de passe d'un admin existant,
        // décommentez les lignes suivantes :
        /*
        $update = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE email = ?");
        $update->execute(array($hash, $email));
        echo "♻️ Mot de passe mis à jour pour $email.<br>";
        */
        echo "ℹ️ L'administrateur existe déjà (pas de modification).<br>";
    }

    echo "<p style='color:green'>Migration terminée avec succès.</p>";
    echo "<p><a href='public/admin/admin.php'>Aller à la page de connexion</a></p>";

} catch (Exception $e) {
    die("<h3 style='color:red'>Erreur : " . $e->getMessage() . "</h3>");
}
?>