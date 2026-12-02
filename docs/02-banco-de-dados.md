# 2. Modelagem do banco de dados

Banco `prime_combat_championship`, MySQL 8 ou MariaDB 10.2+ (XAMPP), motor InnoDB e charset `utf8mb4`. O script completo está em [`database/database.sql`](../database/database.sql). Ele pode ser importado várias vezes, porque apaga e recria as tabelas.

## Modelo lógico

```mermaid
erDiagram
    CATEGORIAS_PESO ||--o{ ATLETAS : "classifica"
    CATEGORIAS_PESO ||--o{ LUTAS : "define a categoria de"
    EVENTOS ||--o{ LUTAS : "tem no card"
    ATLETAS ||--o{ LUTAS : "luta como atleta1"
    ATLETAS ||--o{ LUTAS : "luta como atleta2"

    USUARIOS_ADMIN {
        int id PK
        varchar nome
        varchar email UK
        varchar senha_hash
        timestamp criado_em
    }
    CATEGORIAS_PESO {
        int id PK
        varchar nome UK
        decimal limite_kg
        enum genero
    }
    ATLETAS {
        int id PK
        varchar nome_completo
        varchar apelido
        varchar nacionalidade
        date data_nascimento
        smallint altura_cm
        decimal peso_kg
        int categoria_id FK
        enum modalidade
        smallint vitorias
        smallint derrotas
        smallint empates
        smallint nocautes
        varchar foto
        enum status
        timestamp criado_em
    }
    EVENTOS {
        int id PK
        varchar nome
        smallint numero_edicao UK
        date data_evento
        time horario
        varchar local
        varchar cidade
        varchar pais
        text descricao
        enum status
        timestamp criado_em
    }
    LUTAS {
        int id PK
        int evento_id FK
        int atleta1_id FK
        int atleta2_id FK
        int categoria_id FK
        tinyint rounds
        tinyint luta_principal
        enum cinturao
        enum resultado
        enum metodo
        tinyint round_final
        time tempo_final
        timestamp criado_em
    }
```

## Chaves primárias e estrangeiras

| Tabela | PK | FK | Referencia | Ao excluir o pai |
|---|---|---|---|---|
| `usuarios_admin` | `id` | (nenhuma) | | |
| `categorias_peso` | `id` | (nenhuma) | | |
| `atletas` | `id` | `categoria_id` | `categorias_peso.id` | bloqueia (`RESTRICT`) |
| `eventos` | `id` | (nenhuma) | | |
| `lutas` | `id` | `evento_id` | `eventos.id` | **apaga as lutas (`CASCADE`)** |
| `lutas` | | `atleta1_id` | `atletas.id` | bloqueia (`RESTRICT`) |
| `lutas` | | `atleta2_id` | `atletas.id` | bloqueia (`RESTRICT`) |
| `lutas` | | `categoria_id` | `categorias_peso.id` | bloqueia (`RESTRICT`) |

Todas as PKs são `INT UNSIGNED AUTO_INCREMENT`. Quando o script não declara `ON DELETE`, o InnoDB usa `RESTRICT`.

## Relacionamentos e cardinalidades

| Relacionamento | Cardinalidade | Leitura |
|---|---|---|
| `categorias_peso` → `atletas` | 1 : N | Uma categoria tem vários atletas. Cada atleta está em exatamente uma categoria (`categoria_id NOT NULL`). |
| `eventos` → `lutas` | 1 : N | Um evento tem várias lutas no card (0 enquanto o card não foi montado). Cada luta pertence a um único evento. |
| `atletas` → `lutas` | 1 : N (duas vezes) | Um atleta aparece em várias lutas, ora como `atleta1`, ora como `atleta2`. Cada luta tem exatamente dois atletas. |
| `atletas` ↔ `eventos` | N : N, via `lutas` | Um atleta luta em vários eventos e um evento reúne vários atletas. A tabela `lutas` é a tabela associativa, com os dados da própria luta (resultado, método, round). |
| `categorias_peso` → `lutas` | 1 : N | Cada luta acontece numa categoria. |
| `usuarios_admin` | isolada | Só serve ao login do painel. |

## Dicionário de dados

### `usuarios_admin`

| Campo | Tipo | Nulo | Descrição |
|---|---|---|---|
| `id` | INT UNSIGNED, PK, AUTO_INCREMENT | não | Identificador do administrador |
| `nome` | VARCHAR(100) | não | Nome mostrado no menu |
| `email` | VARCHAR(150), UNIQUE | não | Login do painel |
| `senha_hash` | VARCHAR(255) | não | Hash bcrypt gerado por `password_hash()`. A senha nunca é guardada em texto. |
| `criado_em` | TIMESTAMP | não | Data de criação (padrão `CURRENT_TIMESTAMP`) |

