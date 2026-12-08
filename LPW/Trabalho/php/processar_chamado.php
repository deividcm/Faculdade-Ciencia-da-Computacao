<?php
require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.html#chamado');
    exit;
}

$nome         = trim($_POST['nome'] ?? '');
$email        = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$telefone     = trim($_POST['telefone'] ?? '');
$tipoProblema = trim($_POST['tipo-problema'] ?? '');
$prioridade   = trim($_POST['prioridade'] ?? '');
$descricao    = trim($_POST['descricao'] ?? '');

$detalheTecnico = '';
if ($tipoProblema === 'hardware') {
    $detalheTecnico = trim($_POST['numero-serie'] ?? '');
} elseif ($tipoProblema === 'software') {
    $detalheTecnico = trim($_POST['sistema-operacional'] ?? '');
} elseif ($tipoProblema === 'rede') {
    $detalheTecnico = trim($_POST['tipo-conexao'] ?? '');
}

$erros = [];

if (mb_strlen($nome) < 3) {
    $erros[] = "O nome deve ter pelo menos 3 caracteres.";
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros[] = "E-mail inválido.";
}
if (strlen(preg_replace('/\D/', '', $telefone)) < 10) {
    $erros[] = "Telefone inválido.";
}
if (!in_array($tipoProblema, ['hardware', 'software', 'rede'])) {
    $erros[] = "Tipo de problema inválido.";
}
if ($detalheTecnico === '') {
    $erros[] = "O detalhe técnico específico da categoria é obrigatório.";
}
if (!in_array($prioridade, ['leve', 'importante', 'critica'])) {
    $erros[] = "Prioridade inválida.";
}
if (mb_strlen($descricao) < 15 || mb_strlen($descricao) > 300) {
    $erros[] = "A descrição deve ter entre 15 e 300 caracteres.";
}

if (!empty($erros)) {
    echo "<h2>Erro ao processar chamado:</h2><ul>";
    foreach ($erros as $erro) {
        echo "<li>" . htmlspecialchars($erro) . "</li>";
    }
    echo "</ul><a href='../index.html#chamado'>Voltar ao formulário</a>";
    exit;
}

try {
    $pdo->beginTransaction();

    $stmtBusca = $pdo->prepare("SELECT id_cliente FROM clientes WHERE email = :email");
    $stmtBusca->execute([':email' => $email]);
    $cliente = $stmtBusca->fetch();

    if ($cliente) {
        $idCliente = $cliente['id_cliente'];

        $stmtAtualiza = $pdo->prepare(
            "UPDATE clientes SET nome = :nome, telefone = :telefone WHERE id_cliente = :id"
        );
        $stmtAtualiza->execute([
            ':nome'     => $nome,
            ':telefone' => $telefone,
            ':id'       => $idCliente
        ]);
    } else {
        $stmtCliente = $pdo->prepare(
            "INSERT INTO clientes (nome, email, telefone) VALUES (:nome, :email, :telefone)"
        );
        $stmtCliente->execute([
            ':nome'     => $nome,
            ':email'    => $email,
            ':telefone' => $telefone
        ]);
        $idCliente = $pdo->lastInsertId();
    }

    $stmtChamado = $pdo->prepare(
        "INSERT INTO chamados (id_cliente, tipo_problema, detalhe_tecnico, prioridade, descricao)
         VALUES (:id_cliente, :tipo_problema, :detalhe_tecnico, :prioridade, :descricao)"
    );
    $stmtChamado->execute([
        ':id_cliente'      => $idCliente,
        ':tipo_problema'   => $tipoProblema,
        ':detalhe_tecnico' => $detalheTecnico,
        ':prioridade'      => $prioridade,
        ':descricao'       => $descricao
    ]);

    $idChamadoGerado = $pdo->lastInsertId();
    $pdo->commit();

    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <title>Chamado Registrado - F1X TH1S</title>
        <link rel="stylesheet" href="../css/style.css">
    </head>
    <body>
        <div class="container" style="justify-content: center; align-items: center; background-color: rgb(209, 42, 76);">
            <div style="background-color: rgb(0, 163, 163); color: white; padding: 40px; border-radius: 20px; max-width: 500px; text-align: center;">
                <h2>Chamado #<?= htmlspecialchars($idChamadoGerado) ?> Registrado!</h2>
                <p style="margin: 20px 0;">Olá, <strong><?= htmlspecialchars($nome) ?></strong>. Recebemos sua solicitação de suporte para <strong><?= strtoupper(htmlspecialchars($tipoProblema)) ?></strong>.</p>
                <p style="margin-bottom: 25px;">Detalhe registrado: <em><?= htmlspecialchars($detalheTecnico) ?></em></p>
                <div class="container-botao">
                    <a class="botao-nav" href="../index.html#chamado">Abrir Novo Chamado</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php

} catch (Exception $e) {
    $pdo->rollBack();
    die("Falha ao salvar chamado no banco de dados: " . $e->getMessage());
}
