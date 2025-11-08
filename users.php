<?php
// Define as variáveis para o header
$pageTitle = 'Gerenciar Usuários';
$activePage = 'users';
require_once 'admin_header.php';
require_once 'db_connect.php'; // Inclui a conexão com o banco de dados

// Lógica para listar usuários existentes
$existingUsers = [];
$userResult = $conn->query("SELECT id, username, created_at FROM users ORDER BY username ASC");
if ($userResult->num_rows > 0) {
    while($row = $userResult->fetch_assoc()) {
        $existingUsers[] = $row;
    }
}
?>
        <h1 class="mb-4"><?php echo htmlspecialchars($pageTitle); ?></h1>
        <hr class="mb-4">

        <!-- Seção de Gerenciamento de Usuários -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4><i class="bi bi-people-fill me-2"></i>Gerenciar Usuários</h4>
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#userModal" data-action="add">
                        <i class="bi bi-plus-circle"></i> Adicionar Novo Usuário
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Usuário</th>
                                <th>Criado em</th>
                                <th class="text-end">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="user-list">
                            <?php foreach ($existingUsers as $user): ?>
                                <tr data-user-id="<?php echo $user['id']; ?>">
                                    <td><?php echo $user['id']; ?></td>
                                    <td class="username-cell"><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-warning edit-user-btn" data-bs-toggle="modal" data-bs-target="#userModal" data-action="edit" data-username="<?php echo htmlspecialchars($user['username']); ?>">
                                            <i class="bi bi-pencil-fill"></i> Editar
                                        </button>
                                        <button class="btn btn-sm btn-danger delete-user-btn">
                                            <i class="bi bi-trash-fill"></i> Excluir
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <!-- Modal de Usuário (Adicionar/Editar) -->
    <div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="userModalLabel">Adicionar Novo Usuário</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="user-form">
                        <input type="hidden" id="user-action" name="action">
                        <input type="hidden" id="user-id" name="id">
                        <div class="mb-3">
                            <label for="user-username" class="form-label">Nome de Usuário</label>
                            <input type="text" class="form-control" id="user-username" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="user-password" class="form-label">Senha</label>
                            <input type="password" class="form-control" id="user-password" name="password" required>
                            <div class="form-text" id="password-help">Para editar, insira uma nova senha.</div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" form="user-form" class="btn btn-primary">Salvar</button>
                </div>
            </div>
        </div>
    </div>

<?php
require_once 'admin_footer.php';
?>
<!-- Scripts específicos da página de usuários -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const userModal = new bootstrap.Modal(document.getElementById('userModal'));
    const userModalEl = document.getElementById('userModal');
    const userForm = document.getElementById('user-form');
    const userList = document.getElementById('user-list');

    // Configura o modal para Adicionar ou Editar
    userModalEl.addEventListener('show.bs.modal', (event) => {
        const button = event.relatedTarget;
        const action = button.dataset.action;
        const modalTitle = userModalEl.querySelector('.modal-title');
        const usernameInput = document.getElementById('user-username');
        const passwordInput = document.getElementById('user-password');
        const passwordHelp = document.getElementById('password-help');

        document.getElementById('user-action').value = action;
        userForm.reset();

        if (action === 'edit') {
            const userRow = button.closest('tr');
            const userId = userRow.dataset.userId;
            const username = userRow.querySelector('.username-cell').textContent;
            
            modalTitle.textContent = `Editar Usuário: ${username}`;
            usernameInput.value = username;
            passwordInput.required = false; // Senha não é obrigatória na edição
            passwordHelp.style.display = 'block';
            document.getElementById('user-id').value = userId;
        } else {
            modalTitle.textContent = 'Adicionar Novo Usuário';
            usernameInput.readOnly = false;
            passwordInput.required = true;
            passwordHelp.style.display = 'none';
        }
    });

    // Envia o formulário para Adicionar/Editar
    userForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const formData = new FormData(userForm);
        const data = Object.fromEntries(formData.entries());

        // Na edição, se a senha estiver vazia, não a envie
        if (data.action === 'edit' && !data.password) {
            delete data.password;
        }

        try {
            const response = await fetch('user_manager.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await response.json();

            if (result.success) {
                alert(result.message);
                userModal.hide();
                window.location.reload(); // Recarrega para ver a lista atualizada
            } else {
                alert('Erro: ' + result.message);
            }
        } catch (error) {
            alert('Ocorreu um erro de comunicação.');
        }
    });

    // Delegação de evento para Excluir
    userList.addEventListener('click', async (event) => {
        const deleteButton = event.target.closest('.delete-user-btn');
        if (deleteButton) {
            const userRow = deleteButton.closest('tr');
            const userId = userRow.dataset.userId;
            const username = userRow.querySelector('.username-cell').textContent;

            if (confirm(`Tem certeza que deseja excluir o usuário "${username}"?`)) {
                try {
                    const response = await fetch('user_manager.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete', id: userId })
                    });
                    const result = await response.json();

                    if (result.success) {
                        userRow.remove();
                        alert(result.message);
                    } else {
                        alert('Erro: ' + result.message);
                    }
                } catch (error) {
                    alert('Ocorreu um erro de comunicação.');
                }
            }
        }
    });
});
</script>