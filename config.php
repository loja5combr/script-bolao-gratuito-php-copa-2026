<?php
session_start();

// Fuso horário brasileiro (Brasília)
date_default_timezone_set('America/Sao_Paulo');

define('DB_PATH', 'database.sqlite');
define('ADMIN_USER', 'admin');
define('SYSTEM_NAME', 'Bolão Gratuito');
define('MINUTOS_ENCERRAMENTO', 2); // Apostas fecham N minutos antes do jogo

try {
    $db = new PDO('sqlite:' . DB_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erro ao conectar ao banco de dados: " . $e->getMessage());
}

function isLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function sanitize($data) {
    return htmlspecialchars(trim($data));
}

function formatCPF($cpf) {
    $cpf = preg_replace("/[^0-9]/", "", $cpf);
    return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
}

function mascararNome($nome) {
    $partes = explode(' ', trim($nome));
    $total = count($partes);
    if ($total <= 1) return $partes[0];
    if ($total == 2) return $partes[0] . ' ****';
    
    // Mantém primeiro e último, mascara os do meio
    $resultado = [$partes[0]];
    for ($i = 1; $i < $total - 1; $i++) {
        $resultado[] = '****';
    }
    $resultado[] = $partes[$total - 1];
    return implode(' ', $resultado);
}

function validarCPF($cpf) {
    $cpf = preg_replace("/[^0-9]/", "", $cpf);
    
    if (strlen($cpf) != 11) return false;
    
    // Verifica se todos os dígitos são iguais
    if (preg_match('/^(\d)\1{10}$/', $cpf)) return false;
    
    // Valida dígito verificador 1
    $soma = 0;
    for ($i = 0; $i < 9; $i++) {
        $soma += $cpf[$i] * (10 - $i);
    }
    $digito1 = ($soma * 10) % 11;
    if ($digito1 == 10) $digito1 = 0;
    if ($cpf[9] != $digito1) return false;
    
    // Valida dígito verificador 2
    $soma = 0;
    for ($i = 0; $i < 10; $i++) {
        $soma += $cpf[$i] * (11 - $i);
    }
    $digito2 = ($soma * 10) % 11;
    if ($digito2 == 10) $digito2 = 0;
    if ($cpf[10] != $digito2) return false;
    
    return true;
}
?>
