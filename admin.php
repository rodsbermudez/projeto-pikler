<?php
// Define as variáveis para o header
$pageTitle = 'Gerenciar Poses';
$activePage = 'poses';
require_once 'admin_header.php';
require_once 'db_connect.php'; // Garante a conexão com o BD para POST e GET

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

// PARTE 2: LÓGICA PARA LISTAR POSES EXISTENTES (quando a requisição é GET)
// --------------------------------------------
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
                                    <div class="d-flex justify-content-end align-items-center gap-2">
                                        <a href="edit_pose.php?id=<?php echo htmlspecialchars($pose['id']); ?>" class="text-light edit-btn" title="Editar">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <span class="text-light delete-btn" title="Excluir">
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