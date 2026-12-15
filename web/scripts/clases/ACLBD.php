<?php
class ACLBD extends ACLBase
{
    private mysqli $_sqli;
    private bool $_hayConeccion = false;

    public function __construct(string $servidor, string $usuario, string $contra, string $bd)
    {
        mysqli_report(MYSQLI_REPORT_OFF);   // los errores no lanzan excepciones: los métodos devuelven false
        $this->_sqli = new mysqli($servidor, $usuario, $contra, $bd);
        $this->_hayConeccion = ($this->_sqli->connect_errno === 0);
        if ($this->_hayConeccion) {
            $this->_sqli->set_charset("utf8mb4");
        }
    }

    public function __set(string $nombre, mixed $valor): void
    {
        throw new Error("No se pueden crear propiedades dinámicas: $nombre");
    }

    public function __get(string $nombre): mixed
    {
        throw new Error("Propiedad inaccesible o inexistente: $nombre");
    }

    private function fila(string $sql): ?array
    {
        $r = $this->_sqli->query($sql);
        if (!$r instanceof mysqli_result) return null;
        return $r->fetch_assoc() ?: null;
    }

    private function ejecutar(string $sql): bool
    {
        return $this->_sqli->query($sql) === true;
    }

    // ---------------- ROLES ----------------
    public function anadirRole(string $nombre, array $permisos = []): bool
    {
        if (!$this->_hayConeccion) return false;
        $nombre = mb_substr(mb_strtolower($nombre), 0, 30);
        if ($this->getCodRole($nombre) !== false) return false;

        $p = [];
        for ($i = 1; $i <= 10; $i++) {
            $p[$i] = (isset($permisos[$i]) && $permisos[$i]) ? 1 : 0;
        }
        $nombre = $this->_sqli->escape_string($nombre);
        return $this->ejecutar(
            "INSERT INTO acl_roles (nombre, perm1, perm2, perm3, perm4, perm5, perm6, perm7, perm8, perm9, perm10) "
            . "VALUES ('$nombre', {$p[1]}, {$p[2]}, {$p[3]}, {$p[4]}, {$p[5]}, {$p[6]}, {$p[7]}, {$p[8]}, {$p[9]}, {$p[10]})"
        );
    }

    public function getCodRole(string $nombre): int|false
    {
        if (!$this->_hayConeccion) return false;
        $nombre = $this->_sqli->escape_string(mb_substr(mb_strtolower($nombre), 0, 30));
        $f = $this->fila("SELECT cod_acl_role FROM acl_roles WHERE nombre = '$nombre'");
        return $f === null ? false : (int)$f["cod_acl_role"];
    }

    public function existeRole(int $codRole): bool
    {
        if (!$this->_hayConeccion) return false;
        return $this->fila("SELECT cod_acl_role FROM acl_roles WHERE cod_acl_role = $codRole") !== null;
    }

    public function getPermisosRole(int $codRole): array|false
    {
        if (!$this->_hayConeccion) return false;
        $f = $this->fila("SELECT perm1, perm2, perm3, perm4, perm5, perm6, perm7, perm8, perm9, perm10 "
            . "FROM acl_roles WHERE cod_acl_role = $codRole");
        if ($f === null) return false;
        $perm = [];
        for ($i = 1; $i <= 10; $i++) {
            $perm[$i] = (bool)$f["perm$i"];
        }
        return $perm;
    }

    public function getPermisoRole(int $codRole, int $numero): bool
    {
        $perm = $this->getPermisosRole($codRole);
        if ($perm === false || $numero < 1 || $numero > 10) return false;
        return $perm[$numero];
    }

    // ---------------- USUARIOS ----------------
    public function anadirUsuario(string $nombre, string $nick, string $contrasena, int $codRole): bool
    {
        if (!$this->_hayConeccion) return false;
        if (!$this->existeRole($codRole)) return false;
        $nick = mb_strtolower($nick);
        if ($this->existeUsuario($nick)) return false;

        $nombre = $this->_sqli->escape_string(mb_substr($nombre, 0, 50));
        $nick = $this->_sqli->escape_string(mb_substr($nick, 0, 50));
        $hash = password_hash($contrasena, PASSWORD_BCRYPT);

        return $this->ejecutar(
            "INSERT INTO acl_usuarios (nick, nombre, contrasenia, cod_acl_role, borrado) "
            . "VALUES ('$nick', '$nombre', '$hash', $codRole, 0)"
        );
    }

    public function getCodUsuario(string $nick): int|false
    {
        if (!$this->_hayConeccion) return false;
        $nick = $this->_sqli->escape_string(mb_substr(mb_strtolower($nick), 0, 50));
        $f = $this->fila("SELECT cod_acl_usuario FROM acl_usuarios WHERE nick = '$nick'");
        return $f === null ? false : (int)$f["cod_acl_usuario"];
    }

