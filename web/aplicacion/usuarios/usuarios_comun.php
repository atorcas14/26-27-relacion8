<?php
// Funciones comunes del CRUD de usuarios (validación, foto, formulario, control de acceso)
include_once(dirname(__FILE__) . "/../../scripts/librerias/val_normal.php");

function uEsc($t): string { return htmlspecialchars((string)$t); }

function uPost(string $c): string
{
    return (isset($_POST[$c]) && is_string($_POST[$c])) ? $_POST[$c] : "";
}

function uError(string $mensaje): void
{
    if (function_exists('paginaError')) {
        paginaError($mensaje);   // ajusta si la firma de tu paginaError es distinta
    } else {
        echo "<h2>Error</h2><p>" . uEsc($mensaje) . "</p>";
    }
    exit;
}

// Debe estar validado y tener todos los permisos indicados
function exigirPermisos(Acceso $acceso, array $permisos): void
{
    if (!$acceso->hayUsuario()) {
        header("Location: /aplicacion/acceso/login.php");
        exit;
    }
    foreach ($permisos as $p) {
        if (!$acceso->puedePermiso($p)) {
            uError("No tiene permiso para acceder a esta página");
        }
    }
}

// Lee ?cod= y comprueba que existe. Devuelve [cod, fila]
function usuarioDeGet(): array
{
    $cod = $_GET["cod"] ?? "";
    $fila = (is_string($cod) && ctype_digit($cod)) ? UsuariosBD::obtener((int)$cod) : null;
    if ($fila === null) {
        uError("El usuario indicado no existe");
    }
    return [(int)$cod, $fila];
}

function datosVacios(): array
{
    return ["nick" => "", "nombre" => "", "nif" => "", "direccion" => "", "poblacion" => "",
            "provincia" => "", "cp" => "00000", "fecha" => "", "role" => "", "foto" => "", "borrado" => 0];
}

function fechaABD(string $f): ?string   // dd/mm/aaaa -> aaaa-mm-dd
{
    $o = DateTime::createFromFormat('!d/m/Y', $f);
    return $o ? $o->format("Y-m-d") : null;
}

function fechaDeBD(?string $f): string  // aaaa-mm-dd -> dd/mm/aaaa
{
    return $f ? date("d/m/Y", strtotime($f)) : "";
}

// Valida el formulario. Devuelve [datos, errores]
function recogerUsuario(bool $nuevo, array $roles, ACLBase $acl, array $actual = []): array
{
    $d = datosVacios();
    $e = [];

    if ($nuevo) {
        $d["nick"] = mb_strtolower(trim(uPost("nick")));
        $t = $d["nick"];
        if (!\VALNORMAL\validaExpresion($t, '/^[a-z0-9_]{3,50}$/', "")) {
            $e["nick"][] = "Nick de 3 a 50 caracteres: letras, números o _";
        } elseif ($acl->existeUsuario($d["nick"])) {
            $e["nick"][] = "Ese nick ya existe";
        }
    } else {
        $d["nick"] = $actual["nick"];   // no se puede cambiar: se ignora lo enviado
    }

    $d["nombre"] = trim(uPost("nombre"));
    $t = $d["nombre"];
    if ($t === "") $e["nombre"][] = "El nombre es obligatorio";
    elseif (!\VALNORMAL\validaCadena($t, 50, "")) $e["nombre"][] = "Máximo 50 caracteres";

    $d["nif"] = strtoupper(trim(uPost("nif")));
    $t = $d["nif"];
    if ($t !== "" && !\VALNORMAL\validaExpresion($t, '/^([0-9]{8}|[XYZ][0-9]{7})[A-Z]$/', "")) {
        $e["nif"][] = "NIF no válido";
    }

    foreach (["direccion" => 50, "poblacion" => 30, "provincia" => 30] as $c => $max) {
        $d[$c] = trim(uPost($c));
        $t = $d[$c];
        if (!\VALNORMAL\validaCadena($t, $max, "")) $e[$c][] = "Máximo $max caracteres";
    }

    $d["cp"] = trim(uPost("cp"));
    $t = $d["cp"];
    if ($t === "") $d["cp"] = "00000";
    elseif (!\VALNORMAL\validaExpresion($t, '/^[0-9]{5}$/', "")) $e["cp"][] = "El CP son 5 cifras";

    $d["fecha"] = trim(uPost("fecha"));
    if ($d["fecha"] !== "") {
        $t = $d["fecha"];
        if (!\VALNORMAL\validaFecha($t, "")) {
            $e["fecha"][] = "Fecha no válida (dd/mm/aaaa)";
        } else {
            $d["fecha"] = $t;   // saneada: dd/mm/aaaa
            if (fechaABD($t) > date("Y-m-d")) $e["fecha"][] = "La fecha no puede ser futura";
        }
    }

    $d["role"] = uPost("role");
    if (!\VALNORMAL\validaRango($d["role"], $roles, 2)) $e["role"][] = "Seleccione un role válido";

    if ($nuevo) {
        $p1 = uPost("contrasena");
        if (strlen($p1) < 6 || strlen($p1) > 50) $e["contrasena"][] = "Entre 6 y 50 caracteres";
        elseif ($p1 !== uPost("contrasena2")) $e["contrasena"][] = "Las contraseñas no coinciden";
    }
    return [$d, $e];
}

