<?php
/**
 * admin/atletas/excluir.php
 * EXCLUSÃO de atleta (D do CRUD). Não tem tela: só processa o POST
 * enviado pelo botão "Excluir" da listagem e redireciona de volta.
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

exigir_login();

$voltar = BASE_URL . '/admin/atletas/index.php';

// Excluir nunca por link (GET): só POST com token CSRF
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar($voltar);
}

// Recupera os filtros da listagem (só chaves conhecidas) para voltar à mesma página
parse_str(post('retorno'), $filtros);
$filtros = array_filter(
    array_intersect_key($filtros, array_flip(['busca', 'categoria', 'status', 'ordem', 'pagina'])),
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
    flash('erro', 'Identificador de atleta inválido.');
    redirecionar($voltar);
}

// Busca o atleta (para saber a foto e confirmar que existe)
$stmt = $pdo->prepare('SELECT nome_completo, foto FROM atletas WHERE id = :id');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$atleta = $stmt->fetch();

if (!$atleta) {
    flash('erro', 'Atleta não encontrado (talvez já tenha sido excluído).');
    redirecionar($voltar);
}

try {
    $stmt = $pdo->prepare('DELETE FROM atletas WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    apagar_foto($atleta['foto']);
    flash('sucesso', 'Atleta "' . $atleta['nome_completo'] . '" excluído com sucesso.');
} catch (PDOException $ex) {
    // 23000 = violação de chave estrangeira: o atleta tem lutas cadastradas
    if ($ex->getCode() === '23000') {
        flash('erro', 'Não é possível excluir "' . $atleta['nome_completo']
            . '": ele participa de lutas. Remova as lutas antes ou marque o atleta como inativo.');
    } else {
        error_log('Erro ao excluir atleta: ' . $ex->getMessage());
        flash('erro', 'Erro ao excluir o atleta. Tente novamente.');
    }
}

redirecionar($voltar);
