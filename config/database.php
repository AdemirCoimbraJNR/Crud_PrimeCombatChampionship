<?php
/**
 * config/database.php
 * Conexão com o MySQL/MariaDB usando PDO.
 *
 * Este arquivo cria a variável $pdo, que será usada em todas as páginas
 * que precisam acessar o banco:  require_once __DIR__ . '/../config/database.php';
 */

// ---- Dados de conexão (padrão do XAMPP) --------------------------------
const DB_HOST    = 'localhost';
const DB_PORTA   = '3306';
const DB_NOME    = 'prime_combat_championship';
const DB_USUARIO = 'root';   // usuário padrão do XAMPP
const DB_SENHA   = '';       // senha padrão do XAMPP: vazia
const DB_CHARSET = 'utf8mb4';

// ---- DSN: "endereço" do banco ------------------------------------------
$dsn = 'mysql:host=' . DB_HOST
     . ';port=' . DB_PORTA
     . ';dbname=' . DB_NOME
     . ';charset=' . DB_CHARSET;

// ---- Opções do PDO -----------------------------------------------------
$opcoes = [
    // Erros de SQL viram exceções (PDOException), que podemos tratar com try/catch
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    // fetch() e fetchAll() devolvem arrays associativos: $linha['nome']
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Prepared statements REAIS (o MySQL recebe a consulta e os valores
    // separados). É a proteção mais forte contra SQL Injection e também
    // permite usar LIMIT/OFFSET com bindValue(..., PDO::PARAM_INT).
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// ---- Conexão -----------------------------------------------------------
try {
    $pdo = new PDO($dsn, DB_USUARIO, DB_SENHA, $opcoes);
} catch (PDOException $e) {
    // Detalhes técnicos vão para o log do servidor, nunca para a tela
    // (a mensagem de erro poderia revelar usuário, host e estrutura do banco).
    error_log('Erro de conexão com o banco: ' . $e->getMessage());
    http_response_code(500);
    die('Não foi possível conectar ao banco de dados. '
      . 'Verifique se o MySQL está ligado no XAMPP e se o banco foi importado.');
}
