// Importa as classes necessárias do MediaPipe
import { PoseLandmarker, FilesetResolver } from "/imagem/vendor/tasks-vision/vision_bundle.js";

document.addEventListener('DOMContentLoaded', async () => {
    const compareForm = document.getElementById('compare-form');
    const submitButton = document.getElementById('submit-button');
    const buttonText = submitButton.querySelector('.button-text');
    const spinner = submitButton.querySelector('.spinner-border');
    const requestArea = document.getElementById('analysis-request-area');
    const resultsArea = document.getElementById('results-area');
    const similarityScoreEl = document.getElementById('similarity-score');
    const poseNameResultEl = document.getElementById('pose-name-result');
    const userImageResultEl = document.getElementById('user-image-result');
    const referenceImageResultEl = document.getElementById('reference-image-result');
    const logArea = document.getElementById('comparison-log-area');
    const logList = document.getElementById('comparison-log-list');
    const descriptionArea = document.getElementById('pose-description-area');
    const descriptionContent = document.getElementById('pose-description-content');
    const feedbackButtonsContainer = document.getElementById('feedback-buttons');
    const newAnalysisBtn = document.getElementById('new-analysis-btn');

    let currentComparisonId = null;

    let poseLandmarker;

    // Função para inicializar o PoseLandmarker
    const createPoseLandmarker = async () => {
        const vision = await FilesetResolver.forVisionTasks(
            "/imagem/vendor/tasks-vision/wasm"
        );
        poseLandmarker = await PoseLandmarker.createFromOptions(vision, {
            baseOptions: {
                modelAssetPath: `/imagem/vendor/tasks-vision/pose_landmarker_heavy.task`,
                delegate: "GPU"
            },
            runningMode: "IMAGE",
            numPoses: 1
        });
        console.log("✅ PoseLandmarker carregado com sucesso.");
        compareForm.querySelector('fieldset')?.removeAttribute('disabled');
        buttonText.textContent = "Encontrar Pose Similar";
    };

    // Desabilita o formulário enquanto o modelo carrega
    const fieldset = document.createElement('fieldset');
    fieldset.disabled = true;
    while (compareForm.firstChild) {
        fieldset.appendChild(compareForm.firstChild);
    }
    compareForm.appendChild(fieldset);
    buttonText.textContent = "Carregando modelo...";
    
    try {
        await createPoseLandmarker();
    } catch (error) {
        console.error("❌ Erro crítico ao carregar o modelo MediaPipe:", error);
        alert("Não foi possível carregar o modelo de detecção de pose.");
        buttonText.textContent = "Erro ao carregar";
    }

    // Evento de submit do formulário de comparação
    compareForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const imageFile = document.getElementById('image-to-compare').files[0];

        if (!imageFile) {
            alert("Por favor, selecione uma imagem para análise.");
            return;
        }

        spinner.style.display = 'inline-block';
        buttonText.textContent = 'Analisando...';
        submitButton.disabled = true;
        requestArea.style.display = 'none';
        logArea.style.display = 'none';
        descriptionArea.style.display = 'none';
        feedbackButtonsContainer.classList.add('d-none');

        try {
            // 1. Processa a imagem nova para obter os landmarks
            const imageElement = document.createElement('img');
            imageElement.src = URL.createObjectURL(imageFile);
            
            // Mostra a imagem do usuário na área de resultados imediatamente
            userImageResultEl.src = imageElement.src;

            const landmarkResult = await new Promise((resolve, reject) => {
                imageElement.onload = () => {
                    const result = poseLandmarker.detect(imageElement);
                    URL.revokeObjectURL(imageElement.src);
                    if (result.landmarks.length > 0) {
                        resolve(result);
                    } else {
                        reject(new Error("Nenhuma pose detectada na imagem para análise."));
                    }
                };
                imageElement.onerror = () => reject(new Error("Falha ao carregar a imagem para análise."));
            });

            // 2. Prepara os dados para enviar à API de comparação
            const formData = new FormData();
            formData.append('imageToCompare', imageFile); // Adiciona o arquivo de imagem
            formData.append('newPoseLandmarks', JSON.stringify(landmarkResult));

            // 3. Envia para a API e aguarda o resultado
            console.log("Enviando landmarks para a API de comparação...");
            const response = await fetch('api/find_similar_pose.php', { method: 'POST', body: formData });
            const apiResponse = await response.json();
            
            // Exibe o resultado
            if (apiResponse.success && apiResponse.data.length > 0) {
                // Limpa o log anterior
                logList.innerHTML = '';
                currentComparisonId = apiResponse.comparisonId;

                // Reseta e exibe os botões de feedback se um ID de comparação foi retornado
                if (currentComparisonId) {
                    feedbackButtonsContainer.classList.remove('d-none');
                    feedbackButtonsContainer.querySelectorAll('.feedback-btn').forEach(btn => btn.disabled = false);
                }

                // O melhor resultado é o primeiro da lista (já vem ordenado)
                const bestMatch = apiResponse.data[0];
                const bestScorePercent = (bestMatch.similarity > 0 ? bestMatch.similarity : 0) * 100;

                // Exibe o melhor resultado em destaque
                poseNameResultEl.textContent = bestMatch.poseName;
                similarityScoreEl.textContent = `${bestScorePercent.toFixed(0)}%`;

                // Exibe a imagem de referência correspondente
                referenceImageResultEl.src = bestMatch.imagePath || '';
                referenceImageResultEl.alt = bestMatch.poseName;

                // Define a cor do score com base na similaridade
                if (bestScorePercent > 90) similarityScoreEl.className = "fw-bold text-success";
                else if (bestScorePercent > 75) similarityScoreEl.className = "fw-bold text-warning";
                else similarityScoreEl.className = "fw-bold text-danger";
                
                // Exibe a descrição da pose, se houver
                if (bestMatch.description) {
                    descriptionContent.innerHTML = bestMatch.description;
                    descriptionArea.style.display = 'block';
                }


                // Preenche o log com todos os resultados
                apiResponse.data.forEach(match => {
                    const score = (match.similarity > 0 ? match.similarity : 0) * 100;
                    const imageTag = match.imagePath
                        ? `<img src="${match.imagePath}" class="me-3 rounded" style="width: 60px; height: 60px; object-fit: cover;" alt="${match.poseName}">`
                        : `<div class="me-3 rounded bg-light border d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;"><i class="bi bi-image text-muted"></i></div>`;

                    const listItem = document.createElement('li');
                    listItem.className = 'list-group-item d-flex justify-content-between align-items-center';
                    listItem.innerHTML = `
                        <div class="d-flex align-items-center">
                            ${imageTag}
                            <span class="fw-bold">${match.poseName}</span>
                        </div>
                        <span class="badge bg-primary rounded-pill fs-6">${score.toFixed(1)}%</span>`;
                    logList.appendChild(listItem);
                });

                resultsArea.style.display = 'block'; // Mostra a área de resultados
                logArea.style.display = 'block';
            } else {
                alert("Não foi possível encontrar uma pose similar ou ocorreu um erro: " + (apiResponse.message || 'Nenhuma referência encontrada.'));
            }

        } catch (error) {
            console.error("❌ Erro durante a análise ou comparação:", error);
            alert(error.message || "Ocorreu um erro desconhecido durante a análise.");
        } finally {
            spinner.style.display = 'none';
            buttonText.textContent = 'Encontrar Pose Similar';
            submitButton.disabled = false;
        }
    });

    // Evento para o botão "Fazer uma nova análise"
    newAnalysisBtn.addEventListener('click', () => {
        resultsArea.style.display = 'none';
        requestArea.style.display = 'block';
        compareForm.reset(); // Limpa o formulário para a próxima análise
    });

    // Evento para os botões de feedback
    feedbackButtonsContainer.addEventListener('click', async (event) => {
        const button = event.target.closest('.feedback-btn');
        if (!button || !currentComparisonId) return;

        const feedback = button.dataset.feedback;
        
        // Desabilita os botões para previnir múltiplos cliques
        feedbackButtonsContainer.querySelectorAll('.feedback-btn').forEach(btn => btn.disabled = true);

        try {
            const response = await fetch('api/save_feedback.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    comparisonId: currentComparisonId,
                    feedback: parseInt(feedback, 10)
                })
            });
            const result = await response.json();

            if (result.success) {
                // Confirmação visual para o usuário
                // Apenas desabilita os botões para indicar que o feedback foi recebido.
                console.log('Feedback salvo com sucesso!');
            } else {
                alert('Erro ao salvar feedback: ' + result.message);
                // Reabilita os botões se falhar
                feedbackButtonsContainer.querySelectorAll('.feedback-btn').forEach(btn => btn.disabled = false);
            }
        } catch (error) {
            alert('Erro de comunicação ao salvar feedback.');
            feedbackButtonsContainer.querySelectorAll('.feedback-btn').forEach(btn => btn.disabled = false);
        }
    });
});
