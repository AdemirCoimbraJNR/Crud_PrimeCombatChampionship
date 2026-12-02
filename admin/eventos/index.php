<?php
/**
 * admin/eventos/index.php
 * LISTAGEM de eventos (R do CRUD): busca LIKE pelo nome, filtro por status,
 * ordenação por data e paginação.
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/consultas.php';

exigir_login();

// ---- 1. Ler e validar os parâmetros da URL --------------------------
$busca  = mb_substr(get('busca'), 0, 120);
$status = valor_permitido(get('status'), STATUS_EVENTO) ? get('status') : '';

// Whitelist do ORDER BY: o usuário envia a chave, o PHP escolhe o SQL
$ordenacoes = [
    'data_desc' => 'e.data_evento DESC, e.horario DESC',
    'data_asc'  => 'e.data_evento ASC, e.horario ASC',
    'nome_asc'  => 'e.nome ASC',
];
$rotulosOrdem = [
    'data_desc' => 'Data (mais recente primeiro)',
    'data_asc'  => 'Data (mais antiga primeiro)',
    'nome_asc'  => 'Nome (A-Z)',
];
$ordem = get('ordem');
if (!isset($ordenacoes[$ordem])) {
    $ordem = 'data_desc';
}
$orderBy = ordenacao_segura($ordenacoes, $ordem, 'data_desc');

// ---- 2. WHERE dinâmico (valores sempre via bindValue) ---------------
$where  = [];
$params = [];

if ($busca !== '') {
    $where[] = 'e.nome LIKE :busca';
    $params[':busca'] = termo_like($busca);
}
if ($status !== '') {
    $where[] = 'e.status = :status';
    $params[':status'] = $status;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// ---- 3. Total de registros e paginação ------------------------------
$stmt = $pdo->prepare('SELECT COUNT(*) FROM eventos e' . $whereSql);
bindar_parametros($stmt, $params);
$stmt->execute();
$total = (int) $stmt->fetchColumn();

$pag = paginar($total, 8);

// ---- 4. Registros da página atual -----------------------------------
// A subconsulta conta quantas lutas cada evento tem.
$sql = 'SELECT e.id, e.nome, e.numero_edicao, e.data_evento, e.horario,
               e.`local`, e.cidade, e.pais, e.status,
               (SELECT COUNT(*) FROM lutas l WHERE l.evento_id = e.id) AS total_lutas
        FROM eventos e' . $whereSql
     . ' ORDER BY ' . $orderBy
     . ' LIMIT :limite OFFSET :offset';

$stmt = $pdo->prepare($sql);
bindar_parametros($stmt, $params);
$stmt->bindValue(':limite', $pag['por_pagina'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pag['offset'], PDO::PARAM_INT);
$stmt->execute();
$eventos = $stmt->fetchAll();

// ---- 5. Exibir -------------------------------------------------------
$tituloPagina = 'Eventos';
$menuAtivo    = 'eventos';
require __DIR__ . '/../../includes/admin_header.php';
?>

<div class="cabecalho-pagina">
    <h1>Eventos</h1>
    <a href="criar.php" class="btn btn-primario">+ Novo evento</a>
</div>

<form method="get" action="index.php" class="painel filtros filtros-eventos">
    <div class="campo">
        <label for="busca">Buscar pelo nome do evento</label>
        <input type="search" id="busca" name="busca" maxlength="120" value="<?= e($busca) ?>" placeholder="Ex.: Fúria">
    </div>
    <div class="campo">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Todos</option>
            <?php foreach (STATUS_EVENTO as $s): ?>
                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="ordem">Ordenar por</label>
        <select id="ordem" name="ordem">
            <?php foreach ($rotulosOrdem as $chave => $rotulo): ?>
                <option value="<?= e($chave) ?>" <?= $ordem === $chave ? 'selected' : '' ?>><?= e($rotulo) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filtros-botoes">
        <button type="submit" class="btn btn-primario">Filtrar</button>
        <a href="index.php" class="btn btn-secundario">Limpar</a>
    </div>
</form>

<p class="resumo-lista">
    <?= $total ?> evento(s) encontrado(s)
    <?php if ($total > 0): ?> &middot; página <?= $pag['pagina'] ?> de <?= $pag['total_paginas'] ?><?php endif; ?>
</p>

<div class="tabela-wrap">
    <table class="tabela">
        <thead>
            <tr>
                <th>Edição</th>
                <th>Evento</th>
                <th>Data / Hora</th>
                <th>Local</th>
                <th>Lutas</th>
                <th>Status</th>
                <th class="col-acoes">Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$eventos): ?>
            <tr><td colspan="7" class="vazio">Nenhum evento encontrado com os filtros atuais.</td></tr>
        <?php endif; ?>

        <?php foreach ($eventos as $ev): ?>
            <?php
            $totalLutas = (int) $ev['total_lutas'];
            $aviso = 'Excluir o evento ' . $ev['nome'] . '?';
            if ($totalLutas > 0) {
                $aviso .= ' As ' . $totalLutas . ' luta(s) cadastrada(s) nele também serão excluídas.';
            }
            $aviso .= ' Esta ação não pode ser desfeita.';
            ?>
            <tr>
                <td><strong>#<?= (int) $ev['numero_edicao'] ?></strong></td>
                <td><?= e($ev['nome']) ?></td>
                <td><?= e(formatar_data($ev['data_evento'])) ?><br><span class="apelido"><?= e(formatar_hora($ev['horario'])) ?></span></td>
                <td><?= e($ev['local']) ?><br><small class="dica"><?= e($ev['cidade']) ?>, <?= e($ev['pais']) ?></small></td>
                <td><?= $totalLutas ?></td>
                <td><span class="badge badge-<?= e($ev['status']) ?>"><?= e(ucfirst($ev['status'])) ?></span></td>
                <td class="col-acoes">
                    <a class="btn btn-secundario btn-pequeno" href="editar.php?id=<?= (int) $ev['id'] ?>">Editar</a>

                    <form method="post" action="excluir.php" class="form-inline" data-confirmar="<?= e($aviso) ?>">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="id" value="<?= (int) $ev['id'] ?>">
                        <input type="hidden" name="retorno" value="<?= e($_SERVER['QUERY_STRING'] ?? '') ?>">
                        <button type="submit" class="btn btn-perigo btn-pequeno">Excluir</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= renderizar_paginacao($pag) ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
