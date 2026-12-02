<?php
/**
 * admin/eventos/criar.php
 * CADASTRO de evento (C do CRUD).
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/consultas.php';
require_once __DIR__ . '/../../includes/eventos.php';

exigir_login();

$dados = dados_padrao_evento($pdo);
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = coletar_dados_evento();

    if (!csrf_valido()) {
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $erros = validar_evento($pdo, $dados);

        if (!$erros) {
            $sql = 'INSERT INTO eventos
                    (nome, numero_edicao, data_evento, horario, `local`, cidade, pais, descricao, status)
                    VALUES
                    (:nome, :edicao, :data, :horario, :local, :cidade, :pais, :descricao, :status)';
            try {
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(':nome', $dados['nome'], PDO::PARAM_STR);
                $stmt->bindValue(':edicao', (int) $dados['numero_edicao'], PDO::PARAM_INT);
                $stmt->bindValue(':data', $dados['data_evento'], PDO::PARAM_STR);
                $stmt->bindValue(':horario', $dados['horario'], PDO::PARAM_STR);
                $stmt->bindValue(':local', $dados['local'], PDO::PARAM_STR);
                $stmt->bindValue(':cidade', $dados['cidade'], PDO::PARAM_STR);
                $stmt->bindValue(':pais', $dados['pais'], PDO::PARAM_STR);
                // descrição vazia vira NULL no banco
                $stmt->bindValue(':descricao', $dados['descricao'] !== '' ? $dados['descricao'] : null,
                                 $dados['descricao'] !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $stmt->bindValue(':status', $dados['status'], PDO::PARAM_STR);
                $stmt->execute();

                flash('sucesso', 'Evento "' . $dados['nome'] . '" cadastrado com sucesso!');
                redirecionar(BASE_URL . '/admin/eventos/index.php');   // Post/Redirect/Get
            } catch (PDOException $ex) {
                error_log('Erro ao cadastrar evento: ' . $ex->getMessage());
                $erros['geral'] = ($ex->getCode() === '23000')
                    ? 'Não foi possível salvar: já existe um evento com este número de edição.'
                    : 'Erro ao salvar no banco de dados. Tente novamente.';
            }
        }
    }
}

$tituloPagina = 'Novo evento';
$menuAtivo    = 'eventos';
$acao         = 'criar.php';
$textoBotao   = 'Cadastrar evento';
require __DIR__ . '/../../includes/admin_header.php';
?>

<div class="cabecalho-pagina">
    <h1>Novo evento</h1>
    <a href="index.php" class="btn btn-secundario">&larr; Voltar</a>
</div>

<?php if (!empty($erros)): ?>
    <div class="alerta alerta-erro" role="alert">
        <?= isset($erros['geral']) ? e($erros['geral']) : 'Corrija os campos destacados abaixo.' ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/form_evento.php'; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
