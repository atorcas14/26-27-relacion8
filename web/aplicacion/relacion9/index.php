<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");
include_once(dirname(__FILE__) . "/../../scripts/datos/usuarios_comun.php");
exigirPermisos($acceso, [2]);
//controlador
$barraUbi = [
    ["TEXTO" => "Inicio", "LINK" => "/index.php"],
    ["TEXTO" => "Usuarios", "LINK" => ""]
];

$filtros = [
    "nick" => trim((string)($_GET["nick"] ?? "")),
    "provincia" => trim((string)($_GET["provincia"] ?? "")),
    "borrado" => (string)($_GET["borrado"] ?? ""),
];
$orden = (string)($_GET["orden"] ?? "nick");
$asc = (($_GET["dir"] ?? "asc") !== "desc");
$puedeEditar = $acceso->puedePermiso(3);
$filas = UsuariosBD::listar($filtros, $orden, $asc);

inicioCabecera("USUARIOS");
cabecera();
finCabecera();
inicioCuerpo("Usuarios", $barraUbi);
cuerpo($filas, $filtros, $orden, $asc, $puedeEditar);
finCuerpo();

// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo($filas, $filtros, $orden, $asc, $puedeEditar)
{
    echo "<div id='documento'><h2>Usuarios</h2>";

    echo "<form method='get' action='" . uEsc($_SERVER["PHP_SELF"]) . "'>";
    echo "Nick: <input type='text' name='nick' value='" . uEsc($filtros["nick"]) . "'> ";
    echo "Provincia: <input type='text' name='provincia' value='" . uEsc($filtros["provincia"]) . "'> ";
    echo "Borrado: <select name='borrado'>";
    foreach (["" => "Todos", "0" => "No", "1" => "Sí"] as $v => $t) {
        echo "<option value='$v'" . ($filtros["borrado"] === (string)$v ? " selected" : "") . ">$t</option>";
    }
    echo "</select> Ordenar por: <select name='orden'>";
    foreach (UsuariosBD::ORDENES as $o) {
        echo "<option value='$o'" . ($orden === $o ? " selected" : "") . ">" . uEsc($o) . "</option>";
    }
    echo "</select> <select name='dir'><option value='asc'" . ($asc ? " selected" : "") . ">Ascendente</option>";
    echo "<option value='desc'" . (!$asc ? " selected" : "") . ">Descendente</option></select> ";
    echo "<input type='submit' value='Filtrar'></form>";

    if ($puedeEditar) echo "<p><a href='nuevoUsuario.php'>Nuevo usuario</a></p>";

    echo "<table border='1' cellpadding='4'><tr><th>Nick</th><th>Nombre</th><th>NIF</th><th>Provincia</th>"
        . "<th>Nacimiento</th><th>Borrado</th><th>Acciones</th></tr>";
    foreach ($filas as $f) {
        $c = (int)$f["cod_usuario"];
        echo "<tr><td>" . uEsc($f["nick"]) . "</td><td>" . uEsc($f["nombre"]) . "</td><td>" . uEsc($f["nif"])
            . "</td><td>" . uEsc($f["provincia"]) . "</td><td>" . uEsc(fechaDeBD($f["fecha_nacimiento"]))
            . "</td><td>" . ($f["borrado"] ? "Sí" : "No") . "</td><td><a href='verUsuario.php?cod=$c'>Ver</a>";
        if ($puedeEditar) {
            echo " | <a href='modificarUsuario.php?cod=$c'>Modificar</a> | <a href='borrarUsuario.php?cod=$c'>Borrar</a>";
        }
        echo "</td></tr>";
    }
    if (!$filas) echo "<tr><td colspan='7'>No hay usuarios</td></tr>";
    echo "</table></div>";
}