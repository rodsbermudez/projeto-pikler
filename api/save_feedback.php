<?php
header('Content-Type: application/json');
require_once '../db_connect.php';

$response = ['success' => false, 'message' => 'Requisição inválida.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $comparisonId = $data['comparisonId'] ?? null;
    $feedback = $data['feedback'] ?? null;

    // Valida se os dados recebidos são válidos
    if ($comparisonId && is_numeric($comparisonId) && in_array($feedback, [1, -1], true)) {
        $stmt = $conn->prepare("UPDATE comparisons SET user_feedback = ? WHERE id = ?");
        $stmt->bind_param("ii", $feedback, $comparisonId);
        
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Feedback salvo com sucesso!';
        } else {
            $response['message'] = 'Erro ao salvar o feedback no banco de dados.';
        }
        $stmt->close();
    } else {
        $response['message'] = 'Dados de feedback inválidos.';
    }
    $conn->close();
}

echo json_encode($response);
?>