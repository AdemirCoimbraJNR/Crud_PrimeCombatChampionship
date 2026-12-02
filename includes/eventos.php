<?php
/**
 * includes/eventos.php
 * Coleta e validação dos dados do formulário de eventos.
 * Usado por criar.php e editar.php.
 */

// Reaproveita a função erro_campo(), que já existe em atletas.php
require_once __DIR__ . '/atletas.php';

const CAMPOS_EVENTO = [
    'nome', 'numero_edicao', 'data_evento', 'horario',
    'local', 'cidade', 'pais', 'descricao', 'status',
];

/** Sugere o próximo número de edição (maior atual + 1). */
function proxima_edicao(PDO $pdo): int
{
    return (int) $pdo->query('SELECT COALESCE(MAX(numero_edicao), 0) + 1 FROM eventos')->fetchColumn();
}

/** Valores iniciais do formulário "Novo evento". */
function dados_padrao_evento(PDO $pdo): array
{
    return [
        'nome' => '', 'numero_edicao' => proxima_edicao($pdo),
        'data_evento' => '', 'horario' => '21:00',
        'local' => '', 'cidade' => '', 'pais' => '',
        'descricao' => '', 'status' => 'agendado',
    ];
}

/** Lê do $_POST todos os campos do evento (sem espaços nas pontas). */
function coletar_dados_evento(): array
{
    $dados = [];
    foreach (CAMPOS_EVENTO as $campo) {
        $dados[$campo] = post($campo);
    }
    return $dados;
}

/**
 * Valida os dados do evento. Retorna ['campo' => 'mensagem'];
 * array vazio = tudo certo. $idAtual = id do evento em edição (0 ao criar).
 */
function validar_evento(PDO $pdo, array $d, int $idAtual = 0): array
{
    $erros = [];

    // Nome
    if ($d['nome'] === '') {
        $erros['nome'] = 'Informe o nome do evento.';
    } elseif (mb_strlen($d['nome']) < 3 || mb_strlen($d['nome']) > 120) {
        $erros['nome'] = 'O nome deve ter entre 3 e 120 caracteres.';
    }

    // Número da edição: inteiro positivo e ÚNICO
    if (!validar_inteiro($d['numero_edicao'], 1, 65535)) {
        $erros['numero_edicao'] = 'Informe o número da edição (inteiro entre 1 e 65535).';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM eventos WHERE numero_edicao = :ed AND id <> :id');
        $stmt->bindValue(':ed', (int) $d['numero_edicao'], PDO::PARAM_INT);
        $stmt->bindValue(':id', $idAtual, PDO::PARAM_INT);
        $stmt->execute();
        if ((int) $stmt->fetchColumn() > 0) {
            $erros['numero_edicao'] = 'Já existe um evento com este número de edição.';
        }
    }

    // Data e horário
    if ($d['data_evento'] === '') {
        $erros['data_evento'] = 'Informe a data do evento.';
    } elseif (!validar_data($d['data_evento'])) {
        $erros['data_evento'] = 'Data inválida.';
    }
    if ($d['horario'] === '') {
        $erros['horario'] = 'Informe o horário.';
    } elseif (!validar_hora($d['horario'])) {
        $erros['horario'] = 'Horário inválido (use HH:MM).';
    }

    // Local, cidade e país
    $textos = ['local' => ['Local', 120], 'cidade' => ['Cidade', 80], 'pais' => ['País', 60]];
    foreach ($textos as $campo => [$rotulo, $max]) {
        if ($d[$campo] === '') {
            $erros[$campo] = $rotulo . ': campo obrigatório.';
        } elseif (mb_strlen($d[$campo]) > $max) {
            $erros[$campo] = $rotulo . ' deve ter no máximo ' . $max . ' caracteres.';
        }
    }

    // Descrição (opcional)
    if (mb_strlen($d['descricao']) > 2000) {
        $erros['descricao'] = 'A descrição deve ter no máximo 2000 caracteres.';
    }

    // Status
    if (!valor_permitido($d['status'], STATUS_EVENTO)) {
        $erros['status'] = 'Selecione um status válido.';
    } elseif (!isset($erros['data_evento']) && $d['status'] === 'realizado'
              && $d['data_evento'] > date('Y-m-d')) {
        // Regra de negócio: evento futuro não pode estar "realizado"
        $erros['status'] = 'Um evento com data futura não pode ter o status "realizado".';
    }

    return $erros;
}
