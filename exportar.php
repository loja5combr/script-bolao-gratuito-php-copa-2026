<?php
require_once 'config.php';
if (!isLoggedIn()) {
    header('Location: admin_login.php');
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=participantes_bolao.csv');

$output = fopen('php://output', 'w');
fputcsv($output, ['ID', 'Nome', 'CPF', 'Telefone', 'Cidade', 'Chave Pix', 'Data Cadastro']);

$participantes = $db->query("SELECT * FROM participantes ORDER BY id ASC")->fetchAll();

foreach ($participantes as $row) {
    fputcsv($output, [
        $row['id'],
        $row['nome'],
        $row['cpf'],
        $row['telefone'],
        $row['cidade'],
        $row['chave_pix'],
        $row['data_cadastro']
    ]);
}
fclose($output);
exit;
?>