### `categorias_peso`

| Campo | Tipo | Nulo | Descrição |
|---|---|---|---|
| `id` | INT UNSIGNED, PK | não | Identificador da categoria |
| `nome` | VARCHAR(50), UNIQUE | não | Ex.: "Peso Leve", "Peso Palha Feminino" |
| `limite_kg` | DECIMAL(5,1), `CHECK > 0` | não | Peso máximo da categoria em kg |
| `genero` | ENUM('masculino','feminino') | não | Divisão da categoria |

### `atletas`

| Campo | Tipo | Nulo | Descrição |
|---|---|---|---|
| `id` | INT UNSIGNED, PK | não | Identificador do atleta |
| `nome_completo` | VARCHAR(120) | não | Nome civil. `UNIQUE` junto com `data_nascimento`. |
| `apelido` | VARCHAR(60) | sim | Nome de luta ("Poatan", "Do Bronx") |
| `nacionalidade` | VARCHAR(60) | não | País que o atleta representa |
| `data_nascimento` | DATE | não | Usada para calcular a idade (18 a 65 anos) |
| `altura_cm` | SMALLINT UNSIGNED, `CHECK 100..250` | não | Altura em centímetros |
| `peso_kg` | DECIMAL(5,2), `CHECK > 0` | não | Peso de referência em kg |
| `categoria_id` | INT UNSIGNED, FK | não | Categoria de peso em que compete |
| `modalidade` | ENUM (MMA, Muay Thai, Jiu-Jitsu, Boxe, Wrestling, Judô, Karatê) | não | Arte marcial de base. Padrão MMA. |
| `vitorias` | SMALLINT UNSIGNED | não | Vitórias no cartel (padrão 0) |
| `derrotas` | SMALLINT UNSIGNED | não | Derrotas no cartel (padrão 0) |
| `empates` | SMALLINT UNSIGNED | não | Empates no cartel (padrão 0) |
| `nocautes` | SMALLINT UNSIGNED, `CHECK nocautes <= vitorias` | sim | Vitórias por nocaute. `NULL` quando não há fonte confiável. |
| `foto` | VARCHAR(255) | sim | Nome do arquivo em `assets/images/atletas/` (nome aleatório) |
| `status` | ENUM('ativo','inativo') | não | Se o atleta ainda compete |
| `criado_em` | TIMESTAMP | não | Data do cadastro, usada na ordenação "mais recentes" |

### `eventos`

| Campo | Tipo | Nulo | Descrição |
|---|---|---|---|
| `id` | INT UNSIGNED, PK | não | Identificador do evento |
| `nome` | VARCHAR(120) | não | Ex.: "PCC 300: Pereira vs. Hill" |
| `numero_edicao` | SMALLINT UNSIGNED, UNIQUE, `CHECK > 0` | não | Número da edição. Não se repete. |
| `data_evento` | DATE | não | Dia do evento |
| `horario` | TIME | não | Horário do card principal |
| `local` | VARCHAR(120) | não | Arena |
| `cidade` | VARCHAR(80) | não | Cidade |
| `pais` | VARCHAR(60) | não | País |
| `descricao` | TEXT | sim | Resumo do evento (até 2000 caracteres no formulário) |
| `status` | ENUM('agendado','realizado','cancelado') | não | Situação do evento. Padrão `agendado`. |
| `criado_em` | TIMESTAMP | não | Data do cadastro |

### `lutas`

| Campo | Tipo | Nulo | Descrição |
|---|---|---|---|
| `id` | INT UNSIGNED, PK | não | Identificador da luta |
| `evento_id` | INT UNSIGNED, FK `ON DELETE CASCADE` | não | Evento em que a luta acontece |
| `atleta1_id` | INT UNSIGNED, FK | não | Primeiro atleta. Por convenção, o campeão ou cabeça de cartaz quando há título. |
| `atleta2_id` | INT UNSIGNED, FK, `CHECK atleta1_id <> atleta2_id` | não | Segundo atleta, sempre diferente do primeiro |
| `categoria_id` | INT UNSIGNED, FK | não | Categoria em que a luta foi disputada |
| `rounds` | TINYINT UNSIGNED, `CHECK 1..5` | não | Rounds previstos (3 ou 5) |
| `luta_principal` | TINYINT(1) | não | 1 se for a luta principal do evento |
| `cinturao` | ENUM('nenhum','campeonato','interino','CBB') | não | Título em jogo |
| `resultado` | ENUM('agendada','atleta1','atleta2','empate','sem_resultado') | não | Quem venceu |
| `metodo` | ENUM (KO, TKO, Finalização, Decisão unânime, Decisão dividida, Decisão técnica, Desqualificação) | sim | Como a luta terminou. `NULL` enquanto agendada. |
| `round_final` | TINYINT UNSIGNED | sim | Round do fim da luta. `NULL` em decisão por pontos. |
| `tempo_final` | TIME | sim | Tempo no round final. `NULL` em decisão por pontos. |
| `criado_em` | TIMESTAMP | não | Data do cadastro |

