<?php
require_once '../check_auth.php';
require_once '../db_connect.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'Requisição inválida.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $poseId = $data['poseId'] ?? null;
    $imageFilename = $data['imageFilename'] ?? null;

    if (!$poseId || !$imageFilename) {
        $response['message'] = 'ID da pose e nome do arquivo são obrigatórios.';
        echo json_encode($response);
        exit;
    }

    // Medida de segurança para evitar "directory traversal"
    if (strpos($imageFilename, '..') !== false || strpos($imageFilename, '/') !== false) {
        $response['message'] = 'Nome de arquivo inválido.';
        http_response_code(400);
        echo json_encode($response);
        exit;
    }

    $stmt = $conn->prepare("SELECT folder_path FROM poses WHERE pose_id = ?");
    $stmt->bind_param("s", $poseId);
    $stmt->execute();
    $result = $stmt->get_result();
    $pose = $result->fetch_assoc();

    if ($pose) {
        $filePath = '../' . $pose['folder_path'] . '/' . $imageFilename;
        if (file_exists($filePath)) {
            if (unlink($filePath)) {
                $response['success'] = true;
                $response['message'] = 'Arquivo de imagem removido com sucesso.';
            } else {
                $response['message'] = 'Falha ao deletar o arquivo no servidor.';
            }
        } else {
            $response['message'] = 'Arquivo não encontrado no servidor.';
        }
    } else {
        $response['message'] = 'Pose não encontrada no banco de dados.';
    }
    $stmt->close();
    $conn->close();
}

echo json_encode($response);
?>