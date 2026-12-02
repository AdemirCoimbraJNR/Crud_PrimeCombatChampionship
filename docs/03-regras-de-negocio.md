# 3. Regras de negócio

As cinco regras abaixo vêm do funcionamento de uma organização de MMA. Cada uma tem a evidência de um teste executado no sistema.

## RN1. Evento com data futura não pode estar "realizado"

**Descrição.** Um evento só pode ter o status `realizado` se a data dele já chegou. Eventos futuros ficam como `agendado` ou `cancelado`.

**Justificativa.** O status "realizado" diz ao público que as lutas aconteceram e que os resultados valem. Marcar o PCC 335 (12/12/2026) como realizado antes da data publicaria resultados que ainda não existem.

**Arquivos e tabelas.** `includes/eventos.php` (função `validar_evento()`), `admin/eventos/criar.php`, `admin/eventos/editar.php`, tabela `eventos` (`data_evento`, `status`).

**Como é aplicada.** Depois de validar a data e o status, o PHP compara a data com o dia de hoje:

```php
} elseif (!isset($erros['data_evento']) && $d['status'] === 'realizado'
          && $d['data_evento'] > date('Y-m-d')) {
    $erros['status'] = 'Um evento com data futura não pode ter o status "realizado".';
}
```

**Como verificar.** Em Eventos, clique em "+ Novo evento", informe uma data futura e escolha o status "Realizado". O formulário volta com a mensagem embaixo do campo Status, e nada é gravado.

![RN1](evidencias/14-rn-evento-futuro-realizado.png)

## RN2. Nocautes não podem passar do número de vitórias

**Descrição.** O campo `nocautes` conta as vitórias por nocaute. Ele é opcional (vazio significa "sem dado"), mas, quando informado, não pode ser maior que `vitorias`.

**Justificativa.** Todo nocaute é uma vitória. Um cartel 3-0-0 com 5 nocautes é impossível e tiraria a credibilidade das estatísticas da PCC.

**Arquivos e tabelas.** `includes/atletas.php` (`validar_atleta()`), tabela `atletas` (`CHECK ck_atleta_nocautes`).

**Como é aplicada.** Em duas camadas:

```php
// PHP: mensagem amigável no formulário
if ($d['nocautes'] !== '' && (int) $d['nocautes'] > (int) $d['vitorias']) {
    $erros['nocautes'] = 'Nocautes não pode ser maior que o número de vitórias.';
}
```

```sql
-- Banco: barreira final, mesmo que o PHP seja contornado
CONSTRAINT ck_atleta_nocautes CHECK (nocautes IS NULL OR nocautes <= vitorias)
```

**Como verificar.** Cadastre um atleta com 3 vitórias e 5 nocautes. O formulário mostra o erro no campo Nocautes (evidência no teste T6). Direto no banco:

```
mysql> INSERT INTO atletas (..., vitorias, nocautes) VALUES (..., 2, 5);
ERROR 4025 (23000): CONSTRAINT `ck_atleta_nocautes` failed for `prime_combat_championship`.`atletas`
```

## RN3. Número de edição do evento é único

**Descrição.** Cada evento numerado tem um número de edição que não se repete. Só pode haver um "PCC 229".

**Justificativa.** O número da edição é como o público, a imprensa e o histórico de títulos identificam o evento ("o cinturão foi para o Pereira no PCC 281"). Dois eventos com o mesmo número tornariam o histórico ambíguo.

**Arquivos e tabelas.** `includes/eventos.php` (`validar_evento()` e `proxima_edicao()`), tabela `eventos` (`UNIQUE uq_evento_edicao`).

**Como é aplicada.** O PHP procura outro evento com o mesmo número, ignorando o próprio evento na edição (`id <> :id`). O banco garante com o índice `UNIQUE`. No cadastro, o formulário já sugere o próximo número livre (`MAX(numero_edicao) + 1`).

```php
$stmt = $pdo->prepare('SELECT COUNT(*) FROM eventos WHERE numero_edicao = :ed AND id <> :id');
```

**Como verificar.** Tente cadastrar um evento com a edição 229, que já existe (Khabib vs. McGregor).

![RN3](evidencias/15-rn-edicao-unica.png)

## RN4. Atleta que já lutou não pode ser excluído, só inativado

**Descrição.** Um atleta com lutas registradas não pode ser apagado. A saída é marcar a situação como `inativo` (aposentado ou fora do plantel).

**Justificativa.** As lutas são o histórico da organização. Apagar Anderson Silva apagaria a luta principal do PCC 126 e a defesa de título contra Vitor Belfort. Um atleta aposentado continua fazendo parte da história.

**Arquivos e tabelas.** `admin/atletas/excluir.php`, tabelas `atletas` e `lutas` (FKs `fk_luta_atleta1` e `fk_luta_atleta2`, sem `ON DELETE`, ou seja, `RESTRICT`).

**Como é aplicada.** O banco recusa o `DELETE` com o erro de integridade 23000/1451. `excluir.php` captura a exceção e explica o motivo:

```php
} catch (PDOException $ex) {
    if ($ex->getCode() === '23000') {
        flash('erro', 'Não é possível excluir "' . $atleta['nome_completo']
            . '": ele participa de lutas. Remova as lutas antes ou marque o atleta como inativo.');
    }
```

**Como verificar.** Na listagem de atletas, busque "Anderson" e clique em Excluir.

![RN4](evidencias/16-rn-atleta-com-lutas.png)

Direto no banco:

```
mysql> DELETE FROM atletas WHERE id = 1;
ERROR 1451 (23000): Cannot delete or update a parent row: a foreign key constraint fails
(`prime_combat_championship`.`lutas`, CONSTRAINT `fk_luta_atleta1` ...)
```

## RN5. Excluir um evento cancela todo o card de lutas

**Descrição.** Quando um evento é excluído, as lutas dele são excluídas junto. Antes de confirmar, o sistema avisa quantas lutas serão perdidas.

**Justificativa.** Uma luta só existe dentro de um evento. Deixar lutas apontando para um evento que não existe criaria resultados "soltos", sem data nem local.

**Arquivos e tabelas.** `admin/eventos/index.php` (texto do aviso), `admin/eventos/excluir.php`, tabela `lutas` (`fk_luta_evento ... ON DELETE CASCADE`).

**Como é aplicada.** A listagem conta as lutas de cada evento com uma subconsulta e monta o aviso da confirmação. O `DELETE` do evento dispara o `CASCADE` no banco. A mensagem final informa quantas lutas saíram.

**Como verificar.** Exclua o evento "PCC 229: Khabib vs. McGregor" e confira a mensagem. Depois, no banco:

```
mysql> SELECT COUNT(*) FROM lutas WHERE evento_id = 2;
+----------+
|        0 |
+----------+
```

![RN5](evidencias/17-rn-exclusao-evento-cascade.png)

## Outras regras já aplicadas

| Regra | Onde |
|---|---|
| Atleta precisa ter entre 18 e 65 anos | `validar_atleta()` |
| Não pode haver dois atletas com o mesmo nome e a mesma data de nascimento | `validar_atleta()` e `UNIQUE uq_atleta_nome_nasc` |
| Um atleta não luta contra si mesmo | `CHECK ck_luta_atletas_diferentes` |
| Luta tem de 1 a 5 rounds | `CHECK ck_luta_rounds` |
| A categoria escolhida precisa existir | `validar_atleta()` e `fk_atleta_categoria` |
