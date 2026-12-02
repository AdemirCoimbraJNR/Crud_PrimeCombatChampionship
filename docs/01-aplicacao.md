# 1. Documentação da aplicação

## Objetivo

A **Prime Combat Championship (PCC)** é uma organização fictícia de MMA. O sistema é o painel administrativo da organização: a equipe da PCC entra com login e senha e mantém o cadastro de **atletas** (lutadores, cartel, categoria de peso, foto) e de **eventos** (edições numeradas, data, local, status). As **lutas** de cada evento ficam registradas no banco e ligam atletas a eventos.

Os lutadores e resultados do banco de exemplo são reais (ESPN, UFC.com e Wikipedia, consulta em 01/12/2026). A organização e os nomes dos eventos são fictícios. Onde o UFC usa o cinturão "BMF", a PCC usa o cinturão **CBB** (Cabra Bom de Briga).

### Funcionalidades

| Funcionalidade | Onde |
|---|---|
| Login com senha em hash (`password_verify`) e logout por POST | `admin/login.php`, `admin/logout.php` |
| CRUD de atletas com upload de foto | `admin/atletas/` |
| CRUD de eventos com contagem de lutas por evento | `admin/eventos/` |
| Pesquisa com `LIKE`, filtros, ordenação e paginação | `admin/atletas/index.php`, `admin/eventos/index.php` |
| Mensagens de sucesso e erro entre páginas (flash) | `includes/functions.php` |
| Confirmação antes de excluir | `assets/js/script.js` |

## Organização dos arquivos PHP

```
prime-combat-championship/
├── config/database.php        conexão PDO (cria a variável $pdo)
├── includes/
│   ├── functions.php          sessão, CSRF, login, leitura de GET/POST, validadores,
│   │                          paginação, upload de foto, formatação
│   ├── consultas.php          consultas compartilhadas (categorias, bind de filtros)
│   ├── atletas.php            coleta e validação do formulário de atleta
│   ├── eventos.php            coleta e validação do formulário de evento
│   ├── form_atleta.php        HTML do formulário de atleta (criar e editar)
│   ├── form_evento.php        HTML do formulário de evento (criar e editar)
│   ├── admin_header.php       topo do painel e menu
│   └── admin_footer.php       rodapé do painel
├── admin/
│   ├── index.php              entrada do painel (redireciona para atletas)
│   ├── login.php / logout.php
│   ├── atletas/  index.php  criar.php  editar.php  excluir.php
│   └── eventos/  index.php  criar.php  editar.php  excluir.php
├── assets/  css/style.css  js/script.js  images/
└── database/database.sql      criação das tabelas e dados de exemplo
```

A regra da organização é uma responsabilidade por arquivo:

- **Páginas** (`admin/.../*.php`) recebem a requisição, chamam a validação, executam o SQL e escolhem o que exibir.
- **Validação** (`includes/atletas.php`, `includes/eventos.php`) fica fora das páginas para que `criar.php` e `editar.php` usem exatamente as mesmas regras.
- **Formulários** (`includes/form_*.php`) são um único HTML para cadastro e edição. A página só define `$acao`, `$textoBotao` e `$editando`.
- **Conexão** fica só em `config/database.php`. Trocar usuário, senha ou banco muda um arquivo.

## Funcionamento dos CRUDs

Os dois CRUDs seguem o mesmo roteiro.

| Operação | Arquivo | Método | SQL |
|---|---|---|---|
| **C**reate | `criar.php` | GET mostra o formulário, POST grava | `INSERT INTO ... VALUES (:campo, ...)` |
| **R**ead | `index.php` | GET | `SELECT ... WHERE ... ORDER BY ... LIMIT :limite OFFSET :offset` |
| **U**pdate | `editar.php?id=N` | GET carrega o registro, POST grava | `SELECT * ... WHERE id = :id` e `UPDATE ... SET ... WHERE id = :id` |
| **D**elete | `excluir.php` | só POST | `DELETE FROM ... WHERE id = :id` |

Detalhes que valem para os dois:

- **Post/Redirect/Get.** Depois de gravar, a página chama `flash()` e `redirecionar()`. Recarregar a página de destino não reenvia o formulário.
- **Exclusão só por POST.** Um link GET poderia ser disparado por um robô ou por uma imagem em outra página. O botão Excluir é um `<form method="post">` com token CSRF, e o `script.js` pede confirmação antes do envio.
- **Volta para a mesma página.** O formulário de exclusão envia o campo `retorno` com a query string da listagem. `excluir.php` aceita só as chaves conhecidas (`busca`, `categoria`, `status`, `ordem`, `pagina`) e redireciona para a listagem com os mesmos filtros.
- **Foto do atleta.** A foto só é salva depois que o restante do formulário passou na validação. Se o `INSERT` ou o `UPDATE` falhar, o arquivo novo é apagado. A foto antiga só é apagada depois que o `UPDATE` deu certo.

