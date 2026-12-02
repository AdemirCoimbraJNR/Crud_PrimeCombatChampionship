# 5. Análise crítica

## Qual foi a funcionalidade mais complexa de desenvolver?

A **listagem com pesquisa, filtros, ordenação e paginação ao mesmo tempo**. Cada parte sozinha é simples. A dificuldade está em fazer as quatro conviverem:

- O `WHERE` muda conforme os filtros usados, e os mesmos valores precisam ser ligados em duas consultas diferentes (o `COUNT(*)` e o `SELECT` com `LIMIT`). Daí a função `bindar_parametros()` com o array `$params`.
- Com `EMULATE_PREPARES` desligado, o mesmo marcador não pode aparecer duas vezes no SQL. A busca no nome e no apelido precisou de dois parâmetros (`:busca_nome` e `:busca_apelido`) com o mesmo valor.
- `ORDER BY` não aceita `bindValue`, então a ordenação teve que virar uma lista fixa de opções.
- Os links de página precisam manter a busca e os filtros, e a exclusão precisa voltar para a mesma página. Daí `url_com_filtros()` e o campo `retorno`.

O **upload da foto** veio logo depois: conferir o tipo real do arquivo (`finfo`), gerar nome aleatório e não deixar foto órfã quando o `INSERT` ou o `UPDATE` falham.

## Qual é o maior risco de inconsistência no banco?

**O cartel digitado à mão.** `vitorias`, `derrotas` e `empates` ficam em `atletas` e são preenchidos no formulário, enquanto os resultados reais ficam em `lutas`. Nada liga um ao outro. Se o administrador cadastrar uma vitória do Pereira em `lutas` e esquecer de mudar o cartel, ou excluir um evento inteiro (as lutas somem pelo `CASCADE`, mas o cartel continua contando aquelas vitórias), o banco passa a ter duas verdades diferentes.

O segundo risco é o **peso fora da categoria**, demonstrado no [desafio da seção 4](04-testes-e-auditoria.md#desafio-falha-encontrada).

## Por que usar PDO e prepared statements?

- **Segurança contra SQL Injection.** Com `prepare()`, o SQL vai para o MySQL com marcadores (`:id`), e os valores vão depois, separados. O que o usuário digita nunca vira comando. Na busca, `' OR 1=1 --` é procurado como texto, e não executado.
- **Tipos corretos.** `bindValue(..., PDO::PARAM_INT)` garante que `LIMIT` e `OFFSET` recebam números, e `PARAM_NULL` grava `NULL` de verdade em vez da string vazia.
- **Erros tratáveis.** Com `ERRMODE_EXCEPTION`, uma FK violada vira uma `PDOException` com código `23000`, que o sistema transforma em mensagem para o usuário (RN4).
- **Independência do banco.** A mesma API (`prepare`, `execute`, `fetch`) funciona com MySQL, MariaDB, PostgreSQL ou SQLite. Só o DSN muda.

## O que mudaríamos na arquitetura?

1. **Credenciais fora do código.** `config/database.php` guarda usuário e senha como constantes. Num servidor real, eles viriam de variáveis de ambiente ou de um arquivo fora do Git. O mesmo vale para o administrador de demonstração com senha fixa no `database.sql`.
2. **Uma camada de acesso a dados por tabela** (`AtletaRepositorio`, `EventoRepositorio`). Hoje o `INSERT` e o `UPDATE` do atleta repetem os mesmos 14 `bindValue` em `criar.php` e em `editar.php`. Uma função `salvar_atleta()` evitaria a duplicação.
3. **`erro_campo()` em `functions.php`.** Hoje `includes/eventos.php` inclui `includes/atletas.php` só para reaproveitar essa função, o que cria uma dependência sem sentido entre eventos e atletas.
4. **CRUD de lutas.** A tabela `lutas` existe e o menu já prevê o item "Lutas", mas ainda não há tela. Com ela, o cartel poderia ser calculado a partir das lutas (próxima pergunta).
5. **Corrigir a falha do peso** com a validação e a trigger descritas na seção 4.

## Que nova funcionalidade adicionaríamos e como ela afetaria o banco?

**Pesagem oficial e ranking por categoria.**

Na véspera de cada evento, os atletas sobem na balança. Quem passa do limite da categoria perde parte da bolsa ou tem a luta cancelada. O sistema registraria isso numa nova tabela:

```sql
CREATE TABLE pesagens (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  evento_id  INT UNSIGNED NOT NULL,
  atleta_id  INT UNSIGNED NOT NULL,
  peso_kg    DECIMAL(5,2) NOT NULL,
  pesado_em  DATETIME NOT NULL,
  aprovado   TINYINT(1) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pesagem (evento_id, atleta_id),
  CONSTRAINT fk_pesagem_evento FOREIGN KEY (evento_id) REFERENCES eventos (id) ON DELETE CASCADE,
  CONSTRAINT fk_pesagem_atleta FOREIGN KEY (atleta_id) REFERENCES atletas (id),
  CONSTRAINT ck_pesagem_peso CHECK (peso_kg > 0)
);
```

Efeitos no banco:

- **Relacionamento novo** `atletas` N:N `eventos` através de `pesagens`, com a mesma lógica de `lutas`: CASCADE a partir do evento e RESTRICT a partir do atleta.
- **`UNIQUE (evento_id, atleta_id)`** garante uma pesagem por atleta por evento.
- O campo `atletas.peso_kg` deixaria de ser a fonte do peso. O peso de verdade passa a ser a última pesagem, o que resolve a falha do desafio na origem.
- O **ranking** viria de uma `VIEW` que conta vitórias em `lutas` por categoria, sem coluna nova. Isso também acaba com o risco do cartel digitado à mão.
