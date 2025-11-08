<?php
require_once '../check_auth.php';
require_once '../db_connect.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'Requisição inválida.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    $poseId = $data['poseId'] ?? null;
    $poseName = $data['poseName'] ?? null;
    $description = $data['description'] ?? null;
    $mainImage = $data['mainImage'] ?? null;

    if (!$poseId || !$poseName || !$mainImage) {
        $response['message'] = 'Dados essenciais (ID, Nome, Imagem Principal) estão faltando.';
        echo json_encode($response);
        exit;
    }

    // Atualiza os dados no banco de dados
    $stmt = $conn->prepare("UPDATE poses SET name = ?, description = ?, main_image_path = ? WHERE pose_id = ?");
    $stmt->bind_param("ssss", $poseName, $description, $mainImage, $poseId);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Pose atualizada com sucesso!';
    } else {
        $response['message'] = 'Erro ao atualizar o banco de dados: ' . $stmt->error;
    }
    $stmt->close();
    $conn->close();
}

echo json_encode($response);
?>