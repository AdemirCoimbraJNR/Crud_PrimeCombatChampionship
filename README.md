# Prime Combat Championship (PCC)

Painel administrativo de uma organização fictícia de MMA, feito em **PHP puro + PDO + MySQL**. Projeto final da disciplina Tecnologias para Internet (Senac).

![Listagem de atletas](docs/evidencias/01-listagem-atletas.png)

A equipe da PCC entra com e-mail e senha e mantém:

- **Atletas**: cartel, categoria de peso, modalidade, situação e foto.
- **Eventos**: edição, data, local e status, com a contagem de lutas de cada card.

As duas listagens têm pesquisa com `LIKE`, filtros, ordenação e paginação. Os lutadores e resultados do banco de exemplo são reais (ESPN, UFC.com e Wikipedia). A organização e os nomes dos eventos são fictícios, e o cinturão "BMF" do UFC virou o **CBB** (Cabra Bom de Briga). As fotos dos atletas têm licença livre (Wikimedia Commons), com os créditos em [docs/creditos-fotos.md](docs/creditos-fotos.md).

## Como executar (XAMPP)

1. Instale o [XAMPP](https://www.apachefriends.org/) e ligue **Apache** e **MySQL** no painel de controle.
2. Coloque o projeto em `htdocs` com o nome **`prime-combat-championship`**. O caminho da URL está fixo em `BASE_URL`, em `includes/functions.php`.

   ```bash
   cd C:\xampp\htdocs          # macOS: /Applications/XAMPP/xamppfiles/htdocs
   git clone https://github.com/AdemirCoimbraJNR/Crud_PrimeCombatChampionship.git prime-combat-championship
   ```

3. Abra o phpMyAdmin (<http://localhost/phpmyadmin>), clique em **Importar** e envie `database/database.sql`. O script cria o banco `prime_combat_championship`, as 5 tabelas e os dados de exemplo. Ele pode ser importado de novo para voltar ao estado inicial.
4. Acesse <http://localhost/prime-combat-championship/admin/login.php>.

   | E-mail | Senha |
   |---|---|
   | `admin@pcc.com` | `Admin@123` |

A conexão usa o padrão do XAMPP (`root` sem senha, porta 3306). Se o seu MySQL for diferente, ajuste as constantes em `config/database.php`.

Para gravar as fotos dos atletas, o PHP precisa de permissão de escrita em `assets/images/atletas/`.

## Estrutura

```
admin/            páginas do painel: login, logout, atletas/ e eventos/ (index, criar, editar, excluir)
config/           conexão PDO
includes/         funções, validações, formulários e layout compartilhados
assets/           CSS, JavaScript e imagens
database/         script SQL (tabelas + dados de exemplo)
docs/             documentação técnica e evidências dos testes
```

## Documentação

A documentação técnica da Parte 2 está em [`docs/`](docs/README.md):

1. [Aplicação](docs/01-aplicacao.md): arquivos, CRUDs, validações, PDO, paginação e fluxograma
2. [Banco de dados](docs/02-banco-de-dados.md): DER, chaves, cardinalidades e dicionário de dados
3. [Regras de negócio](docs/03-regras-de-negocio.md)
4. [Testes e auditoria](docs/04-testes-e-auditoria.md): 6 testes com evidências e a falha encontrada
5. [Análise crítica](docs/05-analise-critica.md)

## Segurança

- Prepared statements em todas as consultas com dado do usuário (`prepare` + `bindValue` + `execute`).
- Senhas com `password_hash` / `password_verify`.
- Token CSRF em todo formulário POST. Exclusão e logout só por POST.
- Saída escapada com `htmlspecialchars` (função `e()`) contra XSS.
- Upload de foto conferindo o tipo real do arquivo, limite de 2 MB e nome aleatório.
- Erros de banco vão para o log do servidor, nunca para a tela.

## Autor

Desenvolvido por **Ademir Junior** ([@AdemirCoimbraJNR](https://github.com/AdemirCoimbraJNR)).
