<?php
require_once '../check_auth.php'; // Garante que apenas usuários logados podem acessar
require_once '../db_connect.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'Ação inválida.'];
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

switch ($action) {
    case 'add':
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        if (empty($username) || empty($password)) {
            $response['message'] = 'Usuário e senha são obrigatórios.';
            break;
        }

        // Verifica se o usuário já existe
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $response['message'] = 'Este nome de usuário já está em uso.';
            break;
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        $stmt->bind_param("ss", $username, $hashedPassword);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Usuário adicionado com sucesso.';
            $response['user'] = ['id' => $stmt->insert_id, 'username' => $username, 'created_at' => date('Y-m-d H:i:s')];
        } else {
            $response['message'] = 'Erro ao adicionar usuário.';
        }
        break;

    case 'edit':
        $userId = $data['id'] ?? 0;
        $newUsername = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        if (empty($userId) || empty($newUsername)) {
            $response['message'] = 'ID e nome de usuário são obrigatórios.';
            break;
        }

        // Verifica se o novo nome de usuário já está em uso por OUTRO usuário
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->bind_param("si", $newUsername, $userId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $response['message'] = 'Este nome de usuário já está em uso.';
            break;
        }
        $stmt->close();

        // Constrói a query dinamicamente
        $queryParts = [];
        $params = [];
        $types = '';

        $queryParts[] = "username = ?";
        $params[] = $newUsername;
        $types .= 's';

        if (!empty($password)) {
            $queryParts[] = "password = ?";
            $params[] = password_hash($password, PASSWORD_DEFAULT);
            $types .= 's';
        }

        $params[] = $userId;
        $types .= 'i';

        $stmt = $conn->prepare("UPDATE users SET " . implode(', ', $queryParts) . " WHERE id = ?");
        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Usuário atualizado com sucesso.';
        } else {
            $response['message'] = 'Erro ao atualizar o usuário.';
        }
        break;

    case 'delete':
        $userId = $data['id'] ?? 0;
        if (empty($userId)) {
            $response['message'] = 'ID do usuário é obrigatório.';
            break;
        }

        // Prevenção: não permitir excluir o usuário com ID 1 (admin principal)
        if ($userId == 1) {
            $response['message'] = 'Não é permitido excluir o administrador principal.';
            break;
        }

        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        if ($stmt->execute()) {
            $response['success'] = true;
            $response['message'] = 'Usuário excluído com sucesso.';
        } else {
            $response['message'] = 'Erro ao excluir usuário.';
        }
        break;
}

$conn->close();
echo json_encode($response);
?>