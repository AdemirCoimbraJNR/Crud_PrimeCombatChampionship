<?php
/**
 * admin/login.php
 * Autenticação do painel: confere e-mail e senha (hash) na tabela usuarios_admin.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Quem já está logado não precisa ver o login
if (admin_logado()) {
    redirecionar(BASE_URL . '/admin/atletas/index.php');
}

$erro  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = post('email');
    $senha = $_POST['senha'] ?? '';   // senha NÃO passa por trim()

    if (!csrf_valido()) {
        $erro = 'Sessão expirada. Recarregue a página e tente novamente.';
    } elseif ($email === '' || $senha === '' || !is_string($senha)) {
        $erro = 'Informe o e-mail e a senha.';
    } elseif (!validar_email($email)) {
        $erro = 'Informe um e-mail válido.';
    } else {
        $stmt = $pdo->prepare('SELECT id, nome, senha_hash FROM usuarios_admin WHERE email = :email');
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        $usuario = $stmt->fetch();

        // password_verify compara a senha digitada com o hash salvo no banco
        if ($usuario && password_verify($senha, $usuario['senha_hash'])) {
            fazer_login($usuario);
            flash('sucesso', 'Bem-vindo, ' . $usuario['nome'] . '!');
            redirecionar(BASE_URL . '/admin/atletas/index.php');
        }

        // Mensagem única: não revela se o e-mail existe ou não
        usleep(400000);   // pequena pausa dificulta tentativas em massa
        $erro = 'E-mail ou senha inválidos.';
    }
}

$tituloPagina = 'Login';
$layoutLogin  = true;
require __DIR__ . '/../includes/admin_header.php';
?>

<section class="login-box">
    <div class="login-logo">
        <span class="logo-sigla">PCC</span>
        <p>Prime Combat Championship</p>
    </div>
    <h1>Área administrativa</h1>

    <?php if ($erro !== ''): ?>
        <div class="alerta alerta-erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" class="form-login">
        <?= csrf_campo() ?>
        <div class="campo">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" required autofocus value="<?= e($email) ?>">
        </div>
        <div class="campo">
            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" required>
        </div>
        <button type="submit" class="btn btn-primario btn-bloco">Entrar</button>
    </form>
</section>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