    public function existeCodUsuario(int $codUsuario): bool
    {
        if (!$this->_hayConeccion) return false;
        return $this->fila("SELECT cod_acl_usuario FROM acl_usuarios WHERE cod_acl_usuario = $codUsuario") !== null;
    }

    public function existeUsuario(string $nick): bool
    {
        return $this->getCodUsuario($nick) !== false;
    }

    public function esValido(string $nick, string $contrasena): bool
    {
        if (!$this->_hayConeccion) return false;
        $nick = $this->_sqli->escape_string(mb_substr(mb_strtolower($nick), 0, 50));
        $f = $this->fila("SELECT contrasenia, borrado FROM acl_usuarios WHERE nick = '$nick'");
        if ($f === null) return false;
        if ((bool)$f["borrado"]) return false;   // borrado lógico: no puede entrar
        return password_verify($contrasena, $f["contrasenia"]);
    }

    public function getPermiso(int $codUsuario, int $numero): bool
    {
        $perm = $this->getPermisos($codUsuario);
        if ($perm === false || $numero < 1 || $numero > 10) return false;
        return $perm[$numero];
    }

    public function getPermisos(int $codUsuario): array|false
    {
        $role = $this->getUsuarioRole($codUsuario);
        if ($role === false) return false;
        return $this->getPermisosRole($role);
    }

    public function getNombre(int $codUsuario): string|false
    {
        if (!$this->_hayConeccion) return false;
        $f = $this->fila("SELECT nombre FROM acl_usuarios WHERE cod_acl_usuario = $codUsuario");
        return $f === null ? false : $f["nombre"];
    }

    // true si el usuario existe y está borrado
    public function getBorrado(int $codUsuario): bool
    {
        if (!$this->_hayConeccion) return false;
        $f = $this->fila("SELECT borrado FROM acl_usuarios WHERE cod_acl_usuario = $codUsuario");
        return $f === null ? false : (bool)$f["borrado"];
    }

    public function getUsuarioRole(int $codUsuario): int|false
    {
        if (!$this->_hayConeccion) return false;
        $f = $this->fila("SELECT cod_acl_role FROM acl_usuarios WHERE cod_acl_usuario = $codUsuario");
        return $f === null ? false : (int)$f["cod_acl_role"];
    }

    public function setNombre(int $codUsuario, string $nombre): bool
    {
        if (!$this->_hayConeccion || !$this->existeCodUsuario($codUsuario)) return false;
        $nombre = $this->_sqli->escape_string(mb_substr($nombre, 0, 50));
        return $this->ejecutar("UPDATE acl_usuarios SET nombre = '$nombre' WHERE cod_acl_usuario = $codUsuario");
    }

    public function setContrasenia(int $codUsuario, string $contrasenia): bool
    {
        if (!$this->_hayConeccion || !$this->existeCodUsuario($codUsuario)) return false;
        $hash = password_hash($contrasenia, PASSWORD_BCRYPT);
        return $this->ejecutar("UPDATE acl_usuarios SET contrasenia = '$hash' WHERE cod_acl_usuario = $codUsuario");
    }

    public function setBorrado(int $codUsuario, bool $borrado): bool
    {
        if (!$this->_hayConeccion || !$this->existeCodUsuario($codUsuario)) return false;
        $b = $borrado ? 1 : 0;
        return $this->ejecutar("UPDATE acl_usuarios SET borrado = $b WHERE cod_acl_usuario = $codUsuario");
    }

    public function setUsuarioRole(int $codUsuario, int $role): bool
    {
        if (!$this->_hayConeccion) return false;
        if (!$this->existeCodUsuario($codUsuario) || !$this->existeRole($role)) return false;
        return $this->ejecutar("UPDATE acl_usuarios SET cod_acl_role = $role WHERE cod_acl_usuario = $codUsuario");
    }

    public function dameUsuarios(): array
    {
        $res = [];
        if (!$this->_hayConeccion) return $res;
        $r = $this->_sqli->query("SELECT cod_acl_usuario, nick FROM acl_usuarios ORDER BY cod_acl_usuario");
        if ($r instanceof mysqli_result) {
            while ($f = $r->fetch_assoc()) {
                $res[(int)$f["cod_acl_usuario"]] = $f["nick"];
            }
        }
        return $res;
    }

    public function dameRoles(): array
    {
        $res = [];
        if (!$this->_hayConeccion) return $res;
        $r = $this->_sqli->query("SELECT cod_acl_role, nombre FROM acl_roles ORDER BY cod_acl_role");
        if ($r instanceof mysqli_result) {
            while ($f = $r->fetch_assoc()) {
                $res[(int)$f["cod_acl_role"]] = $f["nombre"];
            }
        }
        return $res;
    }
}