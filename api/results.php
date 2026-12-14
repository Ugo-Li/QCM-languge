<?php
// api/results.php
// PAS DE CAST (INT) ICI pour permettre les scores décimaux

header('Content-Type: application/json');
require_once __DIR__ . '/../src/DB.php'; 

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('error' => 'Method not allowed.'));
    exit;
}

$response = array();
$statusCode = 200;

try {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data) || !isset($data['user_identifier']) || !isset($data['score']) || !isset($data['total_possible']) || !isset($data['time_taken_seconds'])) {
        $statusCode = 400;
        $response = array('error' => 'Données invalides ou manquantes.');
    } else {
        $pdo = DB::getInstance();
        $stmt = $pdo->prepare("INSERT INTO quiz_results (user_identifier, score, total_possible, time_taken_seconds) VALUES (:user_id, :score, :total_possible, :time_taken)");
        
        $stmt->execute(array(
            'user_id' => $data['user_identifier'],
            'score' => $data['score'], // PAS DE CAST (INT)
            'total_possible' => $data['total_possible'], // PAS DE CAST (INT)
            'time_taken' => (int)$data['time_taken_seconds']
        ));
        
        $statusCode = 201; 
        $response = array('message' => 'Résultats enregistrés avec succès.');
    }

} catch (Exception $e) {
    $statusCode = 500;
    $response = array('error' => 'Erreur serveur: ' . $e->getMessage());
}

http_response_code($statusCode);
echo json_encode($response);
?>