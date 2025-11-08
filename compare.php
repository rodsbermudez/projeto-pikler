<?php
// Lógica para buscar as poses de referência existentes
$landmarkDir = 'landmarks/';
$referencePoses = [];
$uploadDir = 'uploads/';
if (is_dir($uploadDir)) {
    // Escaneia o diretório de uploads em busca de pastas de poses
    $directories = scandir($uploadDir);
    foreach ($directories as $dir) {
        // Ignora '.' e '..' e verifica se é um diretório
        if ($dir !== '.' && $dir !== '..' && is_dir($uploadDir . $dir)) {
            // Tenta ler o nome original do JSON correspondente
            $jsonPath = $landmarkDir . $dir . '.json';
            $poseName = $dir; // Usa o nome da pasta como padrão
            if (file_exists($jsonPath)) {
                $jsonData = json_decode(file_get_contents($jsonPath), true);
                // Verifica se a chave 'poseName' existe no JSON decodificado
                $poseName = $jsonData['poseName'] ?? $dir;
            }

            $referencePoses[] = [
                'id' => $dir, // O ID agora é o nome da pasta
                'name' => $poseName
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comparar Poses</title>
    <link href="https://bootswatch.com/5/minty/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <div class="container mt-5">
        <header class="pb-3 mb-4 border-bottom d-flex justify-content-between align-items-center">
            <span class="fs-4">Pose Compare - Ferramenta de Comparação</span>
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="bi bi-plus-circle-fill me-2"></i>Cadastrar Referências
            </a>
        </header>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="p-4 border rounded-3 bg-light">
                    <h4><i class="bi bi-front me-2"></i>Comparar Nova Imagem</h4>
                    <hr>
                    <form id="compare-form">
                        <div class="mb-3">
                            <label for="image-to-compare" class="form-label">Imagem para Análise:</label>
                            <input class="form-control" type="file" id="image-to-compare" name="imageToCompare" accept="image/*" required>
                        </div>
                        <button type="submit" id="submit-button" class="btn btn-success w-100">
                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true" style="display: none;"></span>
                            <span class="button-text">Encontrar Pose Similar</span>
                        </button>
                    </form>
                </div>

                <!-- Área de Resultados -->
                <div id="results-area" class="mt-4 p-4 border rounded-3" style="display: none;">
                    <h4><i class="bi bi-clipboard2-data-fill me-2"></i>Resultado da Análise</h4>
                    <hr>

                    <div class="row text-center mb-3">
                        <div class="col-md-6">
                            <h5>Sua Imagem</h5>
                            <img id="user-image-result" src="" class="img-fluid rounded border" alt="Sua Imagem">
                        </div>
                        <div class="col-md-6">
                            <h5>Referência Correspondente</h5>
                            <img id="reference-image-result" src="" class="img-fluid rounded border" alt="Imagem de Referência">
                        </div>
                    </div>

                    <div class="text-center border-top pt-3">
                        <p class="mb-2">A pose mais similar é:</p>
                        <h3 id="pose-name-result" class="fw-bold">...</h3>
                        <h1 id="similarity-score" class="display-1 fw-bold text-success">0%</h1>
                        <p id="similarity-message" class="lead">Aguardando análise...</p>
                    </div>

                    <!-- Nova Área de Log -->
                    <div id="comparison-log-area" class="mt-4" style="display: none;">
                        <h6 class="text-muted border-top pt-3">Log de Comparação Detalhado:</h6>
                        <ul id="comparison-log-list" class="list-group list-group-flush">
                            <!-- Itens do log serão inseridos aqui pelo JavaScript -->
                        </ul>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script type="module" src="js/compare.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</body>
</html>
