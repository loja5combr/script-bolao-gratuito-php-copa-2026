<?php
session_start();
unset($_SESSION['participante_id']);
unset($_SESSION['participante_nome']);
header('Location: index.php');
exit;
?>
