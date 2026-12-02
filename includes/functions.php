<?php
/**
 * includes/functions.php
 * Funções reutilizáveis de todo o projeto PCC.
 * Incluir com:  require_once __DIR__ . '/../includes/functions.php';
 */

// =====================================================================
// 1. CONFIGURAÇÕES GERAIS E SESSÃO
// =====================================================================

// Caminho do projeto na URL. Se um dia você trocar a pasta ou usar a
// porta 8080, só este valor muda (a porta não faz parte dele).
const BASE_URL = '/prime-combat-championship';

// Pasta física das fotos dos atletas e tamanho máximo do upload (2 MB)
const PASTA_FOTOS  = __DIR__ . '/../assets/images/atletas/';
const FOTO_MAX_BYTES = 2 * 1024 * 1024;

// Listas de valores permitidos. Espelham os ENUMs do banco e servem
// para validar o que vem do formulário (nunca confie no navegador).
const MODALIDADES     = ['MMA', 'Muay Thai', 'Jiu-Jitsu', 'Boxe', 'Wrestling', 'Judô', 'Karatê'];
const STATUS_ATLETA   = ['ativo', 'inativo'];
const STATUS_EVENTO   = ['agendado', 'realizado', 'cancelado'];
const RESULTADOS_LUTA = ['agendada', 'atleta1', 'atleta2', 'empate', 'sem_resultado'];
const METODOS_LUTA    = ['KO', 'TKO', 'Finalização', 'Decisão unânime',
                         'Decisão dividida', 'Decisão técnica', 'Desqualificação'];

// Inicia a sessão (necessária para login, mensagens flash e token CSRF)
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,      // JavaScript não consegue ler o cookie da sessão
        'samesite' => 'Lax',     // reduz risco de CSRF
    ]);
    session_start();
}

// =====================================================================
// 2. SAÍDA SEGURA E NAVEGAÇÃO
// =====================================================================

/**
 * Atalho para htmlspecialchars(). Use em TODO dado que vai para o HTML:
 *   <?= e($atleta['nome_completo']) ?>
 * Evita XSS (alguém cadastrar <script> como nome, por exemplo).
 */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/** Redireciona e encerra o script. Chamar ANTES de qualquer HTML. */
function redirecionar(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// =====================================================================
// 3. MENSAGENS DE SUCESSO / ERRO (FLASH)
// =====================================================================

/**
 * Guarda uma mensagem na sessão para ser exibida UMA vez, na próxima página.
 * Tipos: 'sucesso', 'erro', 'aviso'.
 * Usada junto com o padrão Post/Redirect/Get.
 */
function flash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

/** Devolve o HTML das mensagens pendentes e as apaga da sessão. */
function exibir_flash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $html = '';
    foreach ($_SESSION['flash'] as $m) {
        $html .= '<div class="alerta alerta-' . e($m['tipo']) . '" role="alert">'
               . e($m['mensagem']) . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

// =====================================================================
// 4. PROTEÇÃO CSRF (formulários POST)
// =====================================================================

/** Gera (uma vez por sessão) um token aleatório. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Campo oculto para colocar dentro de todo <form method="post">. */
function csrf_campo(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Confere se o token enviado é o mesmo da sessão. */
function csrf_valido(): bool
{
    $enviado = $_POST['csrf_token'] ?? '';
    return is_string($enviado)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $enviado);
}

// =====================================================================
// 5. LOGIN DO PAINEL ADMIN
// =====================================================================

function admin_logado(): bool
{
    return !empty($_SESSION['admin_id']);
}

/** Colocar no topo de toda página do admin (exceto login.php). */
function exigir_login(): void
{
    if (!admin_logado()) {
        flash('aviso', 'Faça login para acessar o painel.');
        redirecionar(BASE_URL . '/admin/login.php');
    }
}

/** Grava o usuário na sessão. Gera novo ID de sessão (evita session fixation). */
function fazer_login(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id']   = (int) $usuario['id'];
    $_SESSION['admin_nome'] = $usuario['nome'];
}

function fazer_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// =====================================================================
// 6. LEITURA E VALIDAÇÃO DE DADOS
// =====================================================================

/** Lê um campo do POST já sem espaços nas pontas. */
function post(string $campo): string
{
    $v = $_POST[$campo] ?? '';
    return is_string($v) ? trim($v) : '';
}

/** Lê um parâmetro da URL (GET) já sem espaços nas pontas. */
function get(string $campo): string
{
    $v = $_GET[$campo] ?? '';
    return is_string($v) ? trim($v) : '';
}

/** Valida um ID: devolve o inteiro (>= 1) ou null se for inválido. */
function id_valido($valor): ?int
{
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

/** Inteiro dentro de um intervalo? ("12" ok; "12.5", "abc" e "" não). */
function validar_inteiro($valor, int $min = 0, int $max = PHP_INT_MAX): bool
{
    return filter_var($valor, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => $min, 'max_range' => $max]]) !== false;
}

/** Aceita vírgula ou ponto ("70,5" ou "70.5") e confere o intervalo. */
function validar_decimal($valor, float $min, float $max): bool
{
    $v = str_replace(',', '.', trim((string) $valor));
    return $v !== '' && is_numeric($v) && (float) $v >= $min && (float) $v <= $max;
}

/** Converte "70,5" em 70.5 (use depois de validar_decimal). */
function normalizar_decimal($valor): float
{
    return (float) str_replace(',', '.', trim((string) $valor));
}

/** Data no formato AAAA-MM-DD e que realmente exista (rejeita 2025-02-30). */
function validar_data(string $data): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $data);
    return $d !== false && $d->format('Y-m-d') === $data;
}

