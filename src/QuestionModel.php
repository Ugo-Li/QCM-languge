<?php
// src/QuestionModel.php

if (!file_exists(__DIR__ . '/DB.php')) {
    die(json_encode(array('error' => 'Fichier src/DB.php introuvable.')));
}
require_once __DIR__ . '/DB.php';

class QuestionModel {
    private $db;

    public function __construct() {
        $this->db = DB::getInstance();
    }

    // --- MODIFICATION ICI : AJOUT DU COMPTEUR ---
    public function getAllTests() {
        // Récupère tous les dossiers AVEC le nombre de questions associées
        // Utilise la table de liaison question_tests pour le comptage
        $sql = "SELECT t.*, COUNT(qt.question_id) as count 
                FROM tests t 
                LEFT JOIN question_tests qt ON t.id = qt.test_id 
                GROUP BY t.id 
                ORDER BY t.name ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function createTest($name, $color) {
        $stmt = $this->db->prepare("INSERT INTO tests (name, color) VALUES (?, ?)");
        $stmt->execute(array($name, $color));
        return $this->db->lastInsertId();
    }

    public function deleteTest($id) {
        $stmt = $this->db->prepare("DELETE FROM tests WHERE id = ?");
        $stmt->execute(array($id));
    }

    // Récupère toutes les questions (pour l'éditeur)
    // Inclut une liste des IDs de dossiers associés (ex: "1,4,5")
    public function getAllQuestions($testIdFilter = null) {
        $params = array();
        $whereClause = "";

        // Si on filtre par un dossier spécifique dans l'éditeur
        if ($testIdFilter) {
            $whereClause = "WHERE EXISTS (SELECT 1 FROM question_tests qt_filter WHERE qt_filter.question_id = q.id AND qt_filter.test_id = ?)";
            $params[] = $testIdFilter;
        }

        // GROUP_CONCAT permet de récupérer tous les IDs de tests séparés par des virgules
        $sql = "SELECT q.id, q.level, q.type, q.question_text AS question, q.points, 
                       q.image_url AS image, q.ui_color AS color, q.is_active, q.secondary_image_url,
                       GROUP_CONCAT(qt.test_id) as test_ids_str,
                       o.id AS option_id, o.option_text AS text, o.is_correct AS isCorrect 
                FROM questions q 
                LEFT JOIN question_tests qt ON q.id = qt.question_id
                LEFT JOIN options o ON q.id = o.question_id 
                $whereClause
                GROUP BY q.id, o.id
                ORDER BY q.id DESC, o.id ASC";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $rawResults = $stmt->fetchAll();
            return $this->formatQuestions($rawResults);
        } catch (PDOException $e) {
            throw new Exception("Erreur SQL fetch: " . $e->getMessage());
        }
    }

