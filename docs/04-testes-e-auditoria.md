# 4. Testes e auditoria

## Ambiente

- XAMPP: Apache, PHP 8.2 e MariaDB 10.4, com o `database/database.sql` recém-importado.
- Login `admin@pcc.com`.
- Os testes foram executados em sequência no navegador (Chromium). Cada passo conferiu a mensagem esperada na tela antes de tirar o print.
- Os dados de teste são fictícios: o atleta "Rafael Mendes 'Trovão'" e o evento "PCC Fúria no Sul: Curitiba".

## Resumo

| # | Tipo | Teste | Esperado | Obtido |
|---|---|---|---|---|
| T1 | Cadastro | Novo atleta "Rafael Mendes 'Trovão'" | Mensagem de sucesso e atleta na listagem | ✅ igual ao esperado |
| T2 | Cadastro | Novo evento "PCC Fúria no Sul: Curitiba" (edição 336) | Mensagem de sucesso e evento na listagem, 0 lutas | ✅ igual ao esperado |
| T3 | Edição | Cartel do Trovão de 12-2-0 para 13-2-0 | Mensagem de sucesso e cartel novo na listagem | ✅ igual ao esperado |
| T4 | Exclusão | Excluir o Trovão (sem lutas) | Confirmação, mensagem de sucesso, busca vazia | ✅ igual ao esperado |
| T5 | Pesquisa e paginação | Busca "silva", filtro Peso Leve + mais vitórias, página 2 | Só os registros certos, na ordem certa, 8 por página | ✅ igual ao esperado |
| T6 | Dados inválidos | Formulário de atleta com 6 campos errados e validação HTML desligada | Nada gravado, erro em cada campo | ✅ igual ao esperado |

## T1. Cadastro de atleta

**Entrada.** Nome "Rafael Mendes", apelido "Trovão", Brasil, nascimento 15/03/1998, 178 cm, 70,3 kg, Peso Leve, Muay Thai, cartel 12-2-0 com 8 nocautes.

**Esperado.** `INSERT` executado, redirecionamento para a listagem com "Atleta "Rafael Mendes" cadastrado com sucesso!", e o atleta encontrado pela busca "Trovão".

**Obtido.** Igual ao esperado.

| Formulário | Resultado |
|---|---|
| ![T1 form](evidencias/02-t1-cadastro-atleta-form.png) | ![T1 resultado](evidencias/03-t1-cadastro-atleta-resultado.png) |

## T2. Cadastro de evento

**Entrada.** "PCC Fúria no Sul: Curitiba", edição 336, 20/03/2027 às 21:00, Ligga Arena, Curitiba, Brasil, status agendado.

**Esperado.** Mensagem de sucesso e o evento na listagem, com 0 lutas.

**Obtido.** Igual ao esperado.

| Formulário | Resultado |
|---|---|
| ![T2 form](evidencias/04-t2-cadastro-evento-form.png) | ![T2 resultado](evidencias/05-t2-cadastro-evento-resultado.png) |

## T3. Edição

**Entrada.** Em `editar.php?id=…` do Trovão, vitórias de 12 para 13 e nocautes de 8 para 9.

**Esperado.** `UPDATE` executado, mensagem "atualizado com sucesso" e cartel **13-2-0** na listagem.

**Obtido.** Igual ao esperado.

| Formulário | Resultado |
|---|---|
| ![T3 form](evidencias/06-t3-edicao-form.png) | ![T3 resultado](evidencias/07-t3-edicao-resultado.png) |

## T4. Exclusão

**Entrada.** Botão Excluir na linha do Trovão, confirmação aceita.

**Esperado.** `DELETE` executado (o atleta não tem lutas, então a FK não bloqueia), mensagem "excluído com sucesso" e a busca "Trovão" sem resultados.

**Obtido.** Igual ao esperado. O caso contrário, com um atleta que tem lutas, está na RN4.

| Mensagem | Busca depois |
|---|---|
| ![T4 mensagem](evidencias/08-t4-exclusao-resultado.png) | ![T4 busca](evidencias/09-t4-exclusao-busca-vazia.png) |

## T5. Pesquisa, filtro, ordenação e paginação

| Entrada (URL) | Esperado | Obtido |
|---|---|---|
| `?busca=silva` | Só "Anderson Silva" (`LIKE '%silva%'` no nome ou no apelido) | ✅ 1 atleta |
| `?categoria=4&ordem=vitorias_desc` | Só Peso Leve, do maior para o menor número de vitórias: Oliveira (37), Khabib (29), Gaethje e Holloway (28)… | ✅ ordem correta |
| `?pagina=2` | 16 atletas, 8 por página, "página 2 de 2" com os 8 últimos | ✅ página 2 de 2 |

| Busca LIKE | Filtro + ordenação | Paginação |
|---|---|---|
| ![T5 busca](evidencias/10-t5-busca-like.png) | ![T5 filtro](evidencias/11-t5-filtro-ordenacao.png) | ![T5 paginação](evidencias/12-t5-paginacao.png) |

## T6. Dados inválidos

