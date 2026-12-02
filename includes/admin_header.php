<?php
/**
 * includes/admin_header.php
 * Topo comum das páginas do painel. Antes de incluir, a página define:
 *   $tituloPagina  (texto do <title> e do h1)
 *   $menuAtivo     ('atletas', 'eventos' ou 'lutas')
 *   $layoutLogin   (true só na tela de login: sem menu)
 */
$layoutLogin = $layoutLogin ?? false;
$menuAtivo   = $menuAtivo ?? '';

// Itens do menu. O link só aparece se a página já existir no projeto,
// assim nenhum botão fica "morto" enquanto desenvolvemos por etapas.
$itensMenu = [
    'atletas' => ['Atletas', '/admin/atletas/index.php'],
    'eventos' => ['Eventos', '/admin/eventos/index.php'],
    'lutas'   => ['Lutas',   '/admin/lutas/index.php'],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tituloPagina ?? 'Painel') ?> | PCC Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="admin<?= $layoutLogin ? ' admin-login' : '' ?>">

<?php if (!$layoutLogin): ?>
<header class="topbar">
    <div class="topbar-interno">
        <a class="logo" href="<?= BASE_URL ?>/admin/index.php" aria-label="PCC - Painel">
            <span class="logo-sigla">PCC</span>
            <span class="logo-texto">Prime Combat<br>Championship</span>
        </a>

        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Abrir menu">&#9776;</button>

        <nav class="menu" id="menuPrincipal">
            <?php foreach ($itensMenu as $chave => [$rotulo, $rota]): ?>
                <?php if (!is_file(__DIR__ . '/..' . $rota)) { continue; } ?>
                <a href="<?= BASE_URL . $rota ?>" class="<?= $menuAtivo === $chave ? 'ativo' : '' ?>">
                    <?= e($rotulo) ?>
                </a>
            <?php endforeach; ?>
            <?php if (is_file(__DIR__ . '/../index.php')): ?>
                <a href="<?= BASE_URL ?>/index.php" target="_blank" rel="noopener">Ver site</a>
            <?php endif; ?>

            <form class="form-sair" method="post" action="<?= BASE_URL ?>/admin/logout.php">
                <?= csrf_campo() ?>
                <button type="submit" class="btn btn-secundario btn-pequeno">
                    Sair (<?= e($_SESSION['admin_nome'] ?? '') ?>)
                </button>
            </form>
        </nav>
    </div>
</header>
<?php endif; ?>

<main class="<?= $layoutLogin ? 'main-login' : 'container' ?>">
    <?= exibir_flash() ?>
