<?php
header('Content-Type: application/json');

/**
 * Normaliza e nivela um array de landmarks em um vetor 1D.
 * @param array $landmarks Array de landmarks (pontos x, y, z, visibilidade).
 * @return array O vetor normalizado.
 */
function normalize_and_flatten_landmarks(array $landmarks): array {
    if (empty($landmarks)) {
        return [];
    }

    // Encontra o centro da pélvis (média entre quadris) e o ponto médio dos ombros
    $leftHip = $landmarks[23];
    $rightHip = $landmarks[24];
    $pelvisX = ($leftHip['x'] + $rightHip['x']) / 2;
    $pelvisY = ($leftHip['y'] + $rightHip['y']) / 2;

    $leftShoulder = $landmarks[11];
    $rightShoulder = $landmarks[12];
    $shoulderDistance = sqrt(pow($leftShoulder['x'] - $rightShoulder['x'], 2) + pow($leftShoulder['y'] - $rightShoulder['y'], 2));

    if ($shoulderDistance == 0) {
        return []; // Evita divisão por zero
    }

    $vector = [];
    foreach ($landmarks as $point) {
        // Normaliza em relação ao centro da pélvis e à distância dos ombros
        $vector[] = ($point['x'] - $pelvisX) / $shoulderDistance;
        $vector[] = ($point['y'] - $pelvisY) / $shoulderDistance;
    }
    return $vector;
}

/**
 * Calcula a similaridade de cosseno entre dois vetores.
 * @param array $vecA
 * @param array $vecB
 * @return float Similaridade entre -1 e 1.
 */
function cosine_similarity(array $vecA, array $vecB): float {
    $dotProduct = 0.0;
    $normA = 0.0;
    $normB = 0.0;

    if (count($vecA) !== count($vecB) || empty($vecA)) {
        return 0.0; // Vetores devem ter a mesma dimensão e não serem vazios
    }

    for ($i = 0; $i < count($vecA); $i++) {
        $dotProduct += $vecA[$i] * $vecB[$i];
        $normA += $vecA[$i] * $vecA[$i];
        $normB += $vecB[$i] * $vecB[$i];
    }

    $magnitude = sqrt($normA) * sqrt($normB);
    return $magnitude === 0.0 ? 0.0 : $dotProduct / $magnitude;
}

// --- Lógica Principal da API ---

$response = ['success' => false, 'message' => 'Erro desconhecido.'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['newPoseLandmarks'])) {
    $response['message'] = 'Requisição inválida.';
    echo json_encode($response);
    exit;
}

$newPoseData = json_decode($_POST['newPoseLandmarks'], true);
if (empty($newPoseData['landmarks'][0])) {
    $response['message'] = 'Nenhum landmark detectado na nova imagem.';
    echo json_encode($response);
    exit; 
}

$newPoseVector = normalize_and_flatten_landmarks($newPoseData['landmarks'][0]);

$dbPoses = [];
require_once '../db_connect.php';
$result = $conn->query("SELECT pose_id, name, folder_path, main_image_path FROM poses");
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $dbPoses[$row['pose_id']] = $row;
    }
}
$conn->close();

$landmarkDir = '../landmarks/';
$allMatches = [];

if (is_dir($landmarkDir)) {
    $files = glob($landmarkDir . '*.json');
    foreach ($files as $file) {
        $fileContent = file_get_contents($file);
        $referenceData = json_decode($fileContent, true);

        // Pula este arquivo se o JSON for inválido ou vazio
        if (!is_array($referenceData)) {
            continue;
        }

        $poseId = $referenceData['poseId'] ?? pathinfo($file, PATHINFO_FILENAME);
        
        // Pega os dados do banco de dados
        $dbPose = $dbPoses[$poseId] ?? null;
        if (!$dbPose) {
            continue; // Pula se a pose não estiver no banco de dados
        }

        $poseName = $dbPose['name'];
        $poseImagePath = $dbPose['folder_path'] . '/' . $dbPose['main_image_path'];
        $maxSimilarityForPose = -1.0;

        // Compara com cada imagem de referência dentro do JSON
        foreach ($referenceData as $key => $refPose) {
            // Processa apenas as chaves numéricas que contêm os dados de landmarks
            if (!is_numeric($key) || !is_array($refPose) || empty($refPose['landmarks'][0])) {
                continue;
            }

            $refVector = normalize_and_flatten_landmarks($refPose['landmarks'][0]);
            $similarity = cosine_similarity($newPoseVector, $refVector);

            if ($similarity > $maxSimilarityForPose) {
                $maxSimilarityForPose = $similarity;
            }
        }

        if ($maxSimilarityForPose > -1.0) {
            $allMatches[] = [
                'poseName' => $poseName,
                'poseId' => $poseId,
                'similarity' => $maxSimilarityForPose,
                'imagePath' => $poseImagePath // Adiciona o caminho da imagem ao resultado
            ];
        }
    }
}

// Ordena os resultados pela similaridade, do maior para o menor
usort($allMatches, function ($a, $b) {
    return $b['similarity'] <=> $a['similarity'];
});

$response['success'] = true;
$response['data'] = $allMatches;

echo json_encode($response);