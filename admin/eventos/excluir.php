<?php
/**
 * admin/eventos/excluir.php
 * EXCLUSÃO de evento (D do CRUD). Só aceita POST com token CSRF.
 * As lutas do evento são apagadas junto (FK com ON DELETE CASCADE).
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

exigir_login();

$voltar = BASE_URL . '/admin/eventos/index.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar($voltar);
}

// Recupera os filtros da listagem (só chaves conhecidas)
parse_str(post('retorno'), $filtros);
$filtros = array_filter(
    array_intersect_key($filtros, array_flip(['busca', 'status', 'ordem', 'pagina'])),
    'is_string'
);
if ($filtros) {
    $voltar .= '?' . http_build_query($filtros);
}

if (!csrf_valido()) {
    flash('erro', 'Sessão expirada. Tente novamente.');
    redirecionar($voltar);
}

$id = id_valido($_POST['id'] ?? null);
if ($id === null) {
    flash('erro', 'Identificador de evento inválido.');
    redirecionar($voltar);
}

// Confirma que o evento existe e conta suas lutas (para a mensagem final)
$stmt = $pdo->prepare(
    'SELECT e.nome, (SELECT COUNT(*) FROM lutas l WHERE l.evento_id = e.id) AS total_lutas
     FROM eventos e WHERE e.id = :id'
);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$evento = $stmt->fetch();

if (!$evento) {
    flash('erro', 'Evento não encontrado (talvez já tenha sido excluído).');
    redirecionar($voltar);
}

try {
    $stmt = $pdo->prepare('DELETE FROM eventos WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    $msg = 'Evento "' . $evento['nome'] . '" excluído com sucesso.';
    if ((int) $evento['total_lutas'] > 0) {
        $msg .= ' ' . (int) $evento['total_lutas'] . ' luta(s) vinculada(s) também foi(ram) excluída(s).';
    }
    flash('sucesso', $msg);
} catch (PDOException $ex) {
    error_log('Erro ao excluir evento: ' . $ex->getMessage());
    flash('erro', 'Erro ao excluir o evento. Tente novamente.');
}

redirecionar($voltar);
