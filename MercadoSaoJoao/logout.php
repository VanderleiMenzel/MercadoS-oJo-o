<?php
session_start();
unset($_SESSION['usuario_id']);
unset($_SESSION['usuario_nome']);
header("Location: index.php");
exit;
?>