## Perguntas

### Por que as tabelas foram estruturadas dessa maneira?

Cada tabela guarda um único assunto do domínio do MMA. **Atleta** e **evento** existem sozinhos: um lutador continua cadastrado entre um evento e outro, e um evento é anunciado antes de o card estar fechado. A **luta** é o fato que liga os dois. Ela tem dados próprios (resultado, método, round, cinturão) que não pertencem nem ao atleta nem ao evento. Por isso a luta virou uma tabela associativa com chave própria, e não um campo dentro de `eventos`.

As **categorias de peso** saíram para uma tabela própria, e não um ENUM, porque têm atributos (limite em kg, gênero) e são usadas por atletas e por lutas. Mudar o nome de uma categoria muda uma linha, e não centenas.

Valores fixos e curtos que o sistema compara no código (status, modalidade, cinturão, método) ficaram como **ENUM**. A lista é pequena, não tem atributos e muda raramente.

`usuarios_admin` fica separada das pessoas do domínio. Um administrador não é um atleta.

### Como o banco evita informações inconsistentes?

| Mecanismo | Exemplo no PCC | O que impede |
|---|---|---|
| `NOT NULL` | `nome_completo`, `data_evento` | registro sem informação obrigatória |
| `UNIQUE` | `eventos.numero_edicao`, `atletas(nome_completo, data_nascimento)`, `usuarios_admin.email` | duas edições "PCC 229", o mesmo atleta cadastrado duas vezes, dois logins iguais |
| `FOREIGN KEY` | `atletas.categoria_id`, `lutas.atleta1_id` | atleta numa categoria que não existe, luta com atleta inexistente |
| `CHECK` | `nocautes <= vitorias`, `atleta1_id <> atleta2_id`, `rounds BETWEEN 1 AND 5` | cartel impossível, atleta lutando contra si mesmo |
| `ENUM` | `status`, `resultado`, `metodo` | valores fora da lista |
| Tipos `UNSIGNED` | `vitorias`, `altura_cm` | números negativos |

O PHP valida as mesmas regras antes de gravar, para mostrar mensagens claras. O banco é a última barreira: se uma requisição forjada passar pelo PHP, o MySQL recusa. A prova está em [04-testes-e-auditoria.md](04-testes-e-auditoria.md), seção "Integridade no próprio banco".

### O que acontece quando um registro relacionado é excluído?

- **Evento excluído.** As lutas do evento são apagadas junto (`ON DELETE CASCADE`). Uma luta não faz sentido sem o evento. A tela avisa antes ("As 1 luta(s) cadastrada(s) nele também serão excluídas") e confirma depois quantas lutas saíram.
- **Atleta excluído.** Se o atleta tem lutas, o banco **bloqueia** (`RESTRICT`, erro 1451). O PHP captura a exceção e sugere marcar o atleta como **inativo**. Apagar um campeão apagaria a história dos eventos em que ele lutou. Um atleta sem lutas é excluído normalmente, e a foto dele é apagada da pasta.
- **Categoria excluída.** Bloqueada enquanto houver atleta ou luta nela. Não há tela para excluir categorias.

### Quais melhorias poderiam ser feitas na modelagem?

1. **Cartel calculado, não digitado.** Hoje `vitorias`, `derrotas` e `empates` são digitados à mão e podem não bater com a tabela `lutas`. Uma `VIEW` que conte as lutas de cada atleta eliminaria a divergência para lutas dentro da PCC. O cartel anterior à PCC ficaria em colunas próprias (`cartel_externo_vitorias` e outras).
2. **Peso validado contra a categoria.** Nada impede um atleta de 95 kg no Peso Mosca (limite 56,7 kg). Detalhes em [04-testes-e-auditoria.md](04-testes-e-auditoria.md), desafio.
3. **Gênero do atleta.** Sem esse campo, não há como impedir um atleta numa categoria feminina por engano.
4. **Tabela `pesagens`** (`atleta_id`, `evento_id`, `peso_kg`, `data`), com o peso oficial de cada evento em vez de um peso único no cadastro.
5. **Tabela `paises`** no lugar dos textos livres `nacionalidade` e `pais`. Hoje "Estados Unidos" e "EUA" contam como países diferentes.
6. **Categoria da luta coerente com a dos atletas.** `lutas.categoria_id` não é comparada com a categoria dos dois atletas (lutas em outra categoria acontecem, mas deveriam ser uma escolha explícita).
