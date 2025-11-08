<?php
require_once '../check_auth.php';
require_once '../db_connect.php';

/**
 * Converte uma string em uma versão "web-friendly" para ser usada em URLs ou nomes de diretório.
 * @param string $string A string original.
 * @return string A string sanitizada.
 */
function sanitize_for_directory($string) {
    $string = strtolower($string);
    $string = preg_replace('/[\s_]+/', '-', $string);
    $string = preg_replace('/[^a-z0-9-]/', '', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

// Define que a resposta do backend será em formato JSON.
header('Content-Type: application/json');

// Aumenta o tempo limite de execução para uploads e processamentos mais longos
set_time_limit(300);

$uploadDir = '../uploads/';
$response = ['success' => false, 'message' => 'Erro desconhecido.'];

// Validações essenciais
if (!isset($_POST['poseName']) || empty(trim($_POST['poseName'])) || !isset($_FILES['poseImages']) || !isset($_POST['landmarkData'])) {
    $response['message'] = 'Dados incompletos. Nome, imagem e dados de landmark são obrigatórios.';
    echo json_encode($response);
    exit;
}

$poseName = trim($_POST['poseName']);
$imageFiles = $_FILES['poseImages'];
$landmarkData = $_POST['landmarkData'];

// 1. Validação dos Uploads
if (count($imageFiles['name']) > 10) {
    $response['message'] = 'Você pode enviar no máximo 10 imagens por pose.';
    echo json_encode($response);
    exit;
}

// Cria um nome de diretório amigável a partir do nome da pose
$basePoseDirName = sanitize_for_directory($poseName);
$poseDirName = $basePoseDirName;

// Lógica para evitar sobreposição
$counter = 2;
while (is_dir($uploadDir . $poseDirName)) {
    $poseDirName = $basePoseDirName . '-' . $counter;
    $counter++;
}

$poseUploadPath = $uploadDir . $poseDirName . '/';
if (!is_dir($poseUploadPath)) {
    mkdir($poseUploadPath, 0775, true);
}

$savedImagePaths = [];
$hasUploadError = false;

// 2. Salvar cada imagem
foreach ($imageFiles['tmp_name'] as $key => $tmpName) {
    if ($imageFiles['error'][$key] !== UPLOAD_ERR_OK) {
        $response['message'] = 'Erro no upload do arquivo: ' . $imageFiles['name'][$key];
        $hasUploadError = true;
        break;
    }

    $fileExtension = pathinfo($imageFiles['name'][$key], PATHINFO_EXTENSION);
    $imageFileName = ($key + 1) . '.' . strtolower($fileExtension);
    $imageDestination = $poseUploadPath . $imageFileName;

    if (move_uploaded_file($tmpName, $imageDestination)) {
        $savedImagePaths[] = str_replace('../', '', $imageDestination); // Caminho relativo para o JS
    } else {
        $response['message'] = 'Falha ao mover o arquivo para o destino: ' . $imageFiles['name'][$key];
        $hasUploadError = true;
        break;
    }
}

if ($hasUploadError) {
    echo json_encode($response);
    exit;
}

// 3. Salvar o arquivo JSON com todos os landmarks
$landmarkDir = '../landmarks/';
if (!is_dir($landmarkDir)) {
    mkdir($landmarkDir, 0775, true);
}
$landmarkFileName = $poseDirName . '.json';
$landmarkDestination = $landmarkDir . $landmarkFileName;

$landmarkPayload = json_decode($landmarkData, true);
$landmarkPayload['poseId'] = $poseDirName;
file_put_contents($landmarkDestination, json_encode($landmarkPayload, JSON_PRETTY_PRINT));

// 4. Salvar no Banco de Dados
$mainImagePath = $savedImagePaths[0] ?? null;
$folderPath = 'uploads/' . $poseDirName;
$mainImageFilename = $mainImagePath ? basename($mainImagePath) : null;
$stmt = $conn->prepare("INSERT INTO poses (pose_id, name, folder_path, main_image_path, landmark_path) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $poseDirName, $poseName, $folderPath, $mainImageFilename, str_replace('../', '', $landmarkDestination));
$stmt->execute();
$dbId = $stmt->insert_id;
$stmt->close();

// SUCESSO!
$response['success'] = true;
$response['message'] = count($savedImagePaths) . ' imagens de referência salvas com sucesso!';
$response['data'] = [
    'poseName' => $poseName,
    'imagePath' => $savedImagePaths[0],
    'poseId' => $poseDirName,
    'dbId' => $dbId
];

echo json_encode($response);
?>