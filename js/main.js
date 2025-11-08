// Importa as classes necessárias do MediaPipe
import { PoseLandmarker, FilesetResolver } from "/imagem/vendor/tasks-vision/vision_bundle.js";

console.log("Módulo main.js carregado.");

document.addEventListener('DOMContentLoaded', async () => {
    console.log("DOM completamente carregado. Iniciando configuração.");
    const uploadForm = document.getElementById('upload-form');
    const referenceList = document.getElementById('reference-list');
    const submitButton = document.getElementById('submit-button');
    const poseImageInput = document.getElementById('pose-image');
    const buttonText = submitButton.querySelector('.button-text');
    const spinner = submitButton.querySelector('.spinner-border');

    let poseLandmarker;

    // Função para inicializar o PoseLandmarker
    const createPoseLandmarker = async () => {
        console.log("Iniciando criação do PoseLandmarker...");
        const vision = await FilesetResolver.forVisionTasks(
            "/imagem/vendor/tasks-vision/wasm"
        );
        poseLandmarker = await PoseLandmarker.createFromOptions(vision, {
            baseOptions: {
                modelAssetPath: `/imagem/vendor/tasks-vision/pose_landmarker_heavy.task`,
                delegate: "GPU"
            },
            runningMode: "IMAGE",
            numPoses: 1 // Vamos focar em detectar uma única pessoa por imagem de referência
        });
        console.log("✅ PoseLandmarker carregado com sucesso.");
        // Habilita o formulário após o carregamento do modelo
        uploadForm.querySelector('fieldset')?.removeAttribute('disabled');
        buttonText.textContent = "Salvar Referência";
    };

    // Desabilita o formulário e mostra o status de carregamento
    const fieldset = document.createElement('fieldset');
    fieldset.disabled = true;
    while (uploadForm.firstChild) {
        fieldset.appendChild(uploadForm.firstChild);
    }
    uploadForm.appendChild(fieldset);
    buttonText.textContent = "Carregando modelo...";
    
    try {
        // Inicia o carregamento do modelo
        await createPoseLandmarker();
    } catch (error) {
        console.error("❌ Erro crítico ao carregar o modelo MediaPipe:", error);
        alert("Não foi possível carregar o modelo de detecção de pose. Verifique sua conexão com a internet e tente recarregar a página.");
        buttonText.textContent = "Erro ao carregar";
    }

    /**
     * Cria e adiciona um card de referência na interface.
     * @param {string} name - O nome da pose.
     * @param {string} imagePath - O caminho do arquivo da imagem salva no servidor.
     */
    const addReferenceCard = (name, imagePath, poseId) => {
        const cardColumn = document.createElement('div');
        cardColumn.className = 'col';
        // Adiciona o ID da pose ao dataset do elemento para a função de exclusão
        cardColumn.dataset.poseId = poseId;

        cardColumn.innerHTML = `
            <div class="card shadow-sm">
                <img src="${imagePath}" class="card-img-top" alt="${name}">
                <div class="card-body">
                    <p class="card-text fw-bold">${name}</p>
                    <div class="d-flex justify-content-end align-items-center">
                        <span class="text-danger delete-btn" title="Excluir">
                            <i class="bi bi-trash3-fill"></i>
                        </span>
                    </div>
                </div>
        `;

        referenceList.prepend(cardColumn);
    };

    // Evento de submit do formulário
    uploadForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        console.log("Formulário enviado. Iniciando processamento...");

        const poseName = document.getElementById('pose-name').value;
        const imageFiles = poseImageInput.files;
        
        if (!poseName || imageFiles.length === 0) {
            alert("Por favor, preencha todos os campos.");
            return;
        }

        if (imageFiles.length > 10) {
            alert("Você pode selecionar no máximo 10 imagens.");
            return;
        }

        // Mostra o spinner e desabilita o botão
        spinner.style.display = 'inline-block';
        buttonText.textContent = 'Processando...';
        submitButton.disabled = true;

        try {
            const allLandmarks = [];

            // 1. Processa cada imagem com o MediaPipe
            for (const file of imageFiles) {
                console.log(`Processando ${file.name}...`);
                const imageElement = document.createElement('img');
                imageElement.src = URL.createObjectURL(file);

                // Usa uma Promise para aguardar o processamento de cada imagem
                const landmarkResult = await new Promise((resolve, reject) => {
                    imageElement.onload = () => {
                        const result = poseLandmarker.detect(imageElement);
                        URL.revokeObjectURL(imageElement.src); // Libera memória
                        if (result.landmarks.length > 0) {
                            resolve(result);
                        } else {
                            // Resolve com um objeto vazio se nenhuma pose for encontrada
                            console.warn(`Nenhuma pose detectada em ${file.name}`);
                            resolve({ landmarks: [], worldLandmarks: [] });
                        }
                    };
                    imageElement.onerror = () => {
                        URL.revokeObjectURL(imageElement.src);
                        reject(new Error(`Falha ao carregar a imagem: ${file.name}`));
                    };
                });
                allLandmarks.push(landmarkResult);
            }

            // 2. Prepara os dados para o upload
            const formData = new FormData();
            formData.append('poseName', poseName);
            // Adiciona cada arquivo ao FormData
            for (const file of imageFiles) {
                formData.append('poseImages[]', file);
            }
            // Adiciona o array de landmarks como uma string JSON
            const landmarkPayload = {
                poseName: poseName,
                // poseId será adicionado pelo PHP
                landmarks: allLandmarks
            };
            formData.append('landmarkData', JSON.stringify(landmarkPayload)); // Manter o stringify aqui, o erro está no PHP

            console.log("Todas as poses detectadas. Enviando dados para o servidor...");
            // 3. Envia para o servidor PHP
            const response = await fetch('api/create_pose.php', { method: 'POST', body: formData });
            const data = await response.json();

            if (data.success) {
                console.log("✅ Sucesso! Resposta do servidor:", data);
                alert(data.message + "\nVocê será redirecionado para a página de edição.");
                // Redireciona para a página de edição da pose recém-criada
                window.location.href = `edit_pose.php?id=${data.data.poseId}`;
            } else {
                console.error("❌ Falha no servidor:", data.message);
                alert('Falha ao salvar no servidor: ' + data.message);
            }
        } catch (error) {
            console.error("❌ Erro no processamento ou comunicação:", error);
            alert('Ocorreu um erro: ' + error.message);
        } finally {
            // Restaura o botão
            spinner.style.display = 'none';
            buttonText.textContent = 'Salvar Referência';
            submitButton.disabled = false;
        }
    });

    // Delegação de evento para os botões de exclusão
    referenceList.addEventListener('click', (event) => {
        // Verifica se o clique foi em um elemento com a classe 'delete-btn' ou em seu ícone filho
        const deleteButton = event.target.closest('.delete-btn');
        if (deleteButton) {
            const cardColumn = deleteButton.closest('.col');
            const poseName = cardColumn.querySelector('.card-text').textContent;
            const poseId = cardColumn.dataset.poseId;

            if (!poseId) {
                alert("Não foi possível identificar a pose para exclusão.");
                return;
            }

            if (confirm(`Tem certeza que deseja excluir a referência "${poseName}"? Esta ação não pode ser desfeita.`)) {
                fetch(`api/delete_pose.php?id=${encodeURIComponent(poseId)}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            cardColumn.remove(); // Remove o card da tela
                            console.log(data.message);
                        } else {
                            alert('Falha ao excluir: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error("Erro ao tentar excluir:", error);
                        alert("Ocorreu um erro de comunicação ao tentar excluir a referência.");
                    });
            }
        }
    });
});