    // Récupère les questions pour le QUIZ (Frontend)
    public function getActiveQuestions($testId = null) {
        $params = array();
        // On ne prend que les questions actives
        $conditions = array("q.is_active = 1");

        // Jointure obligatoire avec la table de liaison si un test ID est fourni
        $joinSQL = "LEFT JOIN question_tests qt ON q.id = qt.question_id";
        
        if ($testId !== null) {
            // Force la présence de la question dans ce test spécifique
            $conditions[] = "qt.test_id = ?";
            $params[] = $testId;
        }

        $whereSQL = "WHERE " . implode(" AND ", $conditions);

        $sql = "SELECT q.id, q.level, q.type, q.question_text AS question, q.points, 
                       q.image_url AS image, q.ui_color AS color, q.is_active, q.secondary_image_url,
                       o.id AS option_id, o.option_text AS text, o.is_correct AS isCorrect 
                FROM questions q 
                $joinSQL
                LEFT JOIN options o ON q.id = o.question_id 
                $whereSQL 
                ORDER BY q.id, o.id";

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $rawResults = $stmt->fetchAll();
            return $this->formatQuestions($rawResults);
        } catch (PDOException $e) {
            throw new Exception("Erreur SQL fetch: " . $e->getMessage());
        }
    }

    private function formatQuestions($rawResults) {
        $questions = array();
        foreach ($rawResults as $row) {
            $qid = $row['id'];
            if (!isset($questions[$qid])) {
                // Conversion de la chaîne "1,2,5" en tableau [1, 2, 5]
                $testIds = array();
                if (isset($row['test_ids_str']) && $row['test_ids_str']) {
                    $testIds = array_map('intval', explode(',', $row['test_ids_str']));
                    $testIds = array_unique($testIds); // Évite les doublons
                }

                $questions[$qid] = array(
                    'id' => (int)$row['id'],
                    'test_ids' => $testIds, // Nouveau champ tableau
                    'level' => $row['level'],
                    'type' => $row['type'],
                    'question' => $row['question'],
                    'points' => (float)$row['points'],
                    'image' => $row['image'],
                    'color' => $row['color'],
                    'is_active' => (bool)$row['is_active'],
                    'secondary_image_url' => $row['secondary_image_url'],
                    'options' => array()
                );
            }
            if ($row['option_id']) {
                // Vérifie doublons d'options (à cause du LEFT JOIN multiple potentiel)
                $existingOptions = array_map(function($o) { return $o['id']; }, $questions[$qid]['options']);
                if (!in_array($row['option_id'], $existingOptions)) {
                    $questions[$qid]['options'][] = array('id' => (int)$row['option_id'], 'text' => $row['text'], 'isCorrect' => (bool)$row['isCorrect']);
                }
            }
        }
        return array_values($questions);
    }

    public function createQuestion($data) {
        $this->db->beginTransaction();
        try {
            // Données de base
            $level = isset($data['level']) ? $data['level'] : 'A1';
            $type = isset($data['type']) ? $data['type'] : 'QCM_SIMPLE';
            $question = isset($data['question']) ? $data['question'] : '';
            $points = isset($data['points']) ? $data['points'] : 1.0;
            $image = isset($data['image']) ? $data['image'] : null;
            $color = isset($data['color']) ? $data['color'] : 'bg-blue-600';
            $isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;
            $secondaryImage = isset($data['secondary_image_url']) ? $data['secondary_image_url'] : null;

            // 1. Insertion Question (sans test_id direct maintenant)
            $stmt = $this->db->prepare("INSERT INTO questions (level, type, question_text, points, image_url, ui_color, is_active, secondary_image_url) VALUES (:level, :type, :question, :points, :image, :color, :is_active, :secondary_image_url)");
            
            $stmt->execute(array(
                ':level' => $level,
                ':type' => $type,
                ':question' => $question,
                ':points' => $points,
                ':image' => $image,
                ':color' => $color,
                ':is_active' => $isActive,
                ':secondary_image_url' => $secondaryImage
            ));
            
            $qid = $this->db->lastInsertId();

            // 2. Insertion des Liaisons Dossiers (Tests)
            if (isset($data['test_ids']) && is_array($data['test_ids'])) {
                $stmtLink = $this->db->prepare("INSERT INTO question_tests (question_id, test_id) VALUES (?, ?)");
                foreach ($data['test_ids'] as $tid) {
                    $stmtLink->execute(array($qid, (int)$tid));
                }
            }

            // 3. Insertion Options
            $stmtO = $this->db->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (:qid, :txt, :cor)");
            if (isset($data['options']) && is_array($data['options'])) { 
                foreach ($data['options'] as $o) { 
                    $stmtO->execute(array(
                        ':qid' => $qid, 
                        ':txt' => $o['text'], 
                        ':cor' => (int)$o['isCorrect']
                    )); 
                } 
            }
            $this->db->commit(); 
            return $qid;
        } catch (Exception $e) { 
            $this->db->rollBack(); 
            throw $e; 
        }
    }

    public function updateQuestion($id, $data) {
        $this->db->beginTransaction();
        try {
            // 1. Mise à jour Question
            $stmt = $this->db->prepare("UPDATE questions SET level=:level, type=:type, question_text=:question, points=:points, image_url=:image, ui_color=:color, is_active=:is_active, secondary_image_url=:secondary_image_url WHERE id=:id");
            
            $stmt->execute(array(
                ':level' => $data['level'], 
                ':type' => $data['type'], 
                ':question' => $data['question'], 
                ':points' => $data['points'], 
                ':image' => $data['image'], 
                ':color' => $data['color'], 
                ':is_active' => (int)$data['is_active'], 
                ':secondary_image_url' => $data['secondary_image_url'], 
                ':id' => $id
            ));
            
            // 2. Mise à jour des Liaisons Dossiers
            // On supprime tout pour cette question et on recrée
            $this->db->prepare("DELETE FROM question_tests WHERE question_id = ?")->execute(array($id));
            
            if (isset($data['test_ids']) && is_array($data['test_ids'])) {
                $stmtLink = $this->db->prepare("INSERT INTO question_tests (question_id, test_id) VALUES (?, ?)");
                foreach ($data['test_ids'] as $tid) {
                    $stmtLink->execute(array($id, (int)$tid));
                }
            }

            // 3. Mise à jour Options
            $this->db->prepare("DELETE FROM options WHERE question_id=?")->execute(array($id));
            $stmtO = $this->db->prepare("INSERT INTO options (question_id, option_text, is_correct) VALUES (:qid, :txt, :cor)");
            
            if (isset($data['options']) && is_array($data['options'])) { 
                foreach ($data['options'] as $o) { 
                    $stmtO->execute(array(
                        ':qid' => $id, 
                        ':txt' => $o['text'], 
                        ':cor' => (int)$o['isCorrect']
                    )); 
                } 
            }
            $this->db->commit();
        } catch (Exception $e) { 
            $this->db->rollBack(); 
            throw $e; 
        }
    }

    public function deleteQuestion($id) {
        $this->db->beginTransaction();
        try {
            $this->db->exec("SET FOREIGN_KEY_CHECKS=0");
            // Le CASCADE devrait gérer ça, mais on sécurise
            $this->db->prepare("DELETE FROM question_tests WHERE question_id=?")->execute(array($id));
            $this->db->prepare("DELETE FROM options WHERE question_id=?")->execute(array($id));
            $this->db->prepare("DELETE FROM questions WHERE id=?")->execute(array($id));
            $this->db->exec("SET FOREIGN_KEY_CHECKS=1");
            $this->db->commit();
        } catch (Exception $e) { 
            $this->db->rollBack(); 
            $this->db->exec("SET FOREIGN_KEY_CHECKS=1"); 
            throw $e; 
        }
    }
}
?>