<?php
// Acceso a la tabla usuarios (independiente de la ACL)
final class UsuariosBD
{
    const ORDENES = ["nick", "nombre", "provincia", "fecha_nacimiento", "borrado"];

    private static function conectar(): mysqli
    {
        static $con = null;
        if ($con === null) {
            include(dirname(__FILE__) . "/../../aplicacion/config/acceso_bd.php"); // define $servidor, $usuario, $contrasena, $baseDatos
            mysqli_report(MYSQLI_REPORT_OFF);
            $con = new mysqli($servidor, $usuario, $contrasena, $baseDatos);
            if ($con->connect_errno) {
                $con = null;
                throw new Exception("No se pudo conectar con la base de datos");
            }
            $con->set_charset("utf8mb4");
        }
        return $con;
    }

    private static function prep(string $sql): mysqli_stmt
    {
        $st = self::conectar()->prepare($sql);
        if ($st === false) {
            throw new Exception("Error preparando la consulta");
        }
        return $st;
    }

    public function __set(string $n, mixed $v): void { throw new Error("Sin propiedades dinámicas: $n"); }
    public function __get(string $n): mixed { throw new Error("Propiedad inexistente: $n"); }

    public static function listar(array $f, string $orden, bool $asc): array
    {
        $sql = "SELECT cod_usuario, nick, nombre, nif, direccion, poblacion, provincia, cp, fecha_nacimiento, borrado, foto FROM usuarios";
        $w = []; $t = ""; $p = [];
        if ($f["nick"] !== "")      { $w[] = "nick LIKE ?";      $t .= "s"; $p[] = "%" . $f["nick"] . "%"; }
        if ($f["provincia"] !== "") { $w[] = "provincia LIKE ?"; $t .= "s"; $p[] = "%" . $f["provincia"] . "%"; }
        if ($f["borrado"] === "0" || $f["borrado"] === "1") { $w[] = "borrado = ?"; $t .= "i"; $p[] = (int)$f["borrado"]; }
        if ($w) $sql .= " WHERE " . implode(" AND ", $w);
        if (!in_array($orden, self::ORDENES, true)) $orden = "nick";   // lista blanca
        $sql .= " ORDER BY $orden " . ($asc ? "ASC" : "DESC");

        $st = self::prep($sql);
        if ($p) $st->bind_param($t, ...$p);
        $st->execute();
        return $st->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public static function obtener(int $cod): ?array
    {
        $st = self::prep("SELECT * FROM usuarios WHERE cod_usuario = ?");
        $st->bind_param("i", $cod);
        $st->execute();
        return $st->get_result()->fetch_assoc() ?: null;
    }

    // Devuelve el código generado o false
    public static function insertar(array $d): int|false
    {
        $st = self::prep(
            "INSERT INTO usuarios (nick, nombre, nif, direccion, poblacion, provincia, cp, fecha_nacimiento, foto)
             VALUES (?,?,?,?,?,?,?,?,?)");
        $st->bind_param("sssssssss", $d["nick"], $d["nombre"], $d["nif"], $d["direccion"],
            $d["poblacion"], $d["provincia"], $d["cp"], $d["fecha_bd"], $d["foto"]);
        return $st->execute() ? (int)self::conectar()->insert_id : false;
    }

    // El nick no se incluye nunca: no se puede cambiar
    public static function modificar(int $cod, array $d): bool
    {
        $st = self::prep(
            "UPDATE usuarios SET nombre=?, nif=?, direccion=?, poblacion=?, provincia=?, cp=?, fecha_nacimiento=?, foto=?
             WHERE cod_usuario=?");
        $st->bind_param("ssssssssi", $d["nombre"], $d["nif"], $d["direccion"], $d["poblacion"],
            $d["provincia"], $d["cp"], $d["fecha_bd"], $d["foto"], $cod);
        return $st->execute();
    }

    // Borrado lógico, nunca físico
    public static function borrar(int $cod): bool
    {
        $st = self::prep("UPDATE usuarios SET borrado = 1 WHERE cod_usuario = ?");
        $st->bind_param("i", $cod);
        return $st->execute();
    }
}