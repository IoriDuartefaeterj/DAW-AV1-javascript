<?php
require_once 'dados.php';

$usuarios = lerDados(FILE_USUARIOS);
$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'GET') {
    if (isset($_GET['id']) && $_GET['id'] !== '') {
        $id = (int)$_GET['id'];
        foreach ($usuarios as $u) {
            if ((int)$u['id'] === $id) {
                responderJson(['usuario' => $u]);
            }
        }
        responderJson(['erro' => 'Usuário não encontrado.'], 404);
    }

    responderJson(['usuarios' => $usuarios]);
}

if ($metodo === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $acao = $input['acao'] ?? '';

    if ($acao === 'excluir') {
        $id = (int)($input['id'] ?? 0);
        $antes = count($usuarios);
        $usuarios = array_filter($usuarios, fn($u) => (int)$u['id'] !== $id);

        if (count($usuarios) === $antes) {
            responderJson(['erro' => 'Usuário não encontrado para exclusão.'], 404);
        }

        salvarDados(FILE_USUARIOS, $usuarios);
        responderJson([
            'mensagem' => 'Usuário excluído com sucesso!',
            'usuarios' => array_values($usuarios)
        ]);
    }

    $nome = trim($input['nome'] ?? '');
    $email = trim($input['email'] ?? '');

    if ($nome === '' || $email === '') {
        responderJson(['erro' => 'Nome e e-mail são obrigatórios.'], 400);
    }

    if ($acao === 'criar') {
        $novoId = count($usuarios) > 0
            ? max(array_map(fn($u) => (int)$u['id'], $usuarios)) + 1
            : 1;

        $novoUsuario = [
            'id' => $novoId,
            'nome' => $nome,
            'email' => $email
        ];
        $usuarios[] = $novoUsuario;
        salvarDados(FILE_USUARIOS, $usuarios);

        responderJson([
            'mensagem' => 'Usuário cadastrado com sucesso!',
            'usuario' => $novoUsuario,
            'usuarios' => $usuarios
        ], 201);
    }

    if ($acao === 'editar') {
        $id = (int)($input['id'] ?? 0);
        $encontrado = false;

        foreach ($usuarios as &$u) {
            if ((int)$u['id'] === $id) {
                $u['nome'] = $nome;
                $u['email'] = $email;
                $encontrado = true;
                break;
            }
        }
        unset($u);

        if (!$encontrado) {
            responderJson(['erro' => 'Usuário não encontrado para edição.'], 404);
        }

        salvarDados(FILE_USUARIOS, $usuarios);
        responderJson([
            'mensagem' => 'Usuário atualizado com sucesso!',
            'usuarios' => $usuarios
        ]);
    }

    responderJson(['erro' => 'Ação inválida.'], 400);
}

responderJson(['erro' => 'Método não permitido.'], 405);
