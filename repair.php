<?php
// repair.php - Script de diagnostic et réparation
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>🛠️ Diagnostic & Réparation</h1>";

// 1. Vérification des fichiers
echo "<h3>1. Vérification des fichiers</h3>";
$files = [
    'src/DB.php',
    'src/config.php',
    'src/questionModel.php'
];

foreach ($files as $file) {
    if (file_exists(__DIR__ . '/' . $file)) {
        echo "<div style='color:green'>✅ " . $file . " trouvé.</div>";
    } else {
        echo "<div style='color:red; font-weight:bold'>❌ " . $file . " MANQUANT ! Vérifiez votre structure.</div>";
        die();
    }
}

// 2. Test de Connexion BDD
echo "<h3>2. Test de Connexion MySQL</h3>";
try {
    require_once __DIR__ . '/src/DB.php';
    $pdo = DB::getInstance();
    echo "<div style='color:green'>✅ Connexion réussie ! (DB.php fonctionne)</div>";
} catch (Exception $e) {
    echo "<div style='color:red; font-weight:bold'>❌ Erreur de connexion : " . $e->getMessage() . "</div>";
    echo "<p>Conseil : Vérifiez que DB.php utilise bien <code>require_once __DIR__ . '/config.php';</code></p>";
    die();
}

// 3. Vérification et Création de la table TESTS
echo "<h3>3. Vérification de la table 'tests'</h3>";
try {
    $stmt = $pdo->query("SELECT 1 FROM tests LIMIT 1");
    echo "<div style='color:green'>✅ La table 'tests' existe déjà.</div>";
} catch (PDOException $e) {
    echo "<div style='color:orange'>⚠️ La table 'tests' n'existe pas. Création en cours...</div>";
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS tests (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                color VARCHAR(50) DEFAULT 'bg-blue-500',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        
        // On ajoute aussi la colonne test_id aux questions si elle manque
        try {
             $pdo->exec("ALTER TABLE questions ADD COLUMN test_id INT NULL AFTER id");
             $pdo->exec("ALTER TABLE questions ADD CONSTRAINT fk_test FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE SET NULL");
             echo "<div style='color:green'>✅ Colonne 'test_id' ajoutée aux questions.</div>";
        } catch (Exception $ex) {
            // La colonne existe probablement déjà, on ignore
        }

        echo "<div style='color:green; font-weight:bold'>✅ Table 'tests' créée avec succès !</div>";
    } catch (Exception $ex) {
        echo "<div style='color:red'>❌ Impossible de créer la table : " . $ex->getMessage() . "</div>";
    }
}

echo "<hr>";
echo "<h3>🎉 Si tout est vert, retournez sur l'admin et réessayez de créer un dossier !</h3>";
echo "<a href='public/admin/home.php' style='font-size:20px; font-weight:bold'>Retourner à l'Admin</a>";
?>