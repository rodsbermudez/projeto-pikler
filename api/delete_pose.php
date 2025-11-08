<?php
header('Content-Type: application/json');

/**
 * Deleta um diretório e todo o seu conteúdo de forma recursiva.
 * @param string $dir O caminho para o diretório.
 * @return bool True se bem-sucedido, False caso contrário.
 */
function delete_directory($dir) {
    if (!is_dir($dir)) {
        return false;
    }
    // Abre o diretório e lê seus arquivos
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        // Se for um diretório, chama a função recursivamente, senão, apaga o arquivo
        (is_dir("$dir/$file")) ? delete_directory("$dir/$file") : unlink("$dir/$file");
    }
    // Apaga o diretório agora vazio
    return rmdir($dir);
}

$response = ['success' => false, 'message' => 'ID da pose não fornecido.'];

if (isset($_GET['id'])) {
    require_once '../db_connect.php'; // Inclui a conexão com o banco de dados

    $poseId = $_GET['id'];

    // Medida de segurança básica para evitar ataques de "directory traversal"
    if (strpos($poseId, '..') !== false || strpos($poseId, '/') !== false || strpos($poseId, '\\') !== false) {
        $response['message'] = 'ID da pose inválido.';
        http_response_code(400); // Bad Request
        echo json_encode($response);
        exit;
    }

    $uploadsDir = '../uploads/';
    $landmarksDir = '../landmarks/';

    $poseUploadPath = $uploadsDir . $poseId;
    $landmarkPath = $landmarksDir . $poseId . '.json';
    $dbDeleted = false;

    $uploadDeleted = false;
    $landmarkDeleted = false;

    // Tenta deletar a pasta de uploads da pose
    if (is_dir($poseUploadPath)) {
        if (delete_directory($poseUploadPath)) {
            $uploadDeleted = true;
        }
    } else {
        $uploadDeleted = true; // A pasta já não existe, então consideramos como sucesso
    }

    // Tenta deletar o arquivo de landmark
    if (file_exists($landmarkPath)) {
        if (unlink($landmarkPath)) {
            $landmarkDeleted = true;
        }
    } else {
        $landmarkDeleted = true; // O arquivo já não existe, consideramos como sucesso
    }

    // Tenta deletar do banco de dados
    $stmt = $conn->prepare("DELETE FROM poses WHERE pose_id = ?");
    $stmt->bind_param("s", $poseId);
    if ($stmt->execute()) {
        $dbDeleted = true;
    }
    $stmt->close();
    $conn->close();

    if ($uploadDeleted && $landmarkDeleted && $dbDeleted) {
        $response['success'] = true;
        $response['message'] = 'Referência "' . htmlspecialchars($poseId) . '" excluída com sucesso.';
    } else {
        $response['message'] = 'Falha ao excluir todos os arquivos da referência.';
        http_response_code(500); // Internal Server Error
    }
}

echo json_encode($response);
?>