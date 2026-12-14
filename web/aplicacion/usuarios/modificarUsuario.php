<?php
include_once(dirname(__FILE__)."/../../cabecera.php");
include_once(RUTABASE."/scripts/librerias/funcionesUsuarios.php");

//controlador
$barra=[
    [
        "TEXTO"=>"inicio",
        "ENLACE"=>"/index.php"
    ],
    [
        "TEXTO"=>"index usuarios",
        "ENLACE"=>"/aplicacion/usuarios/index.php"
    ],
    [
        "TEXTO"=>"modificar usuario"
    ]
];

/* Control de acceso: usuario validado con permisos 2 y 3 */
if(!$acceso->hayUsuario())
{
    $_SESSION["request"] = $_SERVER["REQUEST_URI"];
    header("Location: /aplicacion/acceso/login.php");
    exit;
}

if(!$acceso->puedePermiso(2) || !$acceso->puedePermiso(3))
{
    paginaError("No tienes permisos para modificar usuarios");
    exit;
}

/* Conexión a la base de datos */
$bd = new mysqli($serv, $user, $pass, $basedatos);

if($bd->connect_errno)
{
    paginaError("No se ha podido establecer conexión con la base de datos");
    exit;
}

$bd->set_charset("utf8");

/* Compruebo que el usuario existe en la BD y en la ACL */
$codigo = isset($_GET["id"]) ? intval($_GET["id"]) : 0;
$usuario = obtenerUsuarioBD($bd, $codigo);

if($usuario === false)
{
    paginaError("El usuario indicado no existe");
    exit;
}

$codACL = $acl->getCodUsuario($usuario["nick"]);

if($codACL === false)
{
    paginaError("El usuario no está registrado en la ACL");
    exit;
}

/* Datos iniciales del formulario: los actuales del usuario */
$roleActual = $acl->getUsuarioRole($codACL);
$datos = $usuario;
$datos["role"] = strval($roleActual);
$roles = $acl->dameRoles();

$errores = [];
$erroresPass = [];
$mensaje = "";

/* Modificar datos del usuario */
if(isset($_POST["modificar"]))
{
    // El nick NO se recoge: no se puede cambiar
    foreach(["nombre", "nif", "direccion", "poblacion", "provincia", "cp", "fecha_nacimiento", "role"] as $campo)
    {
        if(isset($_POST[$campo]))
            if($campo === "fecha_nacimiento")
                $datos[$campo] = mb_trim(DateTime::createFromFormat("Y-m-d", $_POST[$campo])->format("d/m/Y"));
            else
                $datos[$campo] = mb_trim($_POST[$campo]);
    }

    $errores = validarDatosUsuario($datos, $acl, false);

    // La foto es opcional: si se envía una nueva sustituye a la actual
    $hayFoto = isset($_FILES["foto"]) && $_FILES["foto"]["name"] !== "";

    if($hayFoto)
    {
        $errorFoto = validarFotoUsuario($_FILES["foto"]);

        if($errorFoto !== "")
            $errores["foto"][] = $errorFoto;
    }

    if(!$errores) // no hay errores: se modifica el usuario
    {
        $fotoFinal = $usuario["foto"];
        $fotoGuardada = true;

        if($hayFoto)
        {
            $fotoFinal = nombreFotoUsuario($_FILES["foto"]);
            $fotoGuardada = move_uploaded_file($_FILES["foto"]["tmp_name"], RUTABASE."/imagenes/fotos/".$fotoFinal);
        }

        if(!$fotoGuardada)
            $errores["foto"][] = "No se ha podido guardar la foto";
        else
        {
            $cp = ($datos["cp"] !== "") ? $datos["cp"] : "00000";
            $actualizado = false;

            // 1.- Primero se actualiza la ACL (nombre y role)
            if($acl->setNombre($codACL, $datos["nombre"]) && $acl->setUsuarioRole($codACL, intval($datos["role"])))
            {
                // 2.- Después se actualiza la tabla usuarios
                $sentencia = $bd->prepare("UPDATE usuarios SET nombre = ?, nif = ?, direccion = ?, poblacion = ?, provincia = ?, ".
                                          "cp = ?, fecha_nacimiento = ?, foto = ? WHERE cod_usuario = ?");

                if($sentencia)
                {
                    $fechaFormateada = DateTime::createFromFormat("d/m/Y", $datos["fecha_nacimiento"])->format("Y-m-d"); // Formateo la fecha al formato aceptado por SQL

                    $sentencia->bind_param("ssssssssi", $datos["nombre"], $datos["nif"], $datos["direccion"], $datos["poblacion"],
                                           $datos["provincia"], $cp, $fechaFormateada, $fotoFinal, $usuario["cod_usuario"]);
                    $actualizado = $sentencia->execute();
                    $sentencia->close();
                }
            }

            if(!$actualizado)
            {
                // Algo ha fallado: dejo la ACL como estaba para que siga coherente con la tabla
                $acl->setNombre($codACL, $usuario["nombre"]);
                $acl->setUsuarioRole($codACL, $roleActual);
                $errores["general"][] = "No se ha podido modificar el usuario";
            }
            else
            {
                header("Location: /aplicacion/usuarios/verUsuario.php?id=".$usuario["cod_usuario"]);
                exit;
            }
        }
    }
}

