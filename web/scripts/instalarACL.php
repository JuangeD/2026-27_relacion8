<?php
include_once(dirname(__FILE__) . "/../cabecera.php");

header("Content-Type: text/plain; charset=utf-8");

/* Roles iniciales: normales (permiso 1) y administradores (permisos 1, 2 y 3) */
$roles = [
    "normales"        => [1=>true],
    "administradores" => [1=>true, 2=>true, 3=>true]
];

foreach($roles as $nombre => $permisos)
{
    echo "Role $nombre: ". ($acl->anadirRole($nombre, $permisos) ? "creado" : "no creado (ya existe o hay un error)") . PHP_EOL;
}

/* Usuarios iniciales: nombre, nick, contraseña, role */
$usuarios = [
    ["Es usuario alumno",   "alumno",   "alum",     "normales"],
    ["Es usuario profesor", "profesor", "profe",    "administradores"],
    ["Vicente Tejero",      "vicente",  "profesor", "administradores"],
    ["Juange",              "juange",   "juange",   "administradores"]
];

foreach($usuarios as $usuario)
{
    $creado = $acl->anadirUsuario($usuario[0], $usuario[1], $usuario[2], $acl->getCodRole($usuario[3]));

    echo "Usuario $usuario[1]: ". ($creado ? "creado" : "no creado (ya existe o hay un error)") . PHP_EOL;
}
