<?php
require_once 'dados.php';

$perguntas = lerDados(FILE_PERGUNTAS);
$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'GET') {
    // Requisito 6: Listar UMA pergunta (?id=...)
    if (isset($_GET['id']) && $_GET['id'] !== '') {
        $id = (int)$_GET['id'];
        foreach ($perguntas as $p) {
            if ((int)$p['id'] === $id) {
                responderJson(['pergunta' => $p]);
            }
        }
        responderJson(['erro' => 'Pergunta não encontrada.'], 404);
    }

    // Requisito 5: Listar TODAS as perguntas
    responderJson(['perguntas' => $perguntas]);
}

if ($metodo === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $acao = $input['acao'] ?? '';

    // Requisito 7: Excluir pergunta e respostas
    if ($acao === 'excluir') {
        $id = (int)($input['id'] ?? 0);
        $antes = count($perguntas);
        $perguntas = array_filter($perguntas, fn($p) => (int)$p['id'] !== $id);

        if (count($perguntas) === $antes) {
            responderJson(['erro' => 'Pergunta não encontrada para exclusão.'], 404);
        }

        salvarDados(FILE_PERGUNTAS, $perguntas);
        responderJson([
            'mensagem' => 'Pergunta e respostas excluídas com sucesso!',
            'perguntas' => array_values($perguntas)
        ]);
    }

    // Requisitos 1, 2, 3 e 4: Criar / Alterar (múltipla escolha ou texto)
    $tipo = $input['tipo'] ?? 'multipla_escolha';
    $enunciado = trim($input['enunciado'] ?? '');

    if (!in_array($tipo, ['multipla_escolha', 'texto'], true)) {
        responderJson(['erro' => 'Tipo de pergunta inválido.'], 400);
    }

    if ($enunciado === '') {
        responderJson(['erro' => 'O enunciado é obrigatório.'], 400);
    }

    if ($tipo === 'multipla_escolha') {
        $opcoes = array_values(array_map('trim', $input['opcoes'] ?? []));
        $correta = (int)($input['correta'] ?? 0);

        if (count($opcoes) < 2 || in_array('', $opcoes, true)) {
            responderJson(['erro' => 'Preencha todas as opções de múltipla escolha.'], 400);
        }
        if ($correta < 0 || $correta >= count($opcoes)) {
            $correta = 0;
        }

        $dadosPergunta = [
            'tipo' => 'multipla_escolha',
            'enunciado' => $enunciado,
            'opcoes' => $opcoes,
            'correta' => $correta
        ];
    } else {
        $respostaTexto = trim($input['resposta_texto'] ?? '');
        if ($respostaTexto === '') {
            responderJson(['erro' => 'A resposta esperada de texto é obrigatória.'], 400);
        }

        $dadosPergunta = [
            'tipo' => 'texto',
            'enunciado' => $enunciado,
            'resposta_texto' => $respostaTexto
        ];
    }

    if ($acao === 'criar') {
        $novoId = count($perguntas) > 0
            ? max(array_map(fn($p) => (int)$p['id'], $perguntas)) + 1
            : 1;

        $dadosPergunta['id'] = $novoId;
        $perguntas[] = $dadosPergunta;
        salvarDados(FILE_PERGUNTAS, $perguntas);

        responderJson([
            'mensagem' => 'Pergunta criada com sucesso!',
            'pergunta' => $dadosPergunta,
            'perguntas' => $perguntas
        ], 201);
    }

    if ($acao === 'editar') {
        $id = (int)($input['id'] ?? 0);
        $encontrada = false;

        foreach ($perguntas as &$p) {
            if ((int)$p['id'] === $id) {
                $p = array_merge(['id' => $id], $dadosPergunta);
                $encontrada = true;
                break;
            }
        }
        unset($p);

        if (!$encontrada) {
            responderJson(['erro' => 'Pergunta não encontrada para edição.'], 404);
        }

        salvarDados(FILE_PERGUNTAS, $perguntas);
        responderJson([
            'mensagem' => 'Pergunta atualizada com sucesso!',
            'perguntas' => $perguntas
        ]);
    }

    responderJson(['erro' => 'Ação inválida.'], 400);
}

responderJson(['erro' => 'Método não permitido.'], 405);