// Valida y guarda la foto. Devuelve el nombre guardado, "" si no hay foto, o null si hay error
function procesarFoto(?string &$error): ?string
{
    $f = $_FILES["foto"] ?? null;
    if ($f === null || $f["error"] === UPLOAD_ERR_NO_FILE) return "";
    if ($f["error"] !== UPLOAD_ERR_OK) { $error = "Error al subir la foto"; return null; }
    if ($f["size"] > 2000000) { $error = "La foto no puede superar 2 MB"; return null; }

    $info = @getimagesize($f["tmp_name"]);
    $tipos = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_GIF => "gif", IMAGETYPE_WEBP => "webp"];
    if ($info === false || !isset($tipos[$info[2]])) { $error = "El fichero no es una imagen válida"; return null; }

    $ext = $tipos[$info[2]];
    $nombre = bin2hex(random_bytes(10)) . "." . $ext;   // 20 caracteres aleatorios + extensión

    $carpeta = dirname(__FILE__) . "/../../imagenes/fotos/";
    if (!is_dir($carpeta) && !mkdir($carpeta, 0775, true)) { $error = "No se pudo crear la carpeta de fotos"; return null; }
    if (!move_uploaded_file($f["tmp_name"], $carpeta . $nombre)) { $error = "No se pudo guardar la foto"; return null; }
    return $nombre;
}

function erroresUsuario(array $e, string $c): void
{
    foreach ($e[$c] ?? [] as $m) {
        echo "<span style='color:#b00020'>" . uEsc($m) . "</span><br>";
    }
}

function campoUsuario(string $et, string $c, array $d, array $e, bool $ro, string $tipo = "text"): void
{
    $valor = $tipo === "password" ? "" : uEsc($d[$c] ?? "");
    echo "<p><label>" . uEsc($et) . ": <input type='$tipo' name='$c' value='$valor'" . ($ro ? " readonly" : "") . "></label><br>";
    erroresUsuario($e, $c);
    echo "</p>";
}

// modo: "nuevo", "modificar" o "ver"
function mostrarFormUsuario(array $d, array $e, array $roles, string $modo, string $action = ""): void
{
    $ver = ($modo === "ver");
    if (!$ver) echo "<form method='post' enctype='multipart/form-data' action='" . uEsc($action) . "'>";

    campoUsuario("Nick", "nick", $d, $e, $modo !== "nuevo");
    campoUsuario("Nombre", "nombre", $d, $e, $ver);
    campoUsuario("NIF", "nif", $d, $e, $ver);
    campoUsuario("Dirección", "direccion", $d, $e, $ver);
    campoUsuario("Población", "poblacion", $d, $e, $ver);
    campoUsuario("Provincia", "provincia", $d, $e, $ver);
    campoUsuario("CP", "cp", $d, $e, $ver);
    campoUsuario("Fecha de nacimiento (dd/mm/aaaa)", "fecha", $d, $e, $ver);

    echo "<p><label>Role: <select name='role'" . ($ver ? " disabled" : "") . ">";
    echo "<option value=''>-- elige --</option>";
    foreach ($roles as $cod => $nombre) {
        $sel = ((string)$d["role"] === (string)$cod) ? " selected" : "";
        echo "<option value='$cod'$sel>" . uEsc($nombre) . "</option>";
    }
    echo "</select></label><br>";
    erroresUsuario($e, "role");
    echo "</p>";

    if ($modo === "nuevo") {
        campoUsuario("Contraseña", "contrasena", $d, $e, false, "password");
        campoUsuario("Confirmar contraseña", "contrasena2", $d, $e, false, "password");
    }

    $foto = ($d["foto"] ?? "") !== "" ? $d["foto"] : "defecto.png";
    echo "<p>Foto:<br><img src='/imagenes/fotos/" . uEsc($foto) . "' alt='Foto' width='100'><br>";
    if (!$ver) {
        echo "<input type='file' name='foto' accept='image/*'><br>";
        erroresUsuario($e, "foto");
    }
    echo "</p>";

    if (!$ver) {
        echo "<p><input type='submit' name='guardar' value='Guardar'></p></form>";
    }
}