<?php
// Define as variáveis para o header
$pageTitle = 'Editar Pose';
$activePage = 'poses';
require_once 'admin_header.php';
require_once 'db_connect.php';

$poseId = $_GET['id'] ?? null;
if (!$poseId) {
    echo "<div class='alert alert-danger'>ID da pose não fornecido.</div>";
    require_once 'admin_footer.php';
    exit;
}

// Busca os dados da pose no banco
$stmt = $conn->prepare("SELECT * FROM poses WHERE pose_id = ?");
$stmt->bind_param("s", $poseId);
$stmt->execute();
$result = $stmt->get_result();
$pose = $result->fetch_assoc();
$stmt->close();

if (!$pose) {
    echo "<div class='alert alert-danger'>Pose não encontrada.</div>";
    require_once 'admin_footer.php';
    exit;
}

// Busca todas as imagens na pasta da pose
$poseImages = glob($pose['folder_path'] . '/*.{jpg,jpeg,png,gif}', GLOB_BRACE);

?>

<!-- Inclui o script do TinyMCE -->
<script src="https://cdn.tiny.cloud/1/q9ozbuo864vsu5yzdpyz9t3kpdfz4pqhum364ther9lt1iu8/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script> <!-- Sua chave de API já está aqui -->

<!-- Inclui o MediaPipe -->
<script type="module">
    import { PoseLandmarker, FilesetResolver } from '/imagem/vendor/tasks-vision/vision_bundle.js';

    const vision = await FilesetResolver.forVisionTasks("/imagem/vendor/tasks-vision/wasm");
    window.poseLandmarker = await PoseLandmarker.createFromOptions(vision, {
        baseOptions: {
            modelAssetPath: `/imagem/vendor/tasks-vision/pose_landmarker_heavy.task`,
            delegate: "GPU"
        },
        runningMode: "IMAGE",
        numPoses: 1
    });
    console.log("✅ PoseLandmarker carregado na página de edição.");
    document.getElementById('add-images-button').disabled = false;
</script>

<script>
  tinymce.init({
    selector: 'textarea#pose-description',
    plugins: 'lists link image table code help wordcount',
    toolbar: 'undo redo | blocks | bold italic | alignleft aligncenter alignright | bullist numlist outdent indent | link image | code',
    skin: (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'oxide-dark' : 'oxide'),
    content_css: (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'default')
  });
</script>

<style>
    .image-selection-label {
        cursor: pointer;
        border: 4px solid transparent;
        transition: border-color 0.2s ease-in-out;
    }
    .image-selection-label:hover {
        border-color: #0d6efd; /* Azul do Bootstrap */
    }
    .image-selection-label.selected {
        border-color: #198754; /* Verde do Bootstrap */
        box-shadow: 0 0 15px rgba(25, 135, 84, 0.7);
    }
    .image-selection-label img {
        width: 100%;
        height: 150px;
        object-fit: cover;
    }
    .delete-ref-image-btn {
        line-height: 1;
        padding: 0.25rem 0.4rem;
    }
</style>

<h1 class="mb-4">Editar Pose: <span class="text-info"><?php echo htmlspecialchars($pose['name']); ?></span></h1>
<hr class="mb-4">