/** Hora HH:MM ou HH:MM:SS. */
function validar_hora(string $hora): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $hora);
}

function validar_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** O valor está na lista de permitidos? (para selects/ENUMs) */
function valor_permitido(string $valor, array $permitidos): bool
{
    return in_array($valor, $permitidos, true);
}

// =====================================================================
// 7. BUSCA, ORDENAÇÃO E PAGINAÇÃO
// =====================================================================

/**
 * Prepara o termo para o LIKE: escapa % _ \ digitados pelo usuário
 * e coloca os curingas nas pontas.  "ana%" vira "%ana\%%".
 */
function termo_like(string $busca): string
{
    return '%' . addcslashes($busca, '%_\\') . '%';
}

/**
 * ORDER BY não aceita bindValue. Por isso o usuário envia só uma CHAVE
 * (ex.: "vitorias_desc") e o PHP escolhe o trecho SQL numa lista fixa.
 * Chave desconhecida = usa a padrão. Nada vindo do usuário entra no SQL.
 */
function ordenacao_segura(array $opcoes, string $chave, string $padrao): string
{
    return $opcoes[$chave] ?? $opcoes[$padrao];
}

/**
 * Calcula os dados da paginação a partir do total de registros.
 * Retorna: pagina, por_pagina, total, total_paginas, offset.
 */
function paginar(int $total, int $porPagina = 8): array
{
    $totalPaginas = max(1, (int) ceil($total / $porPagina));
    $pagina = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'default' => 1]]);
    $pagina = min($pagina, $totalPaginas);   // página inexistente -> última

    return [
        'pagina'        => $pagina,
        'por_pagina'    => $porPagina,
        'total'         => $total,
        'total_paginas' => $totalPaginas,
        'offset'        => ($pagina - 1) * $porPagina,
    ];
}

/**
 * Monta uma URL mantendo os parâmetros atuais (busca, filtro, ordem)
 * e trocando/adicionando os de $novos. Parâmetros vazios são removidos.
 * Ex.: url_com_filtros(['pagina' => 3])  ->  atletas/index.php?busca=ana&pagina=3
 * Ao imprimir no HTML, use e(): href="<?= e(url_com_filtros([...])) ?>"
 */
function url_com_filtros(array $novos = []): string
{
    $params = array_merge($_GET, $novos);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    $base   = strtok($_SERVER['REQUEST_URI'], '?');
    return $params ? $base . '?' . http_build_query($params) : $base;
}

