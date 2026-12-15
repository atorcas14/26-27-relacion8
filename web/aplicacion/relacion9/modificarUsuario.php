<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");
include_once(dirname(__FILE__) . "/../../scripts/datos/usuarios_comun.php");
exigirPermisos($acceso, [2, 3]);
//controlador
$barraUbi = [
    ["TEXTO" => "Inicio", "LINK" => "/index.php"],
    ["TEXTO" => "Usuarios", "LINK" => "/aplicacion/usuarios/index.php"],
    ["TEXTO" => "Modificar", "LINK" => ""]
];

[$cod, $fila] = usuarioDeGet();
$roles = $acl->dameRoles();
$codAcl = $acl->getCodUsuario($fila["nick"]);
$errores = [];
$mensajePass = "";

$datos = array_merge(datosVacios(), $fila);
$datos["fecha"] = fechaDeBD($fila["fecha_nacimiento"]);
$datos["role"] = $codAcl === false ? "" : $acl->getUsuarioRole($codAcl);

// ---- Datos y role ----
if (isset($_POST["guardar"])) {
    [$datos, $errores] = recogerUsuario(false, $roles, $acl, $fila);
    $datos["foto"] = $fila["foto"];

    if (!$errores) {
        $errFoto = null;
        $nueva = procesarFoto($errFoto);
        if ($nueva === null) {
            $errores["foto"][] = $errFoto;
        } else {
            $anterior = $fila["foto"];
            if ($nueva !== "") $datos["foto"] = $nueva;
            $datos["fecha_bd"] = $datos["fecha"] === "" ? null : fechaABD($datos["fecha"]);

            if (UsuariosBD::modificar($cod, $datos)) {
                if ($codAcl !== false) {
                    $acl->setNombre($codAcl, $datos["nombre"]);
                    $acl->setUsuarioRole($codAcl, (int)$datos["role"]);
                }
                if ($nueva !== "" && $anterior !== "") {
                    @unlink(dirname(__FILE__) . "/../../imagenes/fotos/" . basename($anterior));
                }
                header("Location: verUsuario.php?cod=$cod");
                exit;
            }
            $errores["nombre"][] = "No se pudo actualizar el usuario";
        }
    }
}

// ---- Contraseña (formulario aparte) ----
if (isset($_POST["cambiar_pass"])) {
    $p1 = uPost("contrasena");
    if (strlen($p1) < 6 || strlen($p1) > 50) $errores["contrasena"][] = "Entre 6 y 50 caracteres";
    elseif ($p1 !== uPost("contrasena2")) $errores["contrasena"][] = "Las contraseñas no coinciden";
    elseif ($codAcl === false || !$acl->setContrasenia($codAcl, $p1)) $errores["contrasena"][] = "No se pudo cambiar la contraseña";
    else $mensajePass = "Contraseña cambiada";
}

inicioCabecera("MODIFICAR USUARIO");
cabecera();
finCabecera();
inicioCuerpo("Modificar usuario", $barraUbi);
cuerpo($datos, $errores, $roles, $cod, $mensajePass);
finCuerpo();

// **********************************************************

//vista
function cabecera() {}

//vista
function cuerpo($datos, $errores, $roles, $cod, $mensajePass)
{
    echo "<div id='documento'><h2>Modificar usuario</h2>";
    mostrarFormUsuario($datos, $errores, $roles, "modificar", $_SERVER["PHP_SELF"] . "?cod=$cod");

    echo "<h3>Cambiar contraseña</h3>";
    if ($mensajePass !== "") echo "<p style='color:green'>" . uEsc($mensajePass) . "</p>";
    echo "<form method='post' action='" . uEsc($_SERVER["PHP_SELF"] . "?cod=$cod") . "'>";
    campoUsuario("Nueva contraseña", "contrasena", [], $errores, false, "password");
    campoUsuario("Confirmar contraseña", "contrasena2", [], [], false, "password");
    echo "<input type='submit' name='cambiar_pass' value='Cambiar contraseña'></form>";

    echo "<p><a href='index.php'>Volver al listado</a> | <a href='verUsuario.php?cod=$cod'>Cancelar</a></p></div>";
}