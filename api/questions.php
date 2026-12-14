<?php
// api/questions.php
session_start();

// DEBUG ACTIVÉ
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

// 1. Sécurité Admin
$method = $_SERVER['REQUEST_METHOD'];
if (in_array($method, array('POST', 'PUT', 'DELETE'))) {
    if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
        http_response_code(403);
        echo json_encode(array('error' => 'Accès non autorisé.'));
        exit;
    }
}

// 2. Chargement Modèle
$paths_to_try = array(
    __DIR__ . '/../src/QuestionModel.php',
    __DIR__ . '/../src/questionModel.php',
    __DIR__ . '/../src/questionmodel.php'
);

$modelLoaded = false;
foreach ($paths_to_try as $path) {
    if (file_exists($path)) {
        require_once $path;
        $modelLoaded = true;
        break;
    }
}

if (!$modelLoaded) {
    die(json_encode(array('error' => 'Erreur interne : QuestionModel.php introuvable.')));
}

// 3. Logique
try {
    if (!class_exists('QuestionModel')) {
        throw new Exception("Classe QuestionModel introuvable.");
    }

    $model = new QuestionModel();
    $response = array();
    $statusCode = 200;

    switch ($method) {
        case 'GET':
            $testId = isset($_GET['test_id']) && is_numeric($_GET['test_id']) ? (int)$_GET['test_id'] : null;
            $mode = isset($_GET['mode']) ? $_GET['mode'] : 'quiz';

            if ($mode === 'editor') {
                $response = $model->getAllQuestions($testId);
            } else {
                $response = $model->getActiveQuestions($testId);
            }

            if ($response === false) $response = array();
            break;

        case 'POST':
            $input = file_get_contents('php://input');
            $data = json_decode($input, true);
            if (json_last_error() !== JSON_ERROR_NONE) throw new Exception("JSON invalide");
            if (empty($data)) throw new Exception("Données vides");

            $newId = $model->createQuestion($data);
            $response = array('message' => 'Question créée', 'id' => $newId);
            $statusCode = 201;
            break;

        case 'PUT':
            $id = isset($_GET['id']) ? $_GET['id'] : null;
            $input = file_get_contents('php://input');
            $data = json_decode($input, true);
            if (!$id) throw new Exception("ID manquant");
            
            $model->updateQuestion($id, $data);
            $response = array('message' => "Question #$id modifiée.");
            break;

        case 'DELETE':
            $id = isset($_GET['id']) ? $_GET['id'] : null;
            if (!$id) throw new Exception("ID manquant");
            
            $model->deleteQuestion($id);
            $response = array('message' => "Question #$id supprimée.");
            break;
            
        default:
            $statusCode = 405;
            $response = array('error' => 'Méthode non autorisée');
    }

    http_response_code($statusCode);
    echo json_encode($response);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('error' => $e->getMessage()));
}
?>