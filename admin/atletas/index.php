<?php
/**
 * admin/atletas/index.php
 * LISTAGEM de atletas (R do CRUD) com busca LIKE, filtros, ordenação e paginação.
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/consultas.php';

exigir_login();

// ---------------------------------------------------------------
// 1. Ler e validar os parâmetros da URL (GET)
// ---------------------------------------------------------------
$busca = mb_substr(get('busca'), 0, 60);
$categoriaId = id_valido(get('categoria'));                 // int ou null
$status = valor_permitido(get('status'), STATUS_ATLETA) ? get('status') : '';

// Chave enviada pelo usuário => trecho SQL fixo (whitelist do ORDER BY)
$ordenacoes = [
    'nome_asc'      => 'a.nome_completo ASC',
    'nome_desc'     => 'a.nome_completo DESC',
    'vitorias_desc' => 'a.vitorias DESC, a.nome_completo ASC',
    'vitorias_asc'  => 'a.vitorias ASC, a.nome_completo ASC',
    'recentes'      => 'a.criado_em DESC, a.id DESC',
    'antigos'       => 'a.criado_em ASC, a.id ASC',
];
$rotulosOrdem = [
    'nome_asc'      => 'Nome (A-Z)',
    'nome_desc'     => 'Nome (Z-A)',
    'vitorias_desc' => 'Mais vitórias',
    'vitorias_asc'  => 'Menos vitórias',
    'recentes'      => 'Cadastro mais recente',
    'antigos'       => 'Cadastro mais antigo',
];
$ordem = get('ordem');
if (!isset($ordenacoes[$ordem])) {
    $ordem = 'nome_asc';
}
$orderBy = ordenacao_segura($ordenacoes, $ordem, 'nome_asc');

// ---------------------------------------------------------------
// 2. Montar o WHERE dinamicamente (só entra o filtro que foi usado)
//    Os VALORES vão em $params (bindValue); o SQL só recebe
//    trechos fixos escritos por nós.
// ---------------------------------------------------------------
$where  = [];
$params = [];

if ($busca !== '') {
    // Dois nomes de parâmetro (com emulate_prepares desligado não se repete o mesmo)
    $where[] = '(a.nome_completo LIKE :busca_nome OR a.apelido LIKE :busca_apelido)';
    $params[':busca_nome']    = termo_like($busca);
    $params[':busca_apelido'] = termo_like($busca);
}
if ($categoriaId !== null) {
    $where[] = 'a.categoria_id = :categoria';
    $params[':categoria'] = $categoriaId;
}
if ($status !== '') {
    $where[] = 'a.status = :status';
    $params[':status'] = $status;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$sqlBase  = ' FROM atletas a INNER JOIN categorias_peso c ON c.id = a.categoria_id';

// ---------------------------------------------------------------
// 3. Contar o total (com os mesmos filtros) e calcular a paginação
// ---------------------------------------------------------------
$stmt = $pdo->prepare('SELECT COUNT(*)' . $sqlBase . $whereSql);
bindar_parametros($stmt, $params);
$stmt->execute();
$total = (int) $stmt->fetchColumn();

$pag = paginar($total, 8);   // 8 atletas por página

// ---------------------------------------------------------------
// 4. Buscar apenas os registros da página atual (LIMIT / OFFSET)
// ---------------------------------------------------------------
$sql = 'SELECT a.id, a.nome_completo, a.apelido, a.modalidade, a.vitorias, a.derrotas,
               a.empates, a.status, a.foto, c.nome AS categoria'
     . $sqlBase . $whereSql
     . ' ORDER BY ' . $orderBy
     . ' LIMIT :limite OFFSET :offset';

$stmt = $pdo->prepare($sql);
bindar_parametros($stmt, $params);
$stmt->bindValue(':limite', $pag['por_pagina'], PDO::PARAM_INT);
$stmt->bindValue(':offset', $pag['offset'], PDO::PARAM_INT);
$stmt->execute();
$atletas = $stmt->fetchAll();

$categorias = listar_categorias($pdo);

// ---------------------------------------------------------------
// 5. Exibir
// ---------------------------------------------------------------
$tituloPagina = 'Atletas';
$menuAtivo    = 'atletas';
require __DIR__ . '/../../includes/admin_header.php';
?>

<div class="cabecalho-pagina">
    <h1>Atletas</h1>
    <a href="criar.php" class="btn btn-primario">+ Novo atleta</a>
</div>

<form method="get" action="index.php" class="painel filtros">
    <div class="campo">
        <label for="busca">Buscar por nome ou apelido</label>
        <input type="search" id="busca" name="busca" maxlength="60" value="<?= e($busca) ?>" placeholder="Ex.: Trovão">
    </div>
    <div class="campo">
        <label for="categoria">Categoria</label>
        <select id="categoria" name="categoria">
            <option value="">Todas</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $categoriaId === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['nome']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="status">Situação</label>
        <select id="status" name="status">
            <option value="">Todas</option>
            <?php foreach (STATUS_ATLETA as $s): ?>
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
    <?= $total ?> atleta(s) encontrado(s)
    <?php if ($total > 0): ?> &middot; página <?= $pag['pagina'] ?> de <?= $pag['total_paginas'] ?><?php endif; ?>
</p>

<div class="tabela-wrap">
    <table class="tabela">
        <thead>
            <tr>
                <th>Foto</th>
                <th>Atleta</th>
                <th>Categoria</th>
                <th>Modalidade</th>
                <th>Cartel (V-D-E)</th>
                <th>Situação</th>
                <th class="col-acoes">Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$atletas): ?>
            <tr><td colspan="7" class="vazio">Nenhum atleta encontrado com os filtros atuais.</td></tr>
        <?php endif; ?>

        <?php foreach ($atletas as $a): ?>
            <tr>
                <td><img class="foto-mini" src="<?= e(foto_url($a['foto'])) ?>" alt="Foto de <?= e($a['nome_completo']) ?>"></td>
                <td>
                    <strong><?= e($a['nome_completo']) ?></strong>
                    <?php if ($a['apelido'] !== null && $a['apelido'] !== ''): ?>
                        <br><span class="apelido">&ldquo;<?= e($a['apelido']) ?>&rdquo;</span>
                    <?php endif; ?>
                </td>
                <td><?= e($a['categoria']) ?></td>
                <td><?= e($a['modalidade']) ?></td>
                <td><?= e(formatar_cartel($a)) ?></td>
                <td><span class="badge badge-<?= e($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td>
                <td class="col-acoes">
                    <a class="btn btn-secundario btn-pequeno" href="editar.php?id=<?= (int) $a['id'] ?>">Editar</a>

                    <!-- Exclusão sempre por POST + token CSRF; o JS pede confirmação -->
                    <form method="post" action="excluir.php" class="form-inline"
                          data-confirmar="Excluir o atleta <?= e($a['nome_completo']) ?>? Esta ação não pode ser desfeita.">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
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
