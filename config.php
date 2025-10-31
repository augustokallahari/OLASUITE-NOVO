<?php
session_start();
include 'db.php';

// CRUD Usuários
if ($_POST['action'] == 'user_create' || $_POST['action'] == 'user_update') {
    $nome = $_POST['nome'];
    $sobrenome = $_POST['sobrenome'];
    $telefone = $_POST['telefone'];
    $email = $_POST['email'];
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    $group_id = $_POST['group_id'];

    if ($_POST['action'] == 'user_create') {
        $stmt = $conn->prepare("INSERT INTO users (name, sobrenome, phone, email, senha, group_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $nome, $sobrenome, $telefone, $email, $senha, $group_id);
    } else {
        $id = $_POST['id'];
        $stmt = $conn->prepare("UPDATE users SET name=?, sobrenome=?, phone=?, email=?, senha=?, group_id=? WHERE id=?");
        $stmt->bind_param("sssssii", $nome, $sobrenome, $telefone, $email, $senha, $group_id, $id);
    }
    $stmt->execute();
    $stmt->close();
    header('Location: config.php');
    exit;
}

if ($_GET['action'] == 'user_delete' && $_GET['id']) {
    $id = $_GET['id'];
    $conn->query("DELETE FROM users WHERE id=$id");
    header('Location: config.php');
    exit;
}

// CRUD Grupos
if ($_POST['action'] == 'group_create' || $_POST['action'] == 'group_update') {
    $nome = $_POST['nome'];

    if ($_POST['action'] == 'group_create') {
        $stmt = $conn->prepare("INSERT INTO groups (nome) VALUES (?)");
        $stmt->bind_param("s", $nome);
    } else {
        $id = $_POST['id'];
        $stmt = $conn->prepare("UPDATE groups SET nome=? WHERE id=?");
        $stmt->bind_param("si", $nome, $id);
    }
    $stmt->execute();
    $stmt->close();
    header('Location: config.php');
    exit;
}

if ($_GET['action'] == 'group_delete' && $_GET['id']) {
    $id = $_GET['id'];
    $conn->query("DELETE FROM groups WHERE id=$id");
    header('Location: config.php');
    exit;
}

// Busca dados
$users = $conn->query("SELECT u.*, g.nome as grupo_nome FROM users u LEFT JOIN groups g ON u.group_id = g.id ORDER BY u.id DESC");
$groups = $conn->query("SELECT * FROM groups ORDER BY nome");
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Configurações do Sistema</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background: #f0f0f0; }
        form { margin-bottom: 20px; }
        input, select { padding: 5px; margin: 5px; }
        button { padding: 5px 10px; background: #075e54; color: white; border: none; cursor: pointer; }
        .edit-btn { background: #007bff; }
        .delete-btn { background: #dc3545; }
        .section { margin-top: 40px; }
    </style>
</head>
<body>
    <h1>Configurações</h1>

    <!-- Usuários -->
    <div class="section">
        <h2>Usuários</h2>
        <form method="POST">
            <input type="hidden" name="action" value="user_create">
            <input type="hidden" id="user_id" name="id" value="">
            <label>Nome: <input type="text" name="nome" required></label><br>
            <label>Sobrenome: <input type="text" name="sobrenome" required></label><br>
            <label>Telefone: <input type="tel" name="telefone" required></label><br>
            <label>Email: <input type="email" name="email" required></label><br>
            <label>Senha: <input type="password" name="senha" required></label><br>
            <label>Grupo: 
                <select name="group_id" required>
                    <option value="">Selecione</option>
                    <?php while($g = $groups->fetch_assoc()): ?>
                        <option value="<?php echo $g['id']; ?>"><?php echo $g['nome']; ?></option>
                    <?php endwhile; $groups->data_seek(0); ?>
                </select>
            </label><br>
            <button type="submit">Salvar Usuário</button>
            <button type="button" onclick="cancelEdit()">Cancelar</button>
        </form>

        <table>
            <tr><th>ID</th><th>Nome Completo</th><th>Telefone</th><th>Email</th><th>Grupo</th><th>Ações</th></tr>
            <?php while($u = $users->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $u['id']; ?></td>
                    <td><?php echo $u['name'] . ' ' . $u['sobrenome']; ?></td>
                    <td><?php echo $u['phone']; ?></td>
                    <td><?php echo $u['email']; ?></td>
                    <td><?php echo $u['grupo_nome']; ?></td>
                    <td>
                        <button class="edit-btn" onclick="editUser(<?php echo $u['id']; ?>, '<?php echo addslashes($u['name']); ?>', '<?php echo addslashes($u['sobrenome']); ?>', '<?php echo $u['phone']; ?>', '<?php echo $u['email']; ?>', '<?php echo $u['group_id']; ?>')">Editar</button>
                        <a href="?action=user_delete&id=<?php echo $u['id']; ?>"><button class="delete-btn">Excluir</button></a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <!-- Grupos -->
    <div class="section">
        <h2>Grupos (Setores)</h2>
        <form method="POST">
            <input type="hidden" name="action" value="group_create">
            <input type="hidden" id="group_id" name="id" value="">
            <label>Nome do Grupo: <input type="text" name="nome" required></label><br>
            <button type="submit">Salvar Grupo</button>
            <button type="button" onclick="cancelEditGroup()">Cancelar</button>
        </form>

        <table>
            <tr><th>ID</th><th>Nome</th><th>Ações</th></tr>
            <?php while($g = $groups->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $g['id']; ?></td>
                    <td><?php echo $g['nome']; ?></td>
                    <td>
                        <button class="edit-btn" onclick="editGroup(<?php echo $g['id']; ?>, '<?php echo addslashes($g['nome']); ?>')">Editar</button>
                        <a href="?action=group_delete&id=<?php echo $g['id']; ?>"><button class="delete-btn">Excluir</button></a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <script>
        function editUser(id, nome, sobrenome, telefone, email, group_id) {
            document.querySelector('input[name="action"]').value = 'user_update';
            document.getElementById('user_id').value = id;
            document.querySelector('input[name="nome"]').value = nome;
            document.querySelector('input[name="sobrenome"]').value = sobrenome;
            document.querySelector('input[name="telefone"]').value = telefone;
            document.querySelector('input[name="email"]').value = email;
            document.querySelector('select[name="group_id"]').value = group_id;
            document.querySelector('input[name="senha"]').value = ''; // Senha nova obrigatória
        }

        function cancelEdit() {
            document.querySelector('form').reset();
            document.querySelector('input[name="action"]').value = 'user_create';
            document.getElementById('user_id').value = '';
        }

        function editGroup(id, nome) {
            document.querySelector('input[name="action"]').value = 'group_update';
            document.getElementById('group_id').value = id;
            document.querySelector('input[name="nome"]').value = nome;
        }

        function cancelEditGroup() {
            document.querySelector('form').reset();
            document.querySelector('input[name="action"]').value = 'group_create';
            document.getElementById('group_id').value = '';
        }
    </script>
    <a href="agent_chat.php">Voltar ao Chat</a>
</body>
</html>