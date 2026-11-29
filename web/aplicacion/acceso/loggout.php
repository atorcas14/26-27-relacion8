<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

$acceso->quitarRegistroUsuario();
header("Location: ../personalizar/index.php");
exit;