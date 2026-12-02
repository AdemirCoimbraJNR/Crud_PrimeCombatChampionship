<?php
/**
 * includes/form_atleta.php
 * Formulário compartilhado por criar.php e editar.php.
 * Variáveis esperadas:
 *   $dados       valores atuais dos campos
 *   $erros       erros de validação ['campo' => 'mensagem']
 *   $categorias  lista de categorias de peso
 *   $acao        URL para onde o formulário é enviado
 *   $textoBotao  texto do botão de envio
 *   $editando    true na edição
 */
?>
<form method="post" action="<?= e($acao) ?>" enctype="multipart/form-data" class="painel form-grid" id="formAtleta">
    <?= csrf_campo() ?>

    <div class="campo campo-largo">
        <label for="nome_completo">Nome completo *</label>
        <input type="text" id="nome_completo" name="nome_completo" maxlength="120" required
               value="<?= e($dados['nome_completo']) ?>">
        <?= erro_campo($erros, 'nome_completo') ?>
    </div>

    <div class="campo">
        <label for="apelido">Apelido (nickname)</label>
        <input type="text" id="apelido" name="apelido" maxlength="60" value="<?= e($dados['apelido']) ?>">
        <?= erro_campo($erros, 'apelido') ?>
    </div>

    <div class="campo">
        <label for="nacionalidade">Nacionalidade *</label>
        <input type="text" id="nacionalidade" name="nacionalidade" maxlength="60" required
               value="<?= e($dados['nacionalidade']) ?>">
        <?= erro_campo($erros, 'nacionalidade') ?>
    </div>

    <div class="campo">
        <label for="data_nascimento">Data de nascimento *</label>
        <input type="date" id="data_nascimento" name="data_nascimento" required
               max="<?= date('Y-m-d') ?>" value="<?= e($dados['data_nascimento']) ?>">
        <?= erro_campo($erros, 'data_nascimento') ?>
    </div>

    <div class="campo">
        <label for="altura_cm">Altura (cm) *</label>
        <input type="number" id="altura_cm" name="altura_cm" min="100" max="250" required
               value="<?= e($dados['altura_cm']) ?>">
        <?= erro_campo($erros, 'altura_cm') ?>
    </div>

    <div class="campo">
        <label for="peso_kg">Peso (kg) *</label>
        <input type="number" id="peso_kg" name="peso_kg" min="40" max="200" step="0.01" required
               value="<?= e($dados['peso_kg']) ?>">
        <?= erro_campo($erros, 'peso_kg') ?>
    </div>

    <div class="campo">
        <label for="categoria_id">Categoria de peso *</label>
        <select id="categoria_id" name="categoria_id" required>
            <option value="">Selecione...</option>
            <?php $generoAtual = ''; ?>
            <?php foreach ($categorias as $c): ?>
                <?php if ($c['genero'] !== $generoAtual): ?>
                    <?php if ($generoAtual !== '') { echo '</optgroup>'; } ?>
                    <optgroup label="<?= $c['genero'] === 'feminino' ? 'Feminino' : 'Masculino' ?>">
                    <?php $generoAtual = $c['genero']; ?>
                <?php endif; ?>
                <option value="<?= (int) $c['id'] ?>"
                    <?= (string) $dados['categoria_id'] === (string) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['nome']) ?>
                </option>
            <?php endforeach; ?>
            <?php if ($generoAtual !== '') { echo '</optgroup>'; } ?>
        </select>
        <?= erro_campo($erros, 'categoria_id') ?>
    </div>

    <div class="campo">
        <label for="modalidade">Modalidade principal *</label>
        <select id="modalidade" name="modalidade" required>
            <?php foreach (MODALIDADES as $m): ?>
                <option value="<?= e($m) ?>" <?= $dados['modalidade'] === $m ? 'selected' : '' ?>><?= e($m) ?></option>
            <?php endforeach; ?>
        </select>
        <?= erro_campo($erros, 'modalidade') ?>
    </div>

    <div class="campo">
        <label for="status">Situação *</label>
        <select id="status" name="status" required>
            <?php foreach (STATUS_ATLETA as $s): ?>
                <option value="<?= e($s) ?>" <?= $dados['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <?= erro_campo($erros, 'status') ?>
    </div>

    <fieldset class="campo-largo cartel">
        <legend>Cartel (informado manualmente)</legend>
        <?php foreach (['vitorias' => 'Vitórias', 'derrotas' => 'Derrotas', 'empates' => 'Empates', 'nocautes' => 'Nocautes'] as $campo => $rotulo): ?>
            <div class="campo">
                <label for="<?= $campo ?>"><?= $rotulo ?><?= $campo === 'nocautes' ? ' (opcional)' : ' *' ?></label>
                <input type="number" id="<?= $campo ?>" name="<?= $campo ?>" min="0" max="999" <?= $campo === 'nocautes' ? '' : 'required' ?>
                       value="<?= e($dados[$campo]) ?>">
                <?= erro_campo($erros, $campo) ?>
            </div>
        <?php endforeach; ?>
    </fieldset>

    <div class="campo campo-largo campo-foto">
        <img id="previewFoto" class="foto-preview" src="<?= e(foto_url($dados['foto'] ?? null)) ?>" alt="Pré-visualização da foto">
        <div>
            <label for="foto">Foto do atleta (JPG, PNG ou WEBP, até 2 MB)</label>
            <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
            <?= erro_campo($erros, 'foto') ?>
            <?php if (!empty($erros) && empty($editando)): ?>
                <small class="dica">Por segurança, o navegador não guarda o arquivo: selecione a foto novamente.</small>
            <?php endif; ?>
            <?php if (!empty($editando) && !empty($dados['foto'])): ?>
                <label class="check"><input type="checkbox" name="remover_foto" value="1"> Remover a foto atual</label>
            <?php endif; ?>
        </div>
    </div>

    <div class="acoes-form campo-largo">
        <button type="submit" class="btn btn-primario"><?= e($textoBotao) ?></button>
        <a href="<?= BASE_URL ?>/admin/atletas/index.php" class="btn btn-secundario">Cancelar</a>
    </div>
</form>
