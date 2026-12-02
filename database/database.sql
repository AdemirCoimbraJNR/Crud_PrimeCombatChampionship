-- =====================================================================
-- PRIME COMBAT CHAMPIONSHIP (PCC) - Banco de dados  (versão 2)
-- Compatível com MySQL 5.7+/8.x e MariaDB 10.2+ (XAMPP)
--
-- DADOS: lutadores e resultados REAIS, extraídos de ESPN, UFC.com e
-- Wikipedia (consulta em 01/12/2026). A organização PCC e os nomes dos
-- eventos são fictícios. Onde o UFC usa o cinturão "BMF", a PCC usa o
-- cinturão "CBB" (Cabra Bom de Briga).
--
-- Como usar: phpMyAdmin > Importar > selecionar este arquivo.
-- Pode ser importado várias vezes (recria as tabelas do zero).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS prime_combat_championship
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE prime_combat_championship;

DROP TABLE IF EXISTS lutas;
DROP TABLE IF EXISTS atletas;
DROP TABLE IF EXISTS eventos;
DROP TABLE IF EXISTS categorias_peso;
DROP TABLE IF EXISTS usuarios_admin;

-- ---------------------------------------------------------------------
-- 1) USUÁRIOS DO PAINEL (senha guardada só como hash)
-- ---------------------------------------------------------------------
CREATE TABLE usuarios_admin (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL,
  senha_hash  VARCHAR(255) NOT NULL,
  criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 2) CATEGORIAS DE PESO
