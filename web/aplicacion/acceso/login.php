<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");
//controlador

$barra=[
     [
       "TEXTO"=> "inicio",
       "LINK" =>"/index.php",
     ],
       [ 
       "TEXTO"=> "Login"   
     ],  
];


if ($acceso->hayUsuario()) {
    header("Location: ../personalizar/index.php");
    exit;
}

$nick = "";
$error = "";

if (isset($_POST["entrar"])) {
    $nick = (isset($_POST["nick"]) && is_string($_POST["nick"])) ? trim($_POST["nick"]) : "";
    $pass = (isset($_POST["contrasena"]) && is_string($_POST["contrasena"])) ? $_POST["contrasena"] : "";

    if ($nick === "" || $pass === "") {
        $error = "Debe indicar nick y contraseña";
    } elseif (!$acl->esValido($nick, $pass)) {
        $error = "Nick o contraseña incorrectos";   // mensaje único: no se revela cuál falla
    } else {
        $cod = $acl->getCodUsuario($nick);
        session_regenerate_id(true);                // evita fijación de sesión
        $acceso->registrarUsuario(
            mb_strtolower($nick),
            $acl->getNombre($cod),
            $acl->getPermisos($cod)
        );
        header("Location: ../personalizar/index.php");
        exit;
    }
}


//dibuja la plantilla de la vista
inicioCabecera("Login");
cabecera();
finCabecera();
inicioCuerpo("Login", $barra);
cuerpo($nick, $error); //llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() {
}
//vista
function cuerpo($nick, $error)
{
?>

    <br>
    <br>
    <a href="../personalizar/personalizar.php" class="mi-boton">Personalizar fondo</a>
    <a href="../texto/verTextos.php" class="mi-boton">Pagina con textos</a>
    <div id="documento">
        <h2>Acceso</h2>
        <form method="post" action="<?= $_SERVER["PHP_SELF"] ?>">
            <label for="">Nick:</label>
            <input type="text" name="nick" value="<?= $nick ?>">
            <br>
            <label for="">Contraseña:</label>
            <input type="password" name="contrasena">
            <?php
            if($error!=="")
                ?><p style="color:#b00020"><?= $error ?></p>
            
            
            <input type="submit" value="Entrar" name="entrar">
        </form>
    </div>

<?php
}