## Como os formulários enviam os dados ao PHP

- **Cadastro e edição** usam `method="post"`. O formulário de atleta usa também `enctype="multipart/form-data"` por causa da foto, que chega em `$_FILES['foto']`. Os demais campos chegam em `$_POST`.
- **Pesquisa e filtros** usam `method="get"`. Os parâmetros ficam na URL (`index.php?busca=silva&categoria=4&ordem=vitorias_desc&pagina=2`), o que permite guardar ou compartilhar uma busca.
- **Leitura segura.** As funções `post()` e `get()` de `functions.php` devolvem sempre uma string sem espaços nas pontas. Se alguém enviar um array (`busca[]=x`), elas devolvem `''`.
- **Token CSRF.** Todo `<form method="post">` leva `csrf_campo()`, um campo oculto com um token aleatório guardado na sessão. `csrf_valido()` compara o token enviado com `hash_equals()`. Sem token válido, nada é gravado.

## Como são feitas as validações

A validação acontece em três camadas, e só a primeira pode ser burlada pelo usuário.

1. **Navegador (HTML).** `required`, `maxlength`, `min`, `max`, `type="date"`. Serve de conforto para o usuário. Não é segurança, porque basta editar o HTML.
2. **Servidor (PHP).** `validar_atleta()` e `validar_evento()` conferem cada campo e devolvem um array `['campo' => 'mensagem']`. Array vazio significa que tudo está certo. Cada erro aparece embaixo do campo correspondente, e o formulário volta preenchido. Os validadores genéricos ficam em `functions.php`.

   | Função | O que confere |
   |---|---|
   | `id_valido()` | inteiro maior ou igual a 1 (`FILTER_VALIDATE_INT`) |
   | `validar_inteiro()` | inteiro dentro de um intervalo ("12.5" e "abc" falham) |
   | `validar_decimal()` | número com vírgula ou ponto dentro de um intervalo |
   | `validar_data()` | formato `AAAA-MM-DD` e data existente (rejeita 2025-02-30) |
   | `validar_hora()` | `HH:MM` ou `HH:MM:SS` |
   | `valor_permitido()` | valor dentro da lista do ENUM (selects) |

   As regras de negócio também ficam aqui: idade entre 18 e 65 anos, nocautes menores ou iguais às vitórias, categoria existente no banco, edição única, evento futuro que não pode estar "realizado".
3. **Banco (MySQL).** `NOT NULL`, `UNIQUE`, `FOREIGN KEY`, `ENUM` e `CHECK`. Se algo escapar do PHP, o banco recusa a gravação. O PHP captura a `PDOException` de código `23000` e mostra uma mensagem amigável.

A evidência das três camadas está em [04-testes-e-auditoria.md](04-testes-e-auditoria.md), teste T6.

## Como o PDO se conecta e executa operações

`config/database.php` monta o DSN e cria a conexão:

```php
$dsn = 'mysql:host=localhost;port=3306;dbname=prime_combat_championship;charset=utf8mb4';
$pdo = new PDO($dsn, 'root', '', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erro de SQL vira exceção
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // $linha['nome']
    PDO::ATTR_EMULATE_PREPARES   => false,                  // prepared statements reais
]);
```

Se a conexão falhar, o erro técnico vai para o log do servidor (`error_log`) e a tela mostra só uma mensagem genérica. O texto da exceção poderia revelar usuário, host e estrutura do banco.

Toda consulta com dado do usuário segue os mesmos quatro passos:

```php
$stmt = $pdo->prepare('SELECT * FROM atletas WHERE id = :id');  // 1. SQL com marcador
$stmt->bindValue(':id', $id, PDO::PARAM_INT);                     // 2. valor e tipo
$stmt->execute();                                                 // 3. executa
$atleta = $stmt->fetch();                                         // 4. lê o resultado
```

- `fetch()` devolve uma linha (ou `false`), `fetchAll()` devolve todas, e `fetchColumn()` devolve um valor só (usado em `COUNT(*)`).
- Com `EMULATE_PREPARES` desligado, o MySQL recebe o SQL e os valores separadamente. O valor nunca vira código SQL.
- `query()` sem `prepare()` só é usado quando não há nenhum dado do usuário na consulta, como em `listar_categorias()`.
- Valores opcionais vazios vão para o banco como `NULL` com `PDO::PARAM_NULL` (apelido, nocautes, foto).