/** HTML dos botões de paginação (Anterior, números, Próxima). */
function renderizar_paginacao(array $p): string
{
    if ($p['total_paginas'] <= 1) {
        return '';
    }
    $atual = $p['pagina'];
    $ultima = $p['total_paginas'];
    $html = '<nav class="paginacao" aria-label="Paginação">';

    if ($atual > 1) {
        $html .= '<a href="' . e(url_com_filtros(['pagina' => $atual - 1])) . '">&laquo; Anterior</a>';
    }
    // mostra só 2 páginas antes e 2 depois da atual
    for ($i = max(1, $atual - 2); $i <= min($ultima, $atual + 2); $i++) {
        $classe = $i === $atual ? ' class="ativa"' : '';
        $html .= '<a' . $classe . ' href="' . e(url_com_filtros(['pagina' => $i])) . '">' . $i . '</a>';
    }
    if ($atual < $ultima) {
        $html .= '<a href="' . e(url_com_filtros(['pagina' => $atual + 1])) . '">Próxima &raquo;</a>';
    }
    return $html . '</nav>';
}

// =====================================================================
// 8. UPLOAD DE FOTO
// =====================================================================

/**
 * Valida e salva a foto enviada em $_FILES['foto'].
 * Retorna [nome_do_arquivo, erro]:
 *   [null, null]    -> nenhum arquivo enviado (ok, foto é opcional)
 *   [null, 'texto'] -> erro de validação
 *   ['abc.jpg', null] -> salvo com sucesso
 */
function enviar_foto(?array $arquivo): array
{
    if (!$arquivo || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Falha ao enviar a foto. Tente novamente.'];
    }
    if ($arquivo['size'] > FOTO_MAX_BYTES) {
        return [null, 'A foto deve ter no máximo 2 MB.'];
    }

    // Confere o tipo REAL do arquivo (a extensão sozinha pode ser falsa)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($arquivo['tmp_name']);
    $extensoes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!isset($extensoes[$mime]) || @getimagesize($arquivo['tmp_name']) === false) {
        return [null, 'Formato inválido. Envie uma imagem JPG, PNG ou WEBP.'];
    }

    if (!is_dir(PASTA_FOTOS) && !mkdir(PASTA_FOTOS, 0755, true)) {
        return [null, 'Não foi possível criar a pasta de fotos.'];
    }

    // Nome aleatório: evita sobrescrever arquivos e nomes maliciosos
    $nome = bin2hex(random_bytes(16)) . '.' . $extensoes[$mime];
    if (!move_uploaded_file($arquivo['tmp_name'], PASTA_FOTOS . $nome)) {
        return [null, 'Não foi possível salvar a foto no servidor.'];
    }
    return [$nome, null];
}

/** Apaga uma foto da pasta (ao excluir o atleta ou trocar a foto). */
function apagar_foto(?string $nome): void
{
    // Fotos "pcc-*" vêm com o banco de exemplo: reimportar o SQL precisa delas
    if ($nome && str_starts_with(basename($nome), 'pcc-')) {
        return;
    }
    // basename() impede caminhos como "../../arquivo"
    if ($nome && is_file(PASTA_FOTOS . basename($nome))) {
        unlink(PASTA_FOTOS . basename($nome));
    }
}

/** URL da foto do atleta, ou da imagem padrão quando não há foto. */
function foto_url(?string $nome): string
{
    if ($nome && is_file(PASTA_FOTOS . basename($nome))) {
        return BASE_URL . '/assets/images/atletas/' . rawurlencode(basename($nome));
    }
    return BASE_URL . '/assets/images/placeholder-atleta.svg';
}

// =====================================================================
// 9. FORMATAÇÃO
// =====================================================================

/** 2026-12-19 -> 19/12/2026 */
function formatar_data(?string $data): string
{
    if (!$data) {
        return '-';
    }
    $d = DateTime::createFromFormat('Y-m-d', substr($data, 0, 10));
    return $d ? $d->format('d/m/Y') : '-';
}

/** 21:00:00 -> 21:00 */
function formatar_hora(?string $hora): string
{
    return $hora ? substr($hora, 0, 5) : '-';
}

function calcular_idade(string $nascimento): int
{
    return (new DateTime($nascimento))->diff(new DateTime('today'))->y;
}

/** Cartel no estilo do MMA: 22-1-0 */
function formatar_cartel(array $atleta): string
{
    return $atleta['vitorias'] . '-' . $atleta['derrotas'] . '-' . $atleta['empates'];
}
