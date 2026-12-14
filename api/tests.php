<?php
// api/tests.php
session_start();

// Debug ON
ini_set('display_errors', 1); 
error_reporting(E_ALL);

header('Content-Type: application/json');

// 1. Sécurité Admin
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    http_response_code(403);
    echo json_encode(array('error' => 'Non autorisé'));
    exit;
}

// 2. Chargement du Modèle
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
    http_response_code(500);
    die(json_encode(array('error' => 'Erreur interne : QuestionModel.php introuvable')));
}

// 3. Exécution
try {
    if (!class_exists('QuestionModel')) {
        throw new Exception("Classe QuestionModel introuvable.");
    }

    $model = new QuestionModel();
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $tests = $model->getAllTests();
        echo json_encode($tests);
    } 
    elseif ($method === 'POST') {
        // Création
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("JSON invalide reçu par le serveur");
        }
        
        if (empty($data['name'])) {
            throw new Exception("Le nom du dossier est obligatoire");
        }
        
        $color = isset($data['color']) ? $data['color'] : 'bg-blue-500';
        $id = $model->createTest($data['name'], $color);
        
        // Utilisation de array() pour PHP 5.5
        echo json_encode(array('success' => true, 'id' => $id, 'message' => 'Dossier créé'));
    }
    elseif ($method === 'DELETE') {
        $id = isset($_GET['id']) ? $_GET['id'] : null;
        if ($id) {
            $model->deleteTest($id);
            echo json_encode(array('success' => true));
        } else {
            throw new Exception("ID manquant pour la suppression");
        }
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(array('error' => $e->getMessage()));
}
?>