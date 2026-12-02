<?php
/**
 * includes/consultas.php
 * Funções de banco de dados compartilhadas entre os CRUDs.
 */

/**
 * Lista as categorias de peso (masculinas primeiro, da mais leve à mais pesada).
 * Aqui pode usar query() porque NÃO há dado vindo do usuário na consulta.
 */
function listar_categorias(PDO $pdo): array
{
    return $pdo->query(
        'SELECT id, nome, genero FROM categorias_peso ORDER BY genero, limite_kg'
    )->fetchAll();
}

/**
 * Liga ("bind") todos os parâmetros de um array ao statement.
 * Recebe algo como [':categoria' => 3, ':busca_nome' => '%ana%'].
 * Inteiros viram PARAM_INT; o resto PARAM_STR.
 * Usada para repetir os MESMOS filtros no COUNT(*) e no SELECT paginado.
 */
function bindar_parametros(PDOStatement $stmt, array $params): void
{
    foreach ($params as $nome => $valor) {
        $stmt->bindValue($nome, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
}