/* Cambiar la contraseña (formulario independiente) */
if(isset($_POST["cambiarPass"]))
{
    $contrasenia = isset($_POST["contrasenia"]) ? $_POST["contrasenia"] : "";
    $confirmar = isset($_POST["confirmar"]) ? $_POST["confirmar"] : "";

    if($contrasenia === "")
        $erroresPass["contrasenia"][] = "La contraseña no puede estar vacía";
    elseif($contrasenia !== $confirmar)
        $erroresPass["confirmar"][] = "Las contraseñas no coinciden";

    if(!$erroresPass)
    {
        if($acl->setContrasenia($codACL, $contrasenia))
            $mensaje = "La contraseña se ha cambiado correctamente";
        else
            $erroresPass["general"][] = "No se ha podido cambiar la contraseña";
    }
}

//dibuja la plantilla de la vista
inicioCabecera("usuarios");
cabecera();
finCabecera();
inicioCuerpo("MODIFICAR USUARIO", $barra);
cuerpo($datos, $errores, $roles, $erroresPass, $mensaje);  //llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera() 
{
    ?>
    <!--Esto va en el head-->
    <?php
}

//vista
function cuerpo(array $datos, array $errores, array $roles, array $erroresPass, string $mensaje)
{
    echo mostrarErroresLinea("general", $errores, "div", true);

    formularioUsuario($datos, $errores, $roles, "modificar");
?>
    <hr>
    <h3>Cambiar contraseña</h3>
    <?php echo mostrarErroresLinea("general", $erroresPass, "div", true) ?>
    <?php if($mensaje !== ""): ?>
        <div><?php echo $mensaje ?></div>
    <?php endif; ?>
    <form action="" method="post">
        <label>Nueva contraseña</label>
        <input type="password" name="contrasenia">
        <?php echo mostrarErroresLinea("contrasenia", $erroresPass, "span", true) ?>
        <br>
        <label>Confirmar contraseña</label>
        <input type="password" name="confirmar">
        <?php echo mostrarErroresLinea("confirmar", $erroresPass, "span", true) ?>
        <br> <br>
        <input type="submit" name="cambiarPass" value="Cambiar contraseña" class="boton">
    </form>
    <hr>
    <a href="/aplicacion/usuarios/index.php">Volver al listado</a>
    <a href="/aplicacion/usuarios/verUsuario.php?id=<?php echo $datos["cod_usuario"] ?>">Cancelar</a>
<?php
}
