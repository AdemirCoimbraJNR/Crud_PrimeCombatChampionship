<?php
/**
 * admin/eventos/editar.php
 * EDIÇÃO de evento (U do CRUD). Endereço: editar.php?id=3
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/consultas.php';
require_once __DIR__ . '/../../includes/eventos.php';

exigir_login();

// ---- 1. Validar o ID da URL -----------------------------------------
$id = id_valido($_GET['id'] ?? null);
if ($id === null) {
    flash('erro', 'Identificador de evento inválido.');
    redirecionar(BASE_URL . '/admin/eventos/index.php');
}

// ---- 2. Buscar o evento ----------------------------------------------
$stmt = $pdo->prepare('SELECT * FROM eventos WHERE id = :id');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$evento = $stmt->fetch();

if (!$evento) {
    flash('erro', 'Evento não encontrado.');
    redirecionar(BASE_URL . '/admin/eventos/index.php');
}

// GET: o formulário abre com os dados do banco (horário sem os segundos)
$dados = $evento;
$dados['horario']   = formatar_hora($evento['horario']);
$dados['descricao'] = (string) $evento['descricao'];
$erros = [];

// ---- 3. Processar o envio --------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = coletar_dados_evento();

    if (!csrf_valido()) {
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $erros = validar_evento($pdo, $dados, $id);

        if (!$erros) {
            $sql = 'UPDATE eventos SET
                        nome = :nome, numero_edicao = :edicao, data_evento = :data,
                        horario = :horario, `local` = :local, cidade = :cidade,
                        pais = :pais, descricao = :descricao, status = :status
                    WHERE id = :id';
            try {
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(':nome', $dados['nome'], PDO::PARAM_STR);
                $stmt->bindValue(':edicao', (int) $dados['numero_edicao'], PDO::PARAM_INT);
                $stmt->bindValue(':data', $dados['data_evento'], PDO::PARAM_STR);
                $stmt->bindValue(':horario', $dados['horario'], PDO::PARAM_STR);
                $stmt->bindValue(':local', $dados['local'], PDO::PARAM_STR);
                $stmt->bindValue(':cidade', $dados['cidade'], PDO::PARAM_STR);
                $stmt->bindValue(':pais', $dados['pais'], PDO::PARAM_STR);
                $stmt->bindValue(':descricao', $dados['descricao'] !== '' ? $dados['descricao'] : null,
                                 $dados['descricao'] !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $stmt->bindValue(':status', $dados['status'], PDO::PARAM_STR);
                $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                $stmt->execute();

                flash('sucesso', 'Evento "' . $dados['nome'] . '" atualizado com sucesso!');
                redirecionar(BASE_URL . '/admin/eventos/index.php');
            } catch (PDOException $ex) {
                error_log('Erro ao editar evento: ' . $ex->getMessage());
                $erros['geral'] = ($ex->getCode() === '23000')
                    ? 'Não foi possível salvar: já existe um evento com este número de edição.'
                    : 'Erro ao salvar no banco de dados. Tente novamente.';
            }
        }
    }
}

$tituloPagina = 'Editar evento';
$menuAtivo    = 'eventos';
$acao         = 'editar.php?id=' . $id;
$textoBotao   = 'Salvar alterações';
require __DIR__ . '/../../includes/admin_header.php';
?>

<div class="cabecalho-pagina">
    <h1>Editar evento</h1>
    <a href="index.php" class="btn btn-secundario">&larr; Voltar</a>
</div>

<?php if (!empty($erros)): ?>
    <div class="alerta alerta-erro" role="alert">
        <?= isset($erros['geral']) ? e($erros['geral']) : 'Corrija os campos destacados abaixo.' ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/form_evento.php'; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