## Pesquisa, filtros, ordenação e paginação

A listagem de atletas (`admin/atletas/index.php`) faz tudo isto numa única tela:

**Pesquisa com LIKE.** O termo digitado é procurado no nome e no apelido:

```sql
WHERE (a.nome_completo LIKE :busca_nome OR a.apelido LIKE :busca_apelido)
```

`termo_like()` escapa `%`, `_` e `\` digitados pelo usuário e coloca os curingas nas pontas (`silva` vira `%silva%`). Sem o escape, digitar `%` traria todos os registros.

**Filtros.** Categoria e situação entram no `WHERE` só se foram escolhidos. O PHP monta duas listas: `$where` recebe trechos fixos de SQL escritos por nós, e `$params` recebe os valores. Depois:

```php
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
```

**Ordenação.** `ORDER BY` não aceita `bindValue`. Por isso o usuário envia só uma chave (`vitorias_desc`), e o PHP busca o trecho SQL numa lista fixa:

```php
$ordenacoes = ['nome_asc' => 'a.nome_completo ASC', 'vitorias_desc' => 'a.vitorias DESC, a.nome_completo ASC', ...];
$orderBy = ordenacao_segura($ordenacoes, $ordem, 'nome_asc');
```

Uma chave desconhecida cai na ordenação padrão. Nenhum texto do usuário entra no SQL.

**Paginação.** São duas consultas com os mesmos filtros:

1. `SELECT COUNT(*) ... WHERE ...` conta o total. `paginar()` calcula `total_paginas = ceil(total / 8)`, valida o número da página (inválida vira 1, maior que a última vira a última) e calcula `offset = (pagina - 1) * 8`.
2. `SELECT ... WHERE ... ORDER BY ... LIMIT :limite OFFSET :offset` traz só os 8 registros da página. `LIMIT` e `OFFSET` usam `bindValue(..., PDO::PARAM_INT)`.

`bindar_parametros()` liga os mesmos `$params` nas duas consultas. `url_com_filtros()` monta os links das páginas mantendo busca, filtros e ordem.

A listagem de eventos faz o mesmo: busca pelo nome, filtro por status, ordenação por data ou nome, e uma subconsulta que conta as lutas de cada evento.

## Fluxograma: do formulário ao banco

O caminho do cadastro de um atleta (`admin/atletas/criar.php`). Edição e eventos seguem o mesmo desenho.

```mermaid
flowchart TD
    A([Administrador preenche o formulário]) --> B{Validação HTML<br/>required, min, max}
    B -- campo inválido --> A
    B -- ok --> C[POST para criar.php<br/>$_POST + $_FILES + csrf_token]
    C --> D{exigir_login<br/>sessão ativa?}
    D -- não --> L[Redireciona para login.php]
    D -- sim --> E{csrf_valido?}
    E -- não --> R[Erro: sessão expirada<br/>formulário volta preenchido]
    E -- sim --> F[coletar_dados_atleta<br/>post: trim e só string]
    F --> G{validar_atleta<br/>campos, idade, cartel,<br/>categoria existe, duplicidade}
    G -- erros --> R2[Mostra erro em cada campo<br/>formulário volta preenchido]
    G -- ok --> H{enviar_foto<br/>tipo real, até 2 MB}
    H -- erro --> R2
    H -- ok --> I[prepare INSERT<br/>bindValue com tipos<br/>execute]
    I --> J[("MySQL<br/>NOT NULL, UNIQUE,<br/>FK, CHECK")]
    J -- PDOException 23000 --> K[Apaga a foto enviada<br/>mensagem amigável]
    K --> R2
    J -- gravado --> M[flash sucesso]
    M --> N[redirecionar para index.php<br/>Post/Redirect/Get]
    N --> O([Listagem com a mensagem<br/>e o novo atleta])
```

E o caminho da pesquisa (GET), da URL até a tabela na tela:

```mermaid
flowchart LR
    A([Filtros na tela]) -->|GET busca, categoria,<br/>status, ordem, pagina| B[get + validação<br/>id_valido, valor_permitido]
    B --> C[Monta $where e $params<br/>ORDER BY da lista fixa]
    C --> D[(SELECT COUNT)]
    D --> E[paginar: total,<br/>páginas, offset]
    E --> F[(SELECT ... LIMIT OFFSET)]
    F --> G[fetchAll]
    G --> H(["Tabela escapada com e()<br/>contra XSS + links<br/>de página"])
```
