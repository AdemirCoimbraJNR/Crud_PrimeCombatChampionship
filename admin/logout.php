<?php
/**
 * admin/logout.php
 * Encerra a sessão. Só aceita POST com token CSRF (o botão "Sair" do menu).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    fazer_logout();
    session_start();   // nova sessão só para mostrar a mensagem
    flash('sucesso', 'Você saiu do painel.');
}

redirecionar(BASE_URL . '/admin/login.php');
