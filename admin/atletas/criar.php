<?php
/**
 * admin/atletas/criar.php
 * CADASTRO de atleta (C do CRUD).
 * Fluxo: GET mostra o formulário -> POST valida -> INSERT -> redireciona.
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/consultas.php';
require_once __DIR__ . '/../../includes/atletas.php';

exigir_login();

$categorias = listar_categorias($pdo);
$dados      = dados_padrao_atleta();
$erros      = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = coletar_dados_atleta();

    if (!csrf_valido()) {
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $erros = validar_atleta($pdo, $dados);

        // A foto só é salva se o restante estiver válido
        $foto = null;
        if (!$erros) {
            [$foto, $erroFoto] = enviar_foto($_FILES['foto'] ?? null);
            if ($erroFoto !== null) {
                $erros['foto'] = $erroFoto;
            }
        }

        if (!$erros) {
            $sql = 'INSERT INTO atletas
                    (nome_completo, apelido, nacionalidade, data_nascimento, altura_cm, peso_kg,
                     categoria_id, modalidade, vitorias, derrotas, empates, nocautes, foto, status)
                    VALUES
                    (:nome, :apelido, :nacionalidade, :nascimento, :altura, :peso,
                     :categoria, :modalidade, :vitorias, :derrotas, :empates, :nocautes, :foto, :status)';
            try {
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(':nome', $dados['nome_completo'], PDO::PARAM_STR);
                // apelido vazio vira NULL no banco
                $stmt->bindValue(':apelido', $dados['apelido'] !== '' ? $dados['apelido'] : null,
                                 $dados['apelido'] !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $stmt->bindValue(':nacionalidade', $dados['nacionalidade'], PDO::PARAM_STR);
                $stmt->bindValue(':nascimento', $dados['data_nascimento'], PDO::PARAM_STR);
                $stmt->bindValue(':altura', (int) $dados['altura_cm'], PDO::PARAM_INT);
                $stmt->bindValue(':peso', normalizar_decimal($dados['peso_kg']), PDO::PARAM_STR);
                $stmt->bindValue(':categoria', (int) $dados['categoria_id'], PDO::PARAM_INT);
                $stmt->bindValue(':modalidade', $dados['modalidade'], PDO::PARAM_STR);
                $stmt->bindValue(':vitorias', (int) $dados['vitorias'], PDO::PARAM_INT);
                $stmt->bindValue(':derrotas', (int) $dados['derrotas'], PDO::PARAM_INT);
                $stmt->bindValue(':empates', (int) $dados['empates'], PDO::PARAM_INT);
                $stmt->bindValue(':nocautes', $dados['nocautes'] !== '' ? (int) $dados['nocautes'] : null,
                                 $dados['nocautes'] !== '' ? PDO::PARAM_INT : PDO::PARAM_NULL);
                $stmt->bindValue(':foto', $foto, $foto !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $stmt->bindValue(':status', $dados['status'], PDO::PARAM_STR);
                $stmt->execute();

                flash('sucesso', 'Atleta "' . $dados['nome_completo'] . '" cadastrado com sucesso!');
                redirecionar(BASE_URL . '/admin/atletas/index.php');   // Post/Redirect/Get
            } catch (PDOException $ex) {
                apagar_foto($foto);   // não deixa foto órfã se o INSERT falhar
                error_log('Erro ao cadastrar atleta: ' . $ex->getMessage());
                $erros['geral'] = ($ex->getCode() === '23000')
                    ? 'Não foi possível salvar: já existe um atleta com este nome e data de nascimento.'
                    : 'Erro ao salvar no banco de dados. Tente novamente.';
            }
        }
    }
}

$tituloPagina = 'Novo atleta';
$menuAtivo    = 'atletas';
$acao         = 'criar.php';
$textoBotao   = 'Cadastrar atleta';
$editando     = false;
require __DIR__ . '/../../includes/admin_header.php';
?>

<div class="cabecalho-pagina">
    <h1>Novo atleta</h1>
    <a href="index.php" class="btn btn-secundario">&larr; Voltar</a>
</div>

<?php if (!empty($erros)): ?>
    <div class="alerta alerta-erro" role="alert">
        <?= isset($erros['geral']) ? e($erros['geral']) : 'Corrija os campos destacados abaixo.' ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/form_atleta.php'; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
