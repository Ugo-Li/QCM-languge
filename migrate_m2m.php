<?php
// migrate_m2m.php
// Script pour passer en mode "Plusieurs dossiers par question"

require_once __DIR__ . '/src/DB.php';

try {
    $pdo = DB::getInstance();
    echo "<h3>🚀 Migration vers le système Multi-Dossiers...</h3>";

    // 1. Création de la table de liaison (Pivot)
    echo "Création de la table 'question_tests'...<br>";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS question_tests (
            question_id INT NOT NULL,
            test_id INT NOT NULL,
            PRIMARY KEY (question_id, test_id),
            FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
            FOREIGN KEY (test_id) REFERENCES tests(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // 2. Migration des données existantes
    // On prend l'ancien 'test_id' de la table questions et on l'insère dans la nouvelle table
    echo "Transfert des associations existantes...<br>";
    $pdo->exec("
        INSERT IGNORE INTO question_tests (question_id, test_id)
        SELECT id, test_id FROM questions WHERE test_id IS NOT NULL
    ");

    echo "<h3 style='color:green'>✅ Migration terminée avec succès !</h3>";
    echo "<p>Vos questions peuvent maintenant appartenir à plusieurs dossiers.</p>";
    echo "<p><a href='public/admin/toutelesquestions.php'>Aller voir le nouvel éditeur</a></p>";

} catch (Exception $e) {
    die("<h3 style='color:red'>Erreur : " . $e->getMessage() . "</h3>");
}
?>