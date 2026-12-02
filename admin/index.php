<?php
/**
 * admin/index.php
 * PROVISÓRIO (Etapa 3): redireciona para a lista de atletas.
 * Na Etapa 6 este arquivo vira o dashboard completo.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

exigir_login();
redirecionar(BASE_URL . '/admin/atletas/index.php');
