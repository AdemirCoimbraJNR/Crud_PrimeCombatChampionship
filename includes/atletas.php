<?php
/**
 * includes/atletas.php
 * Coleta e validação dos dados do formulário de atletas.
 * Usado por criar.php e editar.php (evita repetir o código).
 */

// Campos que vêm do formulário (a foto é tratada à parte, via $_FILES)
const CAMPOS_ATLETA = [
    'nome_completo', 'apelido', 'nacionalidade', 'data_nascimento',
    'altura_cm', 'peso_kg', 'categoria_id', 'modalidade',
    'vitorias', 'derrotas', 'empates', 'nocautes', 'status',
];

/** Valores iniciais do formulário "Novo atleta". */
function dados_padrao_atleta(): array
{
    return [
        'nome_completo' => '', 'apelido' => '', 'nacionalidade' => '',
        'data_nascimento' => '', 'altura_cm' => '', 'peso_kg' => '',
        'categoria_id' => '', 'modalidade' => 'MMA',
        'vitorias' => 0, 'derrotas' => 0, 'empates' => 0, 'nocautes' => '',
        'status' => 'ativo', 'foto' => null,
    ];
}

/** Lê do $_POST todos os campos do atleta (já sem espaços nas pontas). */
function coletar_dados_atleta(): array
{
    $dados = [];
    foreach (CAMPOS_ATLETA as $campo) {
        $dados[$campo] = post($campo);
    }
    return $dados;
}

/**
 * Valida os dados. Retorna um array de erros no formato
 * ['campo' => 'mensagem']. Array vazio = tudo certo.
 * $idAtual: id do atleta sendo editado (0 ao criar), usado na
 * checagem de duplicidade para o atleta não "duplicar com ele mesmo".
 */
function validar_atleta(PDO $pdo, array $d, int $idAtual = 0): array
{
    $erros = [];

    // Nome completo
    if ($d['nome_completo'] === '') {
        $erros['nome_completo'] = 'Informe o nome completo.';
    } elseif (mb_strlen($d['nome_completo']) < 3 || mb_strlen($d['nome_completo']) > 120) {
        $erros['nome_completo'] = 'O nome deve ter entre 3 e 120 caracteres.';
    }

    // Apelido (opcional)
    if (mb_strlen($d['apelido']) > 60) {
        $erros['apelido'] = 'O apelido deve ter no máximo 60 caracteres.';
    }

    // Nacionalidade
    if ($d['nacionalidade'] === '') {
        $erros['nacionalidade'] = 'Informe a nacionalidade.';
    } elseif (mb_strlen($d['nacionalidade']) > 60) {
        $erros['nacionalidade'] = 'A nacionalidade deve ter no máximo 60 caracteres.';
    }

    // Data de nascimento
    if ($d['data_nascimento'] === '') {
        $erros['data_nascimento'] = 'Informe a data de nascimento.';
    } elseif (!validar_data($d['data_nascimento'])) {
        $erros['data_nascimento'] = 'Data de nascimento inválida.';
    } elseif ($d['data_nascimento'] > date('Y-m-d')) {
        $erros['data_nascimento'] = 'A data de nascimento não pode estar no futuro.';
    } else {
        $idade = calcular_idade($d['data_nascimento']);
        if ($idade < 18 || $idade > 65) {
            $erros['data_nascimento'] = 'O atleta deve ter entre 18 e 65 anos.';
        }
    }

    // Altura e peso
    if (!validar_inteiro($d['altura_cm'], 100, 250)) {
        $erros['altura_cm'] = 'Informe a altura em cm (número inteiro entre 100 e 250).';
    }
    if (!validar_decimal($d['peso_kg'], 40, 200)) {
        $erros['peso_kg'] = 'Informe o peso em kg (entre 40 e 200).';
    }

    // Categoria: precisa ser um ID válido E existir no banco
    $categoriaId = id_valido($d['categoria_id']);
    if ($categoriaId === null) {
        $erros['categoria_id'] = 'Selecione a categoria de peso.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM categorias_peso WHERE id = :id');
        $stmt->bindValue(':id', $categoriaId, PDO::PARAM_INT);
        $stmt->execute();
        if ((int) $stmt->fetchColumn() === 0) {
            $erros['categoria_id'] = 'Categoria de peso inexistente.';
        }
    }

    // Modalidade e status (ENUMs)
    if (!valor_permitido($d['modalidade'], MODALIDADES)) {
        $erros['modalidade'] = 'Selecione uma modalidade válida.';
    }
    if (!valor_permitido($d['status'], STATUS_ATLETA)) {
        $erros['status'] = 'Selecione uma situação válida.';
    }

    // Cartel: números inteiros >= 0
    $rotulos = ['vitorias' => 'Vitórias', 'derrotas' => 'Derrotas',
                'empates' => 'Empates', 'nocautes' => 'Nocautes'];
    foreach ($rotulos as $campo => $rotulo) {
        // Nocautes é opcional: vazio = "sem dado" (gravado como NULL)
        if ($campo === 'nocautes' && $d[$campo] === '') {
            continue;
        }
        if (!validar_inteiro($d[$campo], 0, 999)) {
            $erros[$campo] = $rotulo . ': informe um número inteiro entre 0 e 999.';
        }
    }
    if (!isset($erros['vitorias']) && !isset($erros['nocautes'])
        && $d['nocautes'] !== '' && (int) $d['nocautes'] > (int) $d['vitorias']) {
        $erros['nocautes'] = 'Nocautes não pode ser maior que o número de vitórias.';
    }

    // Duplicidade: mesmo nome + mesma data de nascimento (outro registro)
    if (!isset($erros['nome_completo']) && !isset($erros['data_nascimento'])) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM atletas
             WHERE nome_completo = :nome AND data_nascimento = :nasc AND id <> :id'
        );
        $stmt->bindValue(':nome', $d['nome_completo'], PDO::PARAM_STR);
        $stmt->bindValue(':nasc', $d['data_nascimento'], PDO::PARAM_STR);
        $stmt->bindValue(':id', $idAtual, PDO::PARAM_INT);
        $stmt->execute();
        if ((int) $stmt->fetchColumn() > 0) {
            $erros['nome_completo'] = 'Já existe um atleta com este nome e esta data de nascimento.';
        }
    }

    return $erros;
}

/** Mostra a mensagem de erro de um campo (ou nada, se não houver erro). */
function erro_campo(array $erros, string $campo): string
{
    return isset($erros[$campo])
        ? '<span class="erro-campo">' . e($erros[$campo]) . '</span>'
        : '';
}
