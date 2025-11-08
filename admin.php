<?php
// Define as variáveis para o header
$pageTitle = 'Gerenciar Poses';
$activePage = 'poses';
require_once 'admin_header.php';

/**
 * Converte uma string em uma versão "web-friendly" para ser usada em URLs ou nomes de diretório.
 * @param string $string A string original.
 * @return string A string sanitizada.
 */
function sanitize_for_directory($string) {
    // 1. Converte para minúsculas
    $string = strtolower($string);
    // 2. Substitui espaços e underscores por hífens
    $string = preg_replace('/[\s_]+/', '-', $string);
    // 3. Remove todos os caracteres que não são letras, números ou hífens
    $string = preg_replace('/[^a-z0-9-]/', '', $string);
    // 4. Remove hífens duplicados
    $string = preg_replace('/-+/', '-', $string);
    // 5. Remove hífens do início e do fim
    return trim($string, '-');
}
// PARTE 1: LÓGICA DO BACKEND (Processamento do Upload)
// -----------------------------------------------------------------

// Verifica se a requisição é um POST, o que indica um envio de formulário.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'db_connect.php'; // Inclui a conexão com o banco de dados
    // Aumenta o tempo limite de execução para uploads e processamentos mais longos
    set_time_limit(300);
    // Define que a resposta do backend será em formato JSON.
    header('Content-Type: application/json');

    $uploadDir = 'uploads/';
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

    // Lógica para evitar sobreposição: se o diretório já existe, adiciona um sufixo numérico
    $counter = 2;
    while (is_dir($uploadDir . $poseDirName)) {
        $poseDirName = $basePoseDirName . '-' . $counter;
        $counter++;
    }

    // Define o caminho final para o upload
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
            $savedImagePaths[] = $imageDestination;
        } else {
            $response['message'] = 'Falha ao mover o arquivo para o destino: ' . $imageFiles['name'][$key];
            $hasUploadError = true;
            break;
        }
    }

    if ($hasUploadError) {
        // Se houve erro, podemos tentar limpar os arquivos já salvos (opcional)
        echo json_encode($response);
        exit;
    }

    // 3. Salvar o arquivo JSON com todos os landmarks
    $landmarkDir = 'landmarks/';
    if (!is_dir($landmarkDir)) {
        mkdir($landmarkDir, 0775, true);
    }
    $landmarkFileName = $poseDirName . '.json';
    $landmarkDestination = $landmarkDir . $landmarkFileName;

    // Adiciona o nome da pose e o ID do diretório ao JSON para referência futura
    $landmarkJson = json_decode($landmarkData, true);
    $landmarkJson['poseName'] = $poseName;
    $landmarkJson['poseId'] = $poseDirName;
    file_put_contents($landmarkDestination, json_encode($landmarkJson));

    // 4. Salvar no Banco de Dados
    $mainImagePath = $savedImagePaths[0] ?? null;
    $folderPath = 'uploads/' . $poseDirName; // Caminho da pasta
    $mainImageFilename = $mainImagePath ? basename($mainImagePath) : null; // Apenas o nome do arquivo
    $stmt = $conn->prepare("INSERT INTO poses (pose_id, name, folder_path, main_image_path, landmark_path) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $poseDirName, $poseName, $folderPath, $mainImageFilename, $landmarkDestination);
    $stmt->execute();
    $dbId = $stmt->insert_id; // Pega o ID da nova linha
    $stmt->close();

    // SUCESSO!
    $response['success'] = true;
    $response['message'] = count($savedImagePaths) . ' imagens de referência salvas com sucesso!';
    $response['data'] = [
        'poseName' => $poseName,
        'imagePath' => $savedImagePaths[0], // Retorna o caminho da primeira imagem para o card
        'poseId' => $poseDirName, // Adiciona o ID da pose para a função de exclusão
        'dbId' => $dbId // Retorna o ID do banco de dados (opcional)
    ];
    // Futuramente, aqui você salvaria o nome da pose e o caminho para o JSON no banco de dados.

    echo json_encode($response);
    exit; // Termina a execução para não renderizar o HTML abaixo.
}

// PARTE 2: LÓGICA PARA LISTAR POSES EXISTENTES (quando a requisição é GET)
// --------------------------------------------
// A conexão com o banco de dados já foi incluída no admin_header.php, então não precisamos incluir de novo.
require_once 'db_connect.php'; // Inclui a conexão com o banco de dados
$existingPoses = [];
$result = $conn->query("SELECT pose_id, name, folder_path, main_image_path FROM poses ORDER BY created_at DESC");
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // Reconstrói o caminho completo da imagem para exibição
        $imagePath = $row['folder_path'] . '/' . $row['main_image_path'];
        $existingPoses[] = ['id' => $row['pose_id'], 'name' => $row['name'], 'imagePath' => $imagePath];
    }
}
?>
        <h1 class="mb-4"><?php echo htmlspecialchars($pageTitle); ?></h1>
        <hr class="mb-4">

        <div class="row">
            <!-- Coluna do Formulário de Upload -->
            <div class="col-lg-5 mb-4"> 
                <div class="p-4 border rounded-3">
                    <h4><i class="bi bi-plus-circle-fill me-2"></i>Nova Posição</h4>
                    <hr>
                    <form id="upload-form" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="pose-name" class="form-label">Nome da Posição</label>
                            <input type="text" class="form-control" id="pose-name" name="poseName" placeholder="Ex: Agachamento - Posição Final" required>
                        </div>
                        <div class="mb-3">
                            <label for="pose-image" class="form-label">Imagens de Referência (até 10)</label>
                            <input class="form-control" type="file" id="pose-image" name="poseImages[]" accept="image/*" required multiple>
                        </div>
                        <button type="submit" id="submit-button" class="btn btn-primary w-100">
                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true" style="display: none;"></span>
                            <span class="button-text">Salvar Referência</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Coluna da Lista de Referências -->
            <div class="col-lg-7">
                <h4><i class="bi bi-images me-2"></i>Posições Cadastradas</h4>
                <hr>
                <div id="reference-list" class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3">
                    <?php foreach ($existingPoses as $pose): ?>
                        <div class="col" data-pose-id="<?php echo htmlspecialchars($pose['id']); ?>">
                            <div class="card shadow-sm">
                                <img src="<?php echo htmlspecialchars($pose['imagePath']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($pose['name']); ?>">
                                <div class="card-body">
                                    <p class="card-text fw-bold"><?php echo htmlspecialchars($pose['name']); ?></p>
                                    <div class="d-flex justify-content-end align-items-center">
                                        <span class="text-danger delete-btn" title="Excluir">
                                            <i class="bi bi-trash3-fill"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
<?php
require_once 'admin_footer.php';
?>
<!-- Scripts específicos da página -->
<script type="module" src="js/main.js"></script>