<form id="edit-pose-form">
    <input type="hidden" name="poseId" value="<?php echo htmlspecialchars($pose['pose_id']); ?>">

    <!-- Seção de Detalhes -->
    <div class="card mb-4">
        <div class="card-header">
            <h5><i class="bi bi-card-text me-2"></i>Detalhes da Pose</h5>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <label for="pose-name" class="form-label">Nome da Pose</label>
                <input type="text" class="form-control" id="pose-name" name="poseName" value="<?php echo htmlspecialchars($pose['name']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="pose-description" class="form-label">Descrição Detalhada</label>
                <textarea id="pose-description" name="description"><?php echo htmlspecialchars($pose['description'] ?? ''); ?></textarea>
            </div>
        </div>
    </div>

    <!-- Seção de Imagem Principal -->
    <div class="card mb-4">
        <div class="card-header">
            <h5><i class="bi bi-image-fill me-2"></i>Selecionar Imagem Principal</h5>
        </div>
        <div class="card-body">
            <div class="row g-2">
                <?php foreach ($poseImages as $imagePath): 
                    $imageFilename = basename($imagePath);
                    $isSelected = ($imageFilename === $pose['main_image_path']);
                ?>
                    <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                        <div class="position-relative">
                            <label class="image-selection-label rounded d-block <?php echo $isSelected ? 'selected' : ''; ?>">
                                <input type="radio" name="mainImage" value="<?php echo htmlspecialchars($imageFilename); ?>" class="d-none" <?php echo $isSelected ? 'checked' : ''; ?>>
                                <img src="<?php echo htmlspecialchars($imagePath); ?>" class="img-fluid rounded" data-filename="<?php echo htmlspecialchars($imageFilename); ?>">
                            </label>
                            <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1 delete-ref-image-btn" title="Remover esta imagem">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Seção para Adicionar Novas Imagens -->
    <div class="card mb-4">
        <div class="card-header">
            <h5><i class="bi bi-plus-square-dotted me-2"></i>Adicionar Novas Imagens de Referência</h5>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <label for="new-pose-images" class="form-label">Selecione as novas imagens (até 10)</label>
                <input class="form-control" type="file" id="new-pose-images" name="newPoseImages[]" accept="image/*" multiple>
            </div>
            <button type="button" id="add-images-button" class="btn btn-success w-100" disabled>
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true" style="display: none;"></span>
                <span class="button-text">Carregando modelo...</span>
            </button>
        </div>
    </div>


    <div class="text-end mb-5">
        <button type="button" id="delete-pose-btn" class="btn btn-danger me-auto">Remover Pose</button>
        <a href="admin.php" class="btn btn-secondary">Voltar para a Lista</a>
        <button type="submit" form="edit-pose-form" class="btn btn-primary">Salvar Alterações</button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const addImagesButton = document.getElementById('add-images-button');

    // Lógica para destacar a imagem selecionada
    const imageRadios = document.querySelectorAll('input[name="mainImage"]');
    imageRadios.forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('.image-selection-label').forEach(label => label.classList.remove('selected'));
            radio.closest('label').classList.add('selected');
        });
    });

    // Lógica para salvar o formulário
    const editForm = document.getElementById('edit-pose-form');
    editForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        
        // Atualiza o conteúdo do textarea com os dados do TinyMCE
        tinymce.triggerSave();

        const formData = new FormData(editForm);
        const data = Object.fromEntries(formData.entries());

        try {
            const response = await fetch('api/update_pose.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await response.json();
            if (result.success) {
                alert(result.message);
                window.location.reload(); // Recarrega a página para refletir as alterações
            } else {
                alert('Erro: ' + result.message);
            }
        } catch (error) {
            alert('Ocorreu um erro de comunicação.');
        }
    });

    // Lógica para adicionar novas imagens
    addImagesButton.addEventListener('click', async () => {
        // Não precisa de event.preventDefault() pois o botão é type="button"
        
        const imageFiles = document.getElementById('new-pose-images').files;
        if (imageFiles.length === 0) {
            alert("Por favor, selecione as novas imagens.");
            return;
        }

        const buttonText = addImagesButton.querySelector('.button-text');
        const spinner = addImagesButton.querySelector('.spinner-border');
        spinner.style.display = 'inline-block';
        buttonText.textContent = 'Processando novas imagens...';
        addImagesButton.disabled = true;

        try {
            const allLandmarks = [];
            const allImageFiles = Array.from(imageFiles);

            // Pega todas as imagens já existentes na página
            document.querySelectorAll('.image-selection-label img').forEach(img => {
                // Para evitar reprocessar, criamos um "arquivo falso" a partir do src
                // A API não precisa do arquivo, apenas o JS para processamento
                allImageFiles.push(img);
            });

            buttonText.textContent = `Processando ${allImageFiles.length} imagens...`;

            for (const fileOrImg of allImageFiles) {
                const imageElement = document.createElement('img');
                // Se for um arquivo do input, cria uma URL. Se for uma tag <img>, usa o src.
                const isFile = fileOrImg instanceof File;
                imageElement.src = isFile ? URL.createObjectURL(fileOrImg) : fileOrImg.src;

                const landmarkResult = await new Promise((resolve, reject) => {
                    imageElement.onload = () => {
                        const result = window.poseLandmarker.detect(imageElement);
                        if (isFile) URL.revokeObjectURL(imageElement.src);
                        resolve(result.landmarks.length > 0 ? result : { landmarks: [], worldLandmarks: [] });
                    };
                    imageElement.onerror = () => reject(new Error(`Falha ao carregar a imagem: ${isFile ? fileOrImg.name : fileOrImg.src}`));
                });
                allLandmarks.push(landmarkResult);
            }

            const formData = new FormData();
            formData.append('poseId', '<?php echo $poseId; ?>');
            // Envia apenas os NOVOS arquivos para serem salvos
            for (const file of imageFiles) {
                formData.append('newPoseImages[]', file);
            }
            // Envia o conjunto COMPLETO de landmarks reprocessados
            formData.append('landmarkData', JSON.stringify(allLandmarks, null, 2));

            const response = await fetch('api/add_images_to_pose.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                alert(result.message);
                window.location.reload(); // Recarrega a página para mostrar as novas imagens
            } else {
                alert('Erro: ' + result.message);
            }

        } catch (error) {
            alert('Ocorreu um erro no processamento: ' + error.message);
        } finally {
            spinner.style.display = 'none';
            buttonText.textContent = 'Processar e Adicionar Imagens';
            addImagesButton.disabled = false;
            document.getElementById('new-pose-images').value = ''; // Limpa o input de arquivo
        }
    });

    // Lógica para remover uma imagem de referência
    document.getElementById('edit-pose-form').addEventListener('click', async (event) => {
        const deleteButton = event.target.closest('.delete-ref-image-btn');
        if (!deleteButton) return;

        const imageContainer = deleteButton.closest('.position-relative');
        const imageElement = imageContainer.querySelector('img');
        const imageFilename = imageElement.dataset.filename;
        const poseId = '<?php echo $poseId; ?>';

        if (document.querySelectorAll('.image-selection-label img').length <= 1) {
            alert('Não é possível remover a última imagem de referência.');
            return;
        }

        if (!confirm(`Tem certeza que deseja remover a imagem "${imageFilename}"? Esta ação irá reprocessar os landmarks.`)) {
            return;
        }

        // Desabilita todos os botões para evitar ações concorrentes
        document.querySelectorAll('button').forEach(b => b.disabled = true);
        alert('Iniciando processo de remoção e reprocessamento. Por favor, aguarde...');

        try {
            // 1. Deleta o arquivo da imagem no servidor
            let response = await fetch('api/delete_reference_image.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ poseId, imageFilename })
            });
            let result = await response.json();

            if (!result.success) {
                throw new Error(result.message);
            }

            // 2. Remove a imagem da tela
            imageContainer.parentElement.remove();

            // 3. Reprocessa os landmarks das imagens restantes
            const remainingImages = document.querySelectorAll('.image-selection-label img');
            const allLandmarks = [];
            for (const img of remainingImages) {
                const landmarkResult = await new Promise((resolve, reject) => {
                    img.onload = () => resolve(window.poseLandmarker.detect(img));
                    img.onerror = () => reject(new Error('Falha ao carregar imagem para reprocessamento.'));
                    // Se a imagem já estiver carregada, o evento onload pode não disparar
                    if (img.complete) img.onload();
                });
                allLandmarks.push(landmarkResult);
            }

            // 4. Envia os landmarks atualizados para o servidor (sem enviar arquivos)
            const formData = new FormData();
            formData.append('poseId', poseId);
            formData.append('landmarkData', JSON.stringify(allLandmarks, null, 2));

            response = await fetch('api/add_images_to_pose.php', { method: 'POST', body: formData });
            result = await response.json();

            if (!result.success) {
                throw new Error('Falha ao atualizar o arquivo de landmarks: ' + result.message);
            }

            alert('Imagem removida e landmarks atualizados com sucesso!');
            window.location.reload();

        } catch (error) {
            alert('Erro no processo de remoção: ' + error.message);
            document.querySelectorAll('button').forEach(b => b.disabled = false); // Reabilita os botões em caso de erro
        }
    });

    // Lógica para remover a pose inteira
    const deletePoseButton = document.getElementById('delete-pose-btn');
    deletePoseButton.addEventListener('click', async () => {
        const poseId = '<?php echo $poseId; ?>';
        const poseName = '<?php echo addslashes($pose['name']); ?>';

        if (confirm(`Tem certeza que deseja excluir permanentemente a pose "${poseName}" e todas as suas imagens? Esta ação não pode ser desfeita.`)) {
            try {
                const response = await fetch(`api/delete_pose.php?id=${encodeURIComponent(poseId)}`);
                const result = await response.json();

                if (result.success) {
                    alert(result.message);
                    window.location.href = 'admin.php'; // Redireciona para a lista de poses
                } else {
                    alert('Erro ao excluir: ' + result.message);
                }
            } catch (error) {
                alert('Ocorreu um erro de comunicação ao tentar excluir a pose.');
            }
        }
    });

    // Habilita o botão de adicionar imagens quando o modelo estiver pronto
    const checkModel = setInterval(() => {
        if (window.poseLandmarker) {
            addImagesButton.querySelector('.button-text').textContent = 'Processar e Adicionar Imagens';
            addImagesButton.disabled = false;
            clearInterval(checkModel);
        }
    }, 100);
});
</script>

<?php
require_once 'admin_footer.php';
?>