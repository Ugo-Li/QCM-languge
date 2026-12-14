<?php
// migrate.php
// Script de mise à jour de la Base de Données

require_once __DIR__ . '/src/DB.php';
$jsonFile = __DIR__ . '/question.json';

function load_questions_from_json($file) {
    if (!file_exists($file)) return [];
    $json_data = file_get_contents($file);
    return json_decode($json_data, true) ?: [];
}

try {
    $pdo = DB::getInstance();
    echo "<h3>🚀 Démarrage de la migration...</h3>";

    // 1. Création de la table des DOSSIERS (Tests)
    // ----------------------------------------------------
    echo "Configuration de la table 'tests' (Dossiers)...<br>";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS tests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            color VARCHAR(50) DEFAULT 'bg-blue-500',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 2. Création/Mise à jour de la table QUESTIONS
    // ----------------------------------------------------
    // On désactive les clés étrangères pour pouvoir modifier la structure
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    
    echo "Configuration de la table 'questions'...<br>";
    $pdo->exec("DROP TABLE IF EXISTS options;");
    $pdo->exec("DROP TABLE IF EXISTS questions;");

    // MODIFICATION ICI : points est maintenant DECIMAL(5,2) pour accepter 2.5
    $pdo->exec("
        CREATE TABLE questions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            test_id INT NULL, 
            level VARCHAR(10) DEFAULT 'A1',
            type VARCHAR(20) DEFAULT 'QCM_SIMPLE',
            question_text TEXT NOT NULL,
            points DECIMAL(5,2) DEFAULT 1.0,
            image_url VARCHAR(255) NULL,
            ui_color VARCHAR(20) DEFAULT 'bg-blue-600',
            is_active BOOLEAN DEFAULT TRUE,
            time_limit_seconds INT DEFAULT 0,
            secondary_image_url VARCHAR(255) NULL,
            FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 3. Création de la table OPTIONS
    // ----------------------------------------------------
    echo "Configuration de la table 'options'...<br>";
    $pdo->exec("
        CREATE TABLE options (
            id INT AUTO_INCREMENT PRIMARY KEY,
            question_id INT NOT NULL,
            option_text TEXT NOT NULL,
            is_correct BOOLEAN DEFAULT FALSE,
            FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    
    // 4. Création de la table RÉSULTATS
    // ----------------------------------------------------
    // MODIFICATION ICI : score et total_possible en DECIMAL
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS quiz_results (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_identifier VARCHAR(255) NOT NULL,
            score DECIMAL(5,2) NOT NULL,
            total_possible DECIMAL(5,2) NOT NULL,
            time_taken_seconds INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // 5. Importation des données du JSON
    // ----------------------------------------------------
    $questions = load_questions_from_json($jsonFile);
    if (!empty($questions)) {
        echo "Importation de " . count($questions) . " questions depuis le JSON...<br>";
        
        $stmtQ = $pdo->prepare("INSERT INTO questions (id, level, type, question_text, points, image_url, ui_color, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
        $stmtO = $pdo->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (?, ?, ?)");

        foreach ($questions as $q) {
            $media = isset($q['image']) ? $q['image'] : (isset($q['audio']) ? $q['audio'] : null);
            
            $stmtQ->execute([
                $q['id'], 
                isset($q['level']) ? $q['level'] : 'A1',
                isset($q['type']) ? $q['type'] : 'QCM_SIMPLE',
                $q['question'],
                isset($q['points']) ? $q['points'] : 1,
                $media,
                isset($q['color']) ? $q['color'] : 'bg-blue-600'
            ]);

            foreach ($q['options'] as $opt) {
                $stmtO->execute([$q['id'], $opt['text'], (int)$opt['isCorrect']]);
            }
        }
    }

    echo "<h3 style='color:green'>✅ Tout est prêt ! La base de données a été mise à jour pour supporter les décimales (2.5 pts).</h3>";
    echo "<p><a href='public/admin/home.php'>Retourner à l'accueil</a></p>";

} catch (Exception $e) {
    die("<h3 style='color:red'>Erreur : " . $e->getMessage() . "</h3>");
}
?>