-- ---------------------------------------------------------------------
CREATE TABLE categorias_peso (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome       VARCHAR(50) NOT NULL,
  limite_kg  DECIMAL(5,1) NOT NULL,
  genero     ENUM('masculino','feminino') NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categoria_nome (nome),
  CONSTRAINT ck_categoria_limite CHECK (limite_kg > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 3) ATLETAS
-- nocautes é OPCIONAL (NULL = sem dado), pois nem toda fonte informa.
-- ---------------------------------------------------------------------
CREATE TABLE atletas (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome_completo    VARCHAR(120) NOT NULL,
  apelido          VARCHAR(60)  DEFAULT NULL,
  nacionalidade    VARCHAR(60)  NOT NULL,
  data_nascimento  DATE NOT NULL,
  altura_cm        SMALLINT UNSIGNED NOT NULL,
  peso_kg          DECIMAL(5,2) NOT NULL,
  categoria_id     INT UNSIGNED NOT NULL,
  modalidade       ENUM('MMA','Muay Thai','Jiu-Jitsu','Boxe','Wrestling','Judô','Karatê')
                   NOT NULL DEFAULT 'MMA',
  vitorias         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  derrotas         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  empates          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  nocautes         SMALLINT UNSIGNED DEFAULT NULL,
  foto             VARCHAR(255) DEFAULT NULL,
  status           ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
  criado_em        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_atleta_nome_nasc (nome_completo, data_nascimento),
  KEY idx_atleta_nome (nome_completo),
  KEY idx_atleta_apelido (apelido),
  KEY idx_atleta_categoria (categoria_id),
  KEY idx_atleta_vitorias (vitorias),
  CONSTRAINT fk_atleta_categoria FOREIGN KEY (categoria_id)
    REFERENCES categorias_peso (id),
  CONSTRAINT ck_atleta_altura   CHECK (altura_cm BETWEEN 100 AND 250),
  CONSTRAINT ck_atleta_peso     CHECK (peso_kg > 0),
  CONSTRAINT ck_atleta_nocautes CHECK (nocautes IS NULL OR nocautes <= vitorias)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 4) EVENTOS
-- ---------------------------------------------------------------------
CREATE TABLE eventos (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome           VARCHAR(120) NOT NULL,
  numero_edicao  SMALLINT UNSIGNED NOT NULL,
  data_evento    DATE NOT NULL,
  horario        TIME NOT NULL,
  local          VARCHAR(120) NOT NULL,
  cidade         VARCHAR(80)  NOT NULL,
  pais           VARCHAR(60)  NOT NULL,
  descricao      TEXT DEFAULT NULL,
  status         ENUM('agendado','realizado','cancelado') NOT NULL DEFAULT 'agendado',
  criado_em      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_evento_edicao (numero_edicao),
  KEY idx_evento_nome (nome),
  KEY idx_evento_data (data_evento),
  KEY idx_evento_status (status),
  CONSTRAINT ck_evento_edicao CHECK (numero_edicao > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- 5) LUTAS
-- cinturao: o que estava em jogo na luta
--   nenhum | campeonato (título PCC) | interino | CBB (Cabra Bom de Briga)
-- Regra de convenção: atleta1 = campeão/cabeça de cartaz quando há título.
-- ---------------------------------------------------------------------
CREATE TABLE lutas (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  evento_id       INT UNSIGNED NOT NULL,
  atleta1_id      INT UNSIGNED NOT NULL,
  atleta2_id      INT UNSIGNED NOT NULL,
  categoria_id    INT UNSIGNED NOT NULL,
  rounds          TINYINT UNSIGNED NOT NULL DEFAULT 3,
  luta_principal  TINYINT(1) NOT NULL DEFAULT 0,
  cinturao        ENUM('nenhum','campeonato','interino','CBB') NOT NULL DEFAULT 'nenhum',
  resultado       ENUM('agendada','atleta1','atleta2','empate','sem_resultado')
                  NOT NULL DEFAULT 'agendada',
  metodo          ENUM('KO','TKO','Finalização','Decisão unânime','Decisão dividida',
                       'Decisão técnica','Desqualificação') DEFAULT NULL,
  round_final     TINYINT UNSIGNED DEFAULT NULL,
  tempo_final     TIME DEFAULT NULL,
  criado_em       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_luta_evento (evento_id),
  KEY idx_luta_atleta1 (atleta1_id),
  KEY idx_luta_atleta2 (atleta2_id),
  KEY idx_luta_categoria (categoria_id),
  CONSTRAINT fk_luta_evento FOREIGN KEY (evento_id)
    REFERENCES eventos (id) ON DELETE CASCADE,
  CONSTRAINT fk_luta_atleta1 FOREIGN KEY (atleta1_id) REFERENCES atletas (id),
  CONSTRAINT fk_luta_atleta2 FOREIGN KEY (atleta2_id) REFERENCES atletas (id),
  CONSTRAINT fk_luta_categoria FOREIGN KEY (categoria_id)
    REFERENCES categorias_peso (id),
  CONSTRAINT ck_luta_atletas_diferentes CHECK (atleta1_id <> atleta2_id),
  CONSTRAINT ck_luta_rounds CHECK (rounds BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =====================================================================
-- DADOS
-- =====================================================================

-- Administrador de demonstração
-- E-mail: admin@pcc.com   |   Senha: Admin@123   (TROQUE depois!)
INSERT INTO usuarios_admin (nome, email, senha_hash) VALUES
('Administrador PCC', 'admin@pcc.com',
 '$2y$10$UbJBXPvqALs23cK6QGQC3uC8rLb5rkuHmIv8Zw/2XSPfehXoyYZ7W');

-- Categorias de peso (ids 1 a 10)
INSERT INTO categorias_peso (nome, limite_kg, genero) VALUES
('Peso Mosca',            56.7,  'masculino'),
('Peso Galo',             61.2,  'masculino'),
('Peso Pena',             65.8,  'masculino'),
('Peso Leve',             70.3,  'masculino'),
('Peso Meio-Médio',       77.1,  'masculino'),
('Peso Médio',            83.9,  'masculino'),
('Peso Meio-Pesado',      93.0,  'masculino'),
('Peso Pesado',          120.2,  'masculino'),
('Peso Palha Feminino',   52.2,  'feminino'),
('Peso Mosca Feminino',   56.7,  'feminino');

-- ---------------------------------------------------------------------
-- Atletas (ids 1 a 16)
-- Cartel (V-D-E): ESPN/UFC.com/Wikipedia, rankings de 10/11/2026.
--   * Não-disputas (NC) não são contadas, pois não há coluna para elas.
--   * Peso = limite da categoria em que o atleta compete (referência).
--   * Altura: valores de referência; confira no CRUD se necessário.
--   * nocautes = NULL quando não há fonte confiável.
-- ---------------------------------------------------------------------
INSERT INTO atletas
(nome_completo, apelido, nacionalidade, data_nascimento, altura_cm, peso_kg,
 categoria_id, modalidade, vitorias, derrotas, empates, nocautes, status) VALUES
('Anderson Silva',          'The Spider',            'Brasil',          '1975-04-14', 188, 83.90, 6, 'Muay Thai', 34, 11, 0, NULL, 'inativo'),
('Vitor Belfort',           'The Phenom',            'Brasil',          '1977-04-01', 183, 83.90, 6, 'Jiu-Jitsu', 26, 14, 0, NULL, 'inativo'),
('Jon Jones',               'Bones',                 'Estados Unidos',  '1987-07-19', 193, 93.00, 7, 'Wrestling', 28,  1, 0, NULL, 'inativo'),
('Ryan Bader',              'Darth',                 'Estados Unidos',  '1983-06-07', 188, 93.00, 7, 'Wrestling', 31,  8, 0, NULL, 'inativo'),
('Khabib Nurmagomedov',     'The Eagle',             'Rússia',          '1988-09-20', 178, 70.30, 4, 'Wrestling', 29,  0, 0, NULL, 'inativo'),
('Conor McGregor',          'The Notorious',         'Irlanda',         '1988-07-14', 175, 70.30, 4, 'MMA',       22,  7, 0, NULL, 'ativo'),
('Alex Pereira',            'Poatan',                'Brasil',          '1987-01-07', 193, 93.00, 7, 'Muay Thai', 13,  4, 0, NULL, 'ativo'),
('Israel Adesanya',         'The Last Stylebender',  'Nova Zelândia',   '1989-07-22', 193, 83.90, 6, 'Muay Thai', 24,  6, 0, NULL, 'ativo'),
('Jamahal Hill',            'Sweet Dreams',          'Estados Unidos',  '1991-05-19', 193, 93.00, 7, 'MMA',       12,  4, 0,    7, 'ativo'),
('Ciryl Gane',              'Bon Gamin',             'França',          '1990-04-12', 193, 120.20, 8, 'Muay Thai', 15,  2, 0, NULL, 'ativo'),
('Justin Gaethje',          'The Highlight',         'Estados Unidos',  '1988-11-14', 180, 70.30, 4, 'Wrestling', 28,  5, 0, NULL, 'ativo'),
('Ilia Topuria',            'El Matador',            'Geórgia',         '1997-01-21', 170, 70.30, 4, 'MMA',       17,  1, 0, NULL, 'ativo'),
('Sean O''Malley',          'Suga',                  'Estados Unidos',  '1994-10-24', 180, 61.20, 2, 'MMA',       20,  3, 0, NULL, 'ativo'),
('Aiemann Zahabi',          NULL,                    'Canadá',          '1987-11-19', 170, 61.20, 2, 'MMA',       14,  3, 0, NULL, 'ativo'),
('Max Holloway',            'Blessed',               'Estados Unidos',  '1991-12-04', 180, 70.30, 4, 'MMA',       28,  9, 0, NULL, 'ativo'),
('Charles Oliveira',        'Do Bronx',              'Brasil',          '1989-10-17', 178, 70.30, 4, 'Jiu-Jitsu', 37, 11, 0, NULL, 'ativo');

-- Fotos dos atletas: arquivos em assets/images/atletas/, licenças livres
-- (Wikimedia Commons). Autores e licenças em docs/creditos-fotos.md.
-- Jamahal Hill fica sem foto: não há foto dele com licença livre.
UPDATE atletas SET foto = CASE nome_completo
  WHEN 'Anderson Silva' THEN 'pcc-anderson-silva.jpg'
  WHEN 'Vitor Belfort' THEN 'pcc-vitor-belfort.jpg'
  WHEN 'Jon Jones' THEN 'pcc-jon-jones.jpg'
  WHEN 'Ryan Bader' THEN 'pcc-ryan-bader.jpg'
  WHEN 'Khabib Nurmagomedov' THEN 'pcc-khabib-nurmagomedov.jpg'
  WHEN 'Conor McGregor' THEN 'pcc-conor-mcgregor.jpg'
  WHEN 'Alex Pereira' THEN 'pcc-alex-pereira.jpg'
  WHEN 'Israel Adesanya' THEN 'pcc-israel-adesanya.jpg'
  WHEN 'Ciryl Gane' THEN 'pcc-ciryl-gane.jpg'
  WHEN 'Justin Gaethje' THEN 'pcc-justin-gaethje.jpg'
  WHEN 'Ilia Topuria' THEN 'pcc-ilia-topuria.jpg'
  WHEN 'Sean O''Malley' THEN 'pcc-sean-omalley.jpg'
  WHEN 'Aiemann Zahabi' THEN 'pcc-aiemann-zahabi.jpg'
  WHEN 'Max Holloway' THEN 'pcc-max-holloway.jpg'
  WHEN 'Charles Oliveira' THEN 'pcc-charles-oliveira.jpg'
  ELSE NULL END;

-- ---------------------------------------------------------------------
-- Eventos (ids 1 a 7), em ordem cronológica.
-- Nomes PCC; datas, locais e cards seguem os eventos reais de referência.
-- ---------------------------------------------------------------------
INSERT INTO eventos
(nome, numero_edicao, data_evento, horario, local, cidade, pais, descricao, status) VALUES
('PCC 126: Silva vs. Belfort', 126, '2011-02-05', '22:00:00',
 'Mandalay Bay Events Center', 'Las Vegas', 'Estados Unidos',
 'Anderson Silva defendeu o cinturão dos médios com um nocaute de chute frontal sobre Vitor Belfort. Jon Jones finalizou Ryan Bader e garantiu a disputa pelo título dos meio-pesados.',
 'realizado'),
('PCC 229: Khabib vs. McGregor', 229, '2018-10-06', '22:00:00',
 'T-Mobile Arena', 'Las Vegas', 'Estados Unidos',
 'Khabib Nurmagomedov finalizou Conor McGregor no quarto round e manteve o cinturão dos leves, em um dos pay-per-views mais vendidos da história do MMA.',
 'realizado'),
('PCC 281: Adesanya vs. Pereira', 281, '2022-11-12', '22:00:00',
 'Madison Square Garden', 'Nova York', 'Estados Unidos',
 'No Madison Square Garden, Alex Pereira nocauteou o campeão Israel Adesanya no quinto round e conquistou o cinturão dos médios.',
 'realizado'),
('PCC 300: Pereira vs. Hill', 300, '2024-04-13', '22:00:00',
 'T-Mobile Arena', 'Las Vegas', 'Estados Unidos',
 'O 300º evento numerado. Alex Pereira nocauteou Jamahal Hill no primeiro round, e Max Holloway nocauteou Justin Gaethje no último segundo da luta pelo cinturão CBB.',
 'realizado'),
('PCC 326: Holloway vs. Oliveira 2', 326, '2026-03-07', '22:00:00',
 'T-Mobile Arena', 'Las Vegas', 'Estados Unidos',
 'Revanche pelo cinturão CBB: Charles Oliveira dominou Max Holloway por cinco rounds e levou o título por decisão unânime.',
 'realizado'),
('PCC Freedom 250: Topuria vs. Gaethje', 250, '2026-06-14', '20:00:00',
 'South Lawn da Casa Branca', 'Washington, D.C.', 'Estados Unidos',
 'Evento histórico no gramado da Casa Branca. Justin Gaethje venceu Ilia Topuria por parada do córner no quarto round, e Ciryl Gane nocauteou Alex Pereira no segundo.',
 'realizado'),
('PCC 335: Oliveira vs. Lopes', 335, '2026-12-12', '21:00:00',
 'T-Mobile Arena', 'Las Vegas', 'Estados Unidos',
 'Charles Oliveira defende o cinturão CBB contra Diego Lopes. No co-evento principal, Alex Pereira enfrenta Sergei Pavlovich nos pesos-pesados.',
 'agendado');

-- ---------------------------------------------------------------------
-- Lutas (ids 1 a 10). Só entram lutas cujos atletas estão cadastrados;
-- novas lutas podem ser adicionadas depois pelo CRUD de lutas.
-- Em lutas decididas por pontos, round_final e tempo_final ficam NULL.
-- ---------------------------------------------------------------------
INSERT INTO lutas
(evento_id, atleta1_id, atleta2_id, categoria_id, rounds, luta_principal,
 cinturao, resultado, metodo, round_final, tempo_final) VALUES
-- PCC 126
(1,  1,  2, 6, 5, 1, 'campeonato', 'atleta1', 'KO',              1, '00:03:25'),  -- Silva x Belfort
(1,  3,  4, 7, 3, 0, 'nenhum',     'atleta1', 'Finalização',     2, '00:04:20'),  -- Jones x Bader
-- PCC 229
(2,  5,  6, 4, 5, 1, 'campeonato', 'atleta1', 'Finalização',     4, '00:03:03'),  -- Khabib x McGregor
-- PCC 281 (Adesanya era o campeão; Pereira venceu)
(3,  8,  7, 6, 5, 1, 'campeonato', 'atleta2', 'TKO',             5, '00:02:01'),  -- Adesanya x Pereira
-- PCC 300
(4,  7,  9, 7, 5, 1, 'campeonato', 'atleta1', 'KO',              1, '00:03:14'),  -- Pereira x Hill
(4, 11, 15, 4, 5, 0, 'CBB',        'atleta2', 'KO',              5, '00:04:59'),  -- Gaethje x Holloway
-- PCC 326 (Holloway era o campeão do CBB; Oliveira venceu)
(5, 15, 16, 4, 5, 1, 'CBB',        'atleta2', 'Decisão unânime', NULL, NULL),     -- Holloway x Oliveira
-- PCC Freedom 250
(6, 12, 11, 4, 5, 1, 'campeonato', 'atleta2', 'TKO',             4, '00:05:00'),  -- Topuria x Gaethje (parada do córner)
(6,  7, 10, 8, 5, 0, 'interino',   'atleta2', 'TKO',             2, '00:01:27'),  -- Pereira x Gane
(6, 13, 14, 2, 3, 0, 'nenhum',     'atleta1', 'TKO',             2, '00:04:02');  -- O'Malley x Zahabi
