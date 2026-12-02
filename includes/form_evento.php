<?php
/**
 * includes/form_evento.php
 * Formulário compartilhado por criar.php e editar.php (eventos).
 * Variáveis esperadas: $dados, $erros, $acao, $textoBotao.
 */
?>
<form method="post" action="<?= e($acao) ?>" class="painel form-grid">
    <?= csrf_campo() ?>

    <div class="campo campo-largo">
        <label for="nome">Nome do evento *</label>
        <input type="text" id="nome" name="nome" maxlength="120" required value="<?= e($dados['nome']) ?>">
        <?= erro_campo($erros, 'nome') ?>
    </div>

    <div class="campo">
        <label for="numero_edicao">Número da edição *</label>
        <input type="number" id="numero_edicao" name="numero_edicao" min="1" max="65535" required
               value="<?= e($dados['numero_edicao']) ?>">
        <?= erro_campo($erros, 'numero_edicao') ?>
    </div>

    <div class="campo">
        <label for="data_evento">Data *</label>
        <input type="date" id="data_evento" name="data_evento" required value="<?= e($dados['data_evento']) ?>">
        <?= erro_campo($erros, 'data_evento') ?>
    </div>

    <div class="campo">
        <label for="horario">Horário *</label>
        <input type="time" id="horario" name="horario" required value="<?= e($dados['horario']) ?>">
        <?= erro_campo($erros, 'horario') ?>
    </div>

    <div class="campo campo-largo">
        <label for="local">Local (arena/ginásio) *</label>
        <input type="text" id="local" name="local" maxlength="120" required value="<?= e($dados['local']) ?>">
        <?= erro_campo($erros, 'local') ?>
    </div>

    <div class="campo">
        <label for="cidade">Cidade *</label>
        <input type="text" id="cidade" name="cidade" maxlength="80" required value="<?= e($dados['cidade']) ?>">
        <?= erro_campo($erros, 'cidade') ?>
    </div>

    <div class="campo">
        <label for="pais">País *</label>
        <input type="text" id="pais" name="pais" maxlength="60" required value="<?= e($dados['pais']) ?>">
        <?= erro_campo($erros, 'pais') ?>
    </div>

    <div class="campo">
        <label for="status">Status *</label>
        <select id="status" name="status" required>
            <?php foreach (STATUS_EVENTO as $s): ?>
                <option value="<?= e($s) ?>" <?= $dados['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <?= erro_campo($erros, 'status') ?>
    </div>

    <div class="campo campo-largo">
        <label for="descricao">Descrição</label>
        <textarea id="descricao" name="descricao" rows="4" maxlength="2000"><?= e($dados['descricao']) ?></textarea>
        <?= erro_campo($erros, 'descricao') ?>
    </div>

    <div class="acoes-form campo-largo">
        <button type="submit" class="btn btn-primario"><?= e($textoBotao) ?></button>
        <a href="<?= BASE_URL ?>/admin/eventos/index.php" class="btn btn-secundario">Cancelar</a>
    </div>
</form>
