<?php
/**
 * admin/atletas/editar.php
 * EDIÇÃO de atleta (U do CRUD). Endereço: editar.php?id=5
 * Fluxo: GET carrega o atleta -> POST valida -> UPDATE -> redireciona.
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/consultas.php';
require_once __DIR__ . '/../../includes/atletas.php';

exigir_login();

// ---- 1. Validar o ID recebido na URL -------------------------------
$id = id_valido($_GET['id'] ?? null);
if ($id === null) {
    flash('erro', 'Identificador de atleta inválido.');
    redirecionar(BASE_URL . '/admin/atletas/index.php');
}

// ---- 2. Buscar o atleta no banco -----------------------------------
$stmt = $pdo->prepare('SELECT * FROM atletas WHERE id = :id');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$atleta = $stmt->fetch();

if (!$atleta) {
    flash('erro', 'Atleta não encontrado.');
    redirecionar(BASE_URL . '/admin/atletas/index.php');
}

$categorias = listar_categorias($pdo);
$dados      = $atleta;      // GET: o formulário abre com os dados do banco
$erros      = [];

// ---- 3. Processar o envio ------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = coletar_dados_atleta();
    $dados['foto'] = $atleta['foto'];   // mantém a foto atual na pré-visualização

    if (!csrf_valido()) {
        $erros['geral'] = 'Sessão expirada. Recarregue a página e tente novamente.';
    } else {
        $erros = validar_atleta($pdo, $dados, $id);

        $novaFoto  = null;
        $fotoFinal = $atleta['foto'];

        if (!$erros) {
            [$novaFoto, $erroFoto] = enviar_foto($_FILES['foto'] ?? null);
            if ($erroFoto !== null) {
                $erros['foto'] = $erroFoto;
            } elseif ($novaFoto !== null) {
                $fotoFinal = $novaFoto;                       // trocou a foto
            } elseif (post('remover_foto') === '1') {
                $fotoFinal = null;                            // removeu a foto
            }
        }

        if (!$erros) {
            $sql = 'UPDATE atletas SET
                        nome_completo = :nome, apelido = :apelido, nacionalidade = :nacionalidade,
                        data_nascimento = :nascimento, altura_cm = :altura, peso_kg = :peso,
                        categoria_id = :categoria, modalidade = :modalidade,
                        vitorias = :vitorias, derrotas = :derrotas, empates = :empates,
                        nocautes = :nocautes, foto = :foto, status = :status
                    WHERE id = :id';
            try {
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(':nome', $dados['nome_completo'], PDO::PARAM_STR);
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
                $stmt->bindValue(':foto', $fotoFinal, $fotoFinal !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
                $stmt->bindValue(':status', $dados['status'], PDO::PARAM_STR);
                $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                $stmt->execute();

                // Só apaga a foto antiga DEPOIS que o UPDATE deu certo
                if ($fotoFinal !== $atleta['foto']) {
                    apagar_foto($atleta['foto']);
                }

                flash('sucesso', 'Atleta "' . $dados['nome_completo'] . '" atualizado com sucesso!');
                redirecionar(BASE_URL . '/admin/atletas/index.php');
            } catch (PDOException $ex) {
                apagar_foto($novaFoto);   // descarta o upload novo se o UPDATE falhou
                error_log('Erro ao editar atleta: ' . $ex->getMessage());
                $erros['geral'] = ($ex->getCode() === '23000')
                    ? 'Não foi possível salvar: já existe um atleta com este nome e data de nascimento.'
                    : 'Erro ao salvar no banco de dados. Tente novamente.';
            }
        }
    }
}

$tituloPagina = 'Editar atleta';
$menuAtivo    = 'atletas';
$acao         = 'editar.php?id=' . $id;
$textoBotao   = 'Salvar alterações';
$editando     = true;
require __DIR__ . '/../../includes/admin_header.php';
?>

<div class="cabecalho-pagina">
    <h1>Editar atleta</h1>
    <a href="index.php" class="btn btn-secundario">&larr; Voltar</a>
</div>

<?php if (!empty($erros)): ?>
    <div class="alerta alerta-erro" role="alert">
        <?= isset($erros['geral']) ? e($erros['geral']) : 'Corrija os campos destacados abaixo.' ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/form_atleta.php'; ?>

<?php require __DIR__ . '/../../includes/admin_footer.php'; ?>
