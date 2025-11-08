<?php
require_once '../check_auth.php';
require_once '../db_connect.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'Erro desconhecido.'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Método de requisição inválido.';
    echo json_encode($response);
    exit;
}

// Validações essenciais
if (!isset($_POST['poseId']) || empty(trim($_POST['poseId'])) || !isset($_POST['landmarkData'])) {
    $response['message'] = 'Dados incompletos. ID da pose e dados de landmark são obrigatórios.';
    echo json_encode($response);
    exit;
}

$poseId = trim($_POST['poseId']);
$allLandmarkData = json_decode($_POST['landmarkData'], true);

// Busca a pose no banco para obter os caminhos
$stmt = $conn->prepare("SELECT folder_path, landmark_path FROM poses WHERE pose_id = ?");
$stmt->bind_param("s", $poseId);
$stmt->execute();
$result = $stmt->get_result();
$pose = $result->fetch_assoc();
$stmt->close();

if (!$pose) {
    $response['message'] = 'Pose não encontrada no banco de dados.';
    echo json_encode($response);
    exit;
}

$poseUploadPath = '../' . $pose['folder_path'] . '/';
$landmarkPath = '../' . $pose['landmark_path'];

$savedImageCount = 0;

// Salva as novas imagens apenas se elas foram enviadas
if (isset($_FILES['newPoseImages']) && is_array($_FILES['newPoseImages']['tmp_name'])) {
    $imageFiles = $_FILES['newPoseImages'];

    // 1. Encontra o maior número de imagem existente para continuar a sequência
    $existingImages = glob($poseUploadPath . '*.{jpg,jpeg,png,gif}', GLOB_BRACE);
    $startNumber = count($existingImages) + 1;

    // 2. Salva as novas imagens
    foreach ($imageFiles['tmp_name'] as $key => $tmpName) {
        if ($imageFiles['error'][$key] !== UPLOAD_ERR_OK) {
            $response['message'] = 'Erro no upload do arquivo: ' . $imageFiles['name'][$key];
            echo json_encode($response);
            exit;
        }

        $fileExtension = pathinfo($imageFiles['name'][$key], PATHINFO_EXTENSION);
        $imageFileName = ($startNumber + $key) . '.' . strtolower($fileExtension);
        $imageDestination = $poseUploadPath . $imageFileName;

        if (!move_uploaded_file($tmpName, $imageDestination)) {
            $response['message'] = 'Falha ao mover o arquivo para o destino: ' . $imageFiles['name'][$key];
            echo json_encode($response);
            exit;
        }
        $savedImageCount++;
    }
}

// 3. Atualiza o arquivo JSON de landmarks
if (file_exists($landmarkPath)) {
    // Pega o nome atual da pose do banco de dados para garantir que esteja atualizado
    $stmt = $conn->prepare("SELECT name FROM poses WHERE pose_id = ?");
    $stmt->bind_param("s", $poseId);
    $stmt->execute();
    $poseDetails = $stmt->get_result()->fetch_assoc();
    $allLandmarkData['poseName'] = $poseDetails['name'];
    $allLandmarkData['poseId'] = $poseId;
    file_put_contents($landmarkPath, json_encode($allLandmarkData, JSON_PRETTY_PRINT));

    $response['success'] = true;
    $response['message'] = ($savedImageCount > 0) ? "$savedImageCount novas imagens adicionadas com sucesso!" : "Landmarks atualizados com sucesso!";
} else {
    $response['message'] = 'Arquivo de landmark não encontrado.';
}

$conn->close();
echo json_encode($response);
?>