**Entrada.** A validação do navegador foi desligada (`form.noValidate = true` e os campos numéricos viraram texto), simulando alguém que edita o HTML para driblar a tela. Valores enviados:

| Campo | Valor | Regra violada |
|---|---|---|
| Nome | `Jo` | mínimo de 3 caracteres |
| Nascimento | 01/01/2030 | data no futuro |
| Altura | `300` | 100 a 250 cm |
| Peso | `abc` | não é número |
| Derrotas | `-1` | inteiro de 0 a 999 |
| Nocautes | `5` com 3 vitórias | RN2 |

**Esperado.** Nenhum `INSERT`. Formulário de volta, com "Corrija os campos destacados abaixo." e a mensagem de cada campo.

**Obtido.** Igual ao esperado. As seis mensagens aparecem, e os valores digitados continuam nos campos.

![T6](evidencias/13-t6-dados-invalidos.png)

## Integridade no próprio banco

Para provar que o banco segura sozinho o que escapar do PHP, os comandos abaixo foram executados direto no MariaDB do XAMPP, sem passar pelo sistema. No MySQL 8, o erro do CHECK é o 3819 em vez do 4025, mas o efeito é o mesmo.

```
mysql> INSERT INTO atletas (..., vitorias, nocautes) VALUES (..., 2, 5);
ERROR 4025 (23000): CONSTRAINT `ck_atleta_nocautes` failed for `prime_combat_championship`.`atletas`

mysql> INSERT INTO lutas (evento_id, atleta1_id, atleta2_id, categoria_id) VALUES (1, 1, 1, 6);
ERROR 4025 (23000): CONSTRAINT `ck_luta_atletas_diferentes` failed for `prime_combat_championship`.`lutas`

mysql> INSERT INTO atletas (..., categoria_id) VALUES (..., 99);
ERROR 1452 (23000): Cannot add or update a child row: a foreign key constraint fails (... `fk_atleta_categoria` ...)

mysql> DELETE FROM atletas WHERE id = 1;
ERROR 1451 (23000): Cannot delete or update a parent row: a foreign key constraint fails (... `fk_luta_atleta1` ...)
```

## Desafio: falha encontrada

### O peso do atleta não é comparado com o limite da categoria

**A falha.** `validar_atleta()` confere se o peso está entre 40 e 200 kg e se a categoria existe, mas não compara um com o outro. O banco também não compara, porque um `CHECK` não consegue ler outra tabela.

**Reprodução.** Cadastrar "Atleta Peso Errado" com **95 kg** no **Peso Mosca** (limite 56,7 kg). O sistema aceita e mostra "cadastrado com sucesso".

| Aceito na listagem | Dados salvos |
|---|---|
| ![Falha listagem](evidencias/18-auditoria-peso-fora-da-categoria.png) | ![Falha edição](evidencias/19-auditoria-peso-95kg-no-peso-mosca.png) |

**Consequências.**

- **Segurança dos atletas.** Numa organização de luta, a categoria existe para proteger o atleta. Um cadastro errado pode levar ao card uma luta com 38 kg de diferença.
- **Dados errados.** O filtro "Peso Mosca" passa a listar um peso-pesado, e qualquer ranking por categoria fica errado.
- **Silenciosa.** O erro de digitação mais comum (escolher a categoria vizinha errada no select) passa sem nenhum aviso.

**Solução.** Validar no PHP, que é onde o formulário pode mostrar a mensagem no campo certo. A consulta de categoria que já existe em `validar_atleta()` passa a trazer também o limite:

```php
// includes/atletas.php, no lugar do SELECT COUNT(*) da categoria
$stmt = $pdo->prepare('SELECT limite_kg FROM categorias_peso WHERE id = :id');
$stmt->bindValue(':id', $categoriaId, PDO::PARAM_INT);
$stmt->execute();
$limite = $stmt->fetchColumn();

if ($limite === false) {
    $erros['categoria_id'] = 'Categoria de peso inexistente.';
} elseif (!isset($erros['peso_kg']) && normalizar_decimal($d['peso_kg']) > (float) $limite) {
    $erros['peso_kg'] = 'Peso acima do limite da categoria (' . $limite . ' kg).';
}
```

Para o banco também barrar uma gravação feita fora do sistema, uma trigger faria a mesma conferência:

```sql
DELIMITER //
CREATE TRIGGER trg_atleta_peso_categoria BEFORE INSERT ON atletas
FOR EACH ROW
BEGIN
  IF NEW.peso_kg > (SELECT limite_kg FROM categorias_peso WHERE id = NEW.categoria_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Peso acima do limite da categoria';
  END IF;
END //
DELIMITER ;
-- e a mesma trigger para BEFORE UPDATE
```

Todos os 16 atletas do banco de exemplo têm peso igual ao limite da própria categoria, então a correção não invalida nenhum dado existente.

**Por que a correção não foi aplicada.** A falha ficou no código para que este teste continue reproduzível. Corrigi-la é o primeiro item de [05-analise-critica.md](05-analise-critica.md).
