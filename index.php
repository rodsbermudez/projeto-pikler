<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comparar Poses</title>
    <link href="https://bootswatch.com/5/yeti/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <div class="container mt-5 mb-5">
        <header class="text-center mb-5">
            <!-- Placeholder para sua logo -->
            <img src="https://placehold.co/400x120?text=Sua+Logo+Aqui" class="img-fluid mb-4" alt="Logo do Pose Compare">
            <h1 class="display-5 fw-bold">Comparador de Poses</h1>
        </header>

        <div id="analysis-request-area">
            <div class="row justify-content-center">
                <div class="col-lg-8 text-center">
                <p class="lead text-muted">Envie uma imagem e nossa inteligência artificial irá compará-la com nosso banco de dados para encontrar a pose de referência mais similar.</p>
                    <div class="p-4 rounded-3">
                        <h3 class="text-center mb-3"><i class="bi bi-front me-2"></i>Faça sua Análise</h3>
                        <hr>
                        <form id="compare-form">
                            <div class="mb-3">
                                <label for="image-to-compare" class="form-label">Imagem para Análise:</label>
                                <input class="form-control" type="file" id="image-to-compare" name="imageToCompare" accept="image/*" required>
                            </div>
                            <button type="submit" id="submit-button" class="btn btn-primary w-100 btn-lg">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true" style="display: none;"></span>
                                <span class="button-text">Encontrar Pose Similar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

                <!-- Área de Resultados -->
                <div id="results-area" class="mt-5" style="display: none;">
                    <div class="d-flex align-items-center">
                        <button id="new-analysis-btn" class="btn btn-link text-secondary p-0 me-3" title="Fazer nova análise">
                            <i class="bi bi-chevron-left fs-2"></i>
                        </button>
                        <h3>Resultado da Análise</h3>
                    </div>
                    <hr>

                    <div class="text-center pt-3">
                        <p class="mb-2">A pose mais similar é:</p>
                    </div>

                    <div class="row text-center mb-3">
                        <div class="col-6">
                            <h6>Sua Imagem</h6>
                            <img id="user-image-result" src="" class="img-fluid rounded border" alt="Sua Imagem">
                        </div>
                        <div class="col-6">
                            <h6>Referência</h6>
                            <img id="reference-image-result" src="" class="img-fluid rounded border" alt="Imagem de Referência">
                        </div>
                    </div>

                    <div class="text-center mt-3">
                        <h4 id="pose-name-result" class="fw-bold">...</h4>
                        <div class="d-flex justify-content-center align-items-center gap-3">
                            <span id="similarity-score" class="fw-bold text-success" style="font-size: 24px;">0%</span>
                            <div id="feedback-buttons" class="d-none">
                                <button class="btn btn-outline-success btn-sm feedback-btn" data-feedback="1" title="Sim, está correto!"><i class="bi bi-hand-thumbs-up-fill"></i></button>
                                <button class="btn btn-outline-danger btn-sm feedback-btn" data-feedback="-1" title="Não, está incorreto!"><i class="bi bi-hand-thumbs-down-fill"></i></button>
                            </div>
                        </div>
                    </div>

                    <!-- Nova Área de Descrição -->
                    <div id="pose-description-area" class="mt-4" style="display: none;">
                        <h6 class="text-muted border-top pt-3">Descrição da Pose de Referência:</h6>
                        <div id="pose-description-content" class="p-3 bg-light rounded"></div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script type="module" src="js/compare.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</body>
</html>
