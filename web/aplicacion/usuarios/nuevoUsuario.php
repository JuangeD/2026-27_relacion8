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
        "TEXTO"=>"añadir usuario"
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
    paginaError("No tienes permisos para añadir usuarios");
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

/* Datos del formulario */
$datos = [
    "nick"             => "",
    "nombre"           => "",
    "nif"              => "",
    "direccion"        => "",
    "poblacion"        => "",
    "provincia"        => "",
    "cp"               => "",
    "fecha_nacimiento" => "",
    "foto"             => "",
    "role"             => "",
    "contrasenia"      => "",
    "confirmar"        => ""
];
$errores = [];
$roles = $acl->dameRoles();

if(isset($_POST["anadir"]))
{
    // Recojo los datos (las contraseñas no se recortan)
    foreach($datos as $campo => $valor)
    {
        if(isset($_POST[$campo]))
        {
            if($campo === "contrasenia" || $campo === "confirmar")
                $datos[$campo] = $_POST[$campo];
            else
                $datos[$campo] = mb_trim($_POST[$campo]);
        }
    }

    // El nick se guarda siempre en minúscula para que coincida con el de la ACL
    $datos["nick"] = mb_strtolower($datos["nick"]);

    $errores = validarDatosUsuario($datos, $acl, true);

    // La foto es opcional, pero si se envía debe ser válida
    $hayFoto = isset($_FILES["foto"]) && $_FILES["foto"]["name"] !== "";

    if($hayFoto)
    {
        $errorFoto = validarFotoUsuario($_FILES["foto"]);

        if($errorFoto !== "")
            $errores["foto"][] = $errorFoto;
    }

    if(!$errores) // no hay errores: se crea el usuario
    {
        $nombreFoto = "";
        $fotoGuardada = true;

        // Subo la foto a /imagenes/fotos con un nombre aleatorio
        if($hayFoto)
        {
            $nombreFoto = nombreFotoUsuario($_FILES["foto"]);
            $fotoGuardada = move_uploaded_file($_FILES["foto"]["tmp_name"], RUTABASE."/imagenes/fotos/".$nombreFoto);
        }

        if(!$fotoGuardada)
            $errores["foto"][] = "No se ha podido guardar la foto";
        else
        {
            $cp = ($datos["cp"] !== "") ? $datos["cp"] : "00000";
            $creado = false;
            $codigo = 0;
            $errnoInsert = 0;

            // 1.- Primero se inserta en la tabla usuarios
            $sentencia = $bd->prepare("INSERT INTO usuarios (nick, nombre, nif, direccion, poblacion, provincia, cp, fecha_nacimiento, borrado, foto) ".
                                      "VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?)");

            if($sentencia)
            {
                $fechaFormateada = DateTime::createFromFormat("d/m/Y", $datos["fecha_nacimiento"])->format("Y-m-d"); // Formateo la fecha al formato aceptado por SQL
                
                $sentencia->bind_param("sssssssss", $datos["nick"], $datos["nombre"], $datos["nif"], $datos["direccion"],
                                       $datos["poblacion"], $datos["provincia"], $cp, $fechaFormateada, $nombreFoto);
                $creado = $sentencia->execute();
                $errnoInsert = $sentencia->errno;
                $codigo = $bd->insert_id;
                $sentencia->close();
            }

            if(!$creado)
            {
                // 1062 = clave duplicada (el nick ya existe en la tabla)
                if($errnoInsert == 1062)
                    $errores["nick"][] = "Ya existe un usuario con ese nick";
                else
                    $errores["general"][] = "No se ha podido crear el usuario";
            }
            // 2.- Después se crea en la ACL (el nick y el role ya se habían validado)
            elseif(!$acl->anadirUsuario($datos["nombre"], $datos["nick"], $datos["contrasenia"], intval($datos["role"])))
            {
                // Si la ACL falla, dejo el usuario recién creado marcado como borrado (borrado lógico)
                $bd->query("UPDATE usuarios SET borrado = 1 WHERE cod_usuario = $codigo");
                $errores["general"][] = "No se ha podido crear el usuario en la ACL";
            }
            else
            {
                header("Location: /aplicacion/usuarios/verUsuario.php?id=$codigo");
                exit;
            }
        }
    }
}

//dibuja la plantilla de la vista
inicioCabecera("usuarios");
cabecera();
finCabecera();
inicioCuerpo("AÑADIR USUARIO", $barra);
cuerpo($datos, $errores, $roles);  //llamo a la vista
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
function cuerpo(array $datos, array $errores, array $roles)
{
    echo mostrarErroresLinea("general", $errores, "div", true);

    formularioUsuario($datos, $errores, $roles, "nuevo");
?>
    <br>
    <a href="/aplicacion/usuarios/index.php">Cancelar</a>
<?php
}
