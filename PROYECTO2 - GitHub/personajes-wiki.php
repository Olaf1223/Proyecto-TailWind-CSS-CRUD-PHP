<?php 
session_start();

// Si NO hay sesión iniciada, manda al login
if (!isset($_SESSION["usuario"])) {
    header("Location: login.php");
    exit();
}
?>

<?php
// =============================================
// ARCHIVO: personajes-wiki.php
// =============================================


// =============================================
// CONFIGURACIÓN DE BASE DE DATOS
// =============================================
$servidor = "localhost";
$usuario = "root";
$clave = "";
$base = "personajes_db";

$conexion = mysqli_connect($servidor, $usuario, $clave, $base);
if(!$conexion){
    die("Error al conectar con la base de datos: " . mysqli_connect_error());
}

// Carpeta donde se guardarán las imágenes
$carpeta_imagenes = "imagenes/";

// Variables de apoyo
$personaje_buscado = null;
$personaje_editar = null;
$personaje_eliminar = null;
$seccion_activa = ""; 

// =============================================
// GESTIÓN DE MENSAJES DE ESTADO (TOAST)
// =============================================

// Leer mensaje de la sesión si existe
$tipo_mensaje = $_SESSION['tipo_mensaje'] ?? "";
$texto_mensaje = $_SESSION['texto_mensaje'] ?? "";

// Leer sección activa y ID temporal de la sesión
$seccion_activa_sesion = $_SESSION['seccion_activa'] ?? "";
$id_temporal = $_SESSION['id_temporal'] ?? null; 

// Limpiar todas las variables de sesión usadas para los mensajes
unset($_SESSION['tipo_mensaje']);
unset($_SESSION['texto_mensaje']);
unset($_SESSION['seccion_activa']);
unset($_SESSION['id_temporal']);


// Función para guardar el estado en sesión y redirigir (PRG)
function generar_estado($tipo = '', $texto = '', $seccion_destino = 'seccion_lista', $id_temp = null){
    if (!empty($tipo)) {
        $_SESSION['tipo_mensaje'] = $tipo;
        $_SESSION['texto_mensaje'] = $texto;
    }
    $_SESSION['seccion_activa'] = $seccion_destino; 
    $_SESSION['id_temporal'] = $id_temp;

    header("Location: personajes-wiki.php");
    exit(); // ESENCIAL para la redirección
}

// =============================================
// FUNCIÓN PARA SUBIR IMAGEN
// =============================================
function subir_imagen($archivo){
    global $carpeta_imagenes;

    if ($archivo["error"] === 4) return "";
    $ruta_temporal = $archivo["tmp_name"];
    $nombre_original = basename($archivo["name"]);
    $extension = strtolower(pathinfo($nombre_original, PATHINFO_EXTENSION));
    $permitidas = ["jpg", "jpeg", "png", "gif", "webp"];
    if (!in_array($extension, $permitidas)) return "";
    $nuevo_nombre = time() . "_" . rand(1000, 9999) . "." . $extension;
    move_uploaded_file($ruta_temporal, $carpeta_imagenes . $nuevo_nombre);
    return $carpeta_imagenes . $nuevo_nombre;
}

// =============================================
// LÓGICA CRUD
// =============================================

// CREAR
if(isset($_POST['crear_personaje'])){
    $nombre = $_POST['nombre'];
    $descripcion = $_POST['descripcion'];
    
    // Sanitización
    $nombre = mysqli_real_escape_string($conexion, $nombre);
    $descripcion = mysqli_real_escape_string($conexion, $descripcion);

    $ruta_imagen = subir_imagen($_FILES['imagen']);
    $sql = "INSERT INTO personajes(nombre, descripcion, imagen) VALUES ('$nombre', '$descripcion', '$ruta_imagen')";

    if($conexion->query($sql)===TRUE){
        // Redirige de vuelta a 'seccion_crear' con mensaje de éxito
        generar_estado('exito', "Personaje '$nombre' creado correctamente.", 'seccion_crear'); 
    } else {
        generar_estado('error', "Error al crear: ".$conexion->error, 'seccion_crear');
    }
}

// BUSCAR
if(isset($_POST['buscar_personaje'])){
    $id = $_POST['id_personaje'];
    $id = mysqli_real_escape_string($conexion, $id);
    $resultado = $conexion->query("SELECT * FROM personajes WHERE id='$id'");
    
    if($resultado->num_rows > 0){
        // ÉXITO: Redirigir para limpiar el POST y cargar el resultado
        generar_estado('', '', 'seccion_buscar', $id); 
    } else {
        // FALLO: Redirigir con mensaje
        generar_estado('aviso', "No se encontró el personaje con ID: $id.", 'seccion_buscar');
    }
}

// BUSCAR PARA EDITAR
if(isset($_POST['buscar_editar'])){
    $id = $_POST['id_personaje'];
    $id = mysqli_real_escape_string($conexion, $id);
    $resultado = $conexion->query("SELECT * FROM personajes WHERE id='$id'");
    
    if($resultado->num_rows > 0){
        // ÉXITO: Redirigir para cargar el formulario de edición
        generar_estado('', '', 'seccion_actualizar', $id);
    } else {
        // FALLO: Redirigir con mensaje
        generar_estado('aviso', "No se encontró el personaje para editar con ID: $id.", 'seccion_actualizar');
    }
}

// ACTUALIZAR
if(isset($_POST['actualizar_personaje'])){
    $id = $_POST['id'];
    $nombre = $_POST['nombre'];
    $descripcion = $_POST['descripcion'];
    
    // Sanitización
    $id = mysqli_real_escape_string($conexion, $id);
    $nombre = mysqli_real_escape_string($conexion, $nombre);
    $descripcion = mysqli_real_escape_string($conexion, $descripcion);
    
    $nueva_imagen = subir_imagen($_FILES['imagen']);

    if($nueva_imagen != ""){
        $resultado_old = $conexion->query("SELECT imagen FROM personajes WHERE id='$id'");
        $old_img = $resultado_old->fetch_assoc()['imagen'];
        if (!empty($old_img) && file_exists($old_img)) { unlink($old_img); }
        $sql = "UPDATE personajes SET nombre='$nombre', descripcion='$descripcion', imagen='$nueva_imagen' WHERE id='$id'";
    } else {
        $sql = "UPDATE personajes SET nombre='$nombre', descripcion='$descripcion' WHERE id='$id'";
    }

    if($conexion->query($sql)===TRUE){
        generar_estado('exito', "Personaje '$nombre' actualizado correctamente.", 'seccion_actualizar');
    } else {
        generar_estado('error', "Error al actualizar.", 'seccion_actualizar');
    }
}

// BUSCAR PARA ELIMINAR
if(isset($_POST['buscar_eliminar'])){
    $id = $_POST['id_personaje'];
    $id = mysqli_real_escape_string($conexion, $id);
    $resultado = $conexion->query("SELECT * FROM personajes WHERE id='$id'");

    if($resultado->num_rows > 0){
          // ÉXITO: Redirigir para cargar la confirmación de eliminación
        generar_estado('', '', 'seccion_eliminar', $id); 
    } else {
        // FALLO: Redirigir con mensaje
        generar_estado('aviso', "No se encontró el personaje para eliminar con ID: $id.", 'seccion_eliminar');
    }
}

// ELIMINAR
if(isset($_POST['eliminar_personaje'])){
    $id = $_POST['id'];
    $id = mysqli_real_escape_string($conexion, $id);

    $resultado_img = $conexion->query("SELECT imagen FROM personajes WHERE id='$id'");
    $imagen_a_eliminar = $resultado_img->fetch_assoc()['imagen'] ?? null;

    $conexion->query("DELETE FROM personajes WHERE id='$id'");

    if($conexion->affected_rows > 0){
        if (!empty($imagen_a_eliminar) && file_exists($imagen_a_eliminar)) { unlink($imagen_a_eliminar); }
        generar_estado('exito', "Personaje eliminado correctamente.", 'seccion_eliminar');
    } else {
        generar_estado('error', "Ocurrió un error al intentar eliminar (El personaje ya no existe).", 'seccion_eliminar');
    }
}


// =============================================
// LÓGICA DE PRECARGA DE DATOS DESPUÉS DE REDIRECCIÓN (GET)
// =============================================
if (!empty($seccion_activa_sesion)) {
    $seccion_activa = $seccion_activa_sesion;

    // Si tenemos un ID temporal, cargamos los datos correspondientes para esa sección
    if ($id_temporal !== null) {
        $query = $conexion->query("SELECT * FROM personajes WHERE id='$id_temporal'");
        $data = ($query->num_rows > 0) ? $query->fetch_assoc() : null;

        if ($data) {
            if ($seccion_activa == 'seccion_buscar') $personaje_buscado = $data;
            if ($seccion_activa == 'seccion_actualizar') $personaje_editar = $data;
            if ($seccion_activa == 'seccion_eliminar') $personaje_eliminar = $data;
        }
    }
}

// Fin de la lógica PHP
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>✨ Wiki de Personajes - Súper Estilizada</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

<style>
/* Configuración de la fuente */
body {
    font-family: 'Poppins', sans-serif;
}

/* 2. Animación de Carga de Contenido (Fade In) */
@keyframes desvanecer-entrar {
    from {
         opacity: 0; transform: translateY(10px);
         }
    to {
         opacity: 1; transform: translateY(0);
         }
}

.seccion-oculta {
    display: none; /* Solo oculta la sección */
}

.seccion-animada { animation: desvanecer-entrar 0.6s ease-out; 
}

/* 3. Skeleton para la carga de imágenes */
@keyframes pulso {
    0%, 100% {
         opacity: 1;
         }
    50% {
         opacity: 0.5; 
        }
}

/* Estilos de botones de navegación */
.btn-menu {
    transition: all 0.3s ease;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
}
.btn-menu:hover {
     transform: translateY(-2px); 
    }
.btn-menu:active {
     transform: translateY(0); box-shadow: none; opacity: 0.9;
     }

/* 1. Efecto de Luz Neón (Aura) */
.aura-indigo:hover {
     box-shadow: 0 0 15px rgba(99, 102, 241, 0.8), 0 0 5px rgba(99, 102, 241, 0.5);
    }
.aura-esmeralda:hover { 
    box-shadow: 0 0 15px rgba(16, 185, 129, 0.8), 0 0 5px rgba(16, 185, 129, 0.5);
 }
.aura-ambar:hover {
     box-shadow: 0 0 15px rgba(245, 158, 11, 0.8), 0 0 5px rgba(245, 158, 11, 0.5); 
    }
.aura-rojo:hover { 
    box-shadow: 0 0 15px rgba(239, 68, 68, 0.8), 0 0 5px rgba(239, 68, 68, 0.5);
 }
.aura-azul:hover {
     box-shadow: 0 0 15px rgba(59, 130, 246, 0.8), 0 0 5px rgba(59, 130, 246, 0.5);
     }

/* Estilo de campos de formulario */
.campo-formulario {
    border: 1px solid #d1d5db; padding: 12px; border-radius: 8px; transition: all 0.3s ease; background-color: #f9fafb;
}
.campo-formulario:focus {
    border-color: #4f46e5; box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.3); outline: none; background-color: white;
}


/* TARJETA ANIMADA - EFECTO 3D DE VOLTEO */
.tarjeta-volteable {
    width: 280px; height: 380px; perspective: 1000px; margin-left: auto; margin-right: auto;
    transition: transform 0.3s ease-in-out, box-shadow 0.3s ease-in-out;
}
.tarjeta-volteable:hover { transform: scale(1.03); }

.contenedor-tarjeta {
    position: relative; width: 100%; height: 100%; transition: transform .7s; transform-style: preserve-3d;
}
.tarjeta-volteable:hover .contenedor-tarjeta { transform: rotateY(180deg); }

.frente-tarjeta, .atras-tarjeta {
    position: absolute; width: 100%; height: 100%; backface-visibility: hidden; border-radius: 12px;
    overflow: hidden; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 8px 10px -6px rgba(0, 0, 0, 0.2);
}

/* CORRECCIÓN IMAGEN: Suavizar transición */
.frente-tarjeta {
    background-color: #374151;
    animation: pulso 2s infinite; 
    overflow: hidden;
}

.frente-tarjeta img{
    width: 100%; height: 100%; object-fit: cover;
    transition: transform 0.4s ease-in-out, opacity 0.8s ease-in-out; 
    opacity: 0; 
}

.imagen-cargada {
    opacity: 1 !important;
}

/* Nuevo estilo para detener el pulso una vez cargada la imagen */
.frente-tarjeta.pulso-detenido {
    animation: none;
}

.atras-tarjeta{
    background: linear-gradient(135deg, #1f2937 0%, #4b5563 100%);
    color: white; padding: 24px; transform: rotateY(180deg);
    display: flex; flex-direction: column; justify-content: center; text-align: center;
    transition: background-color 0.3s;
}

/* Estilos para el Pie de Página */
.pie-pagina {
    position: relative;
    padding-top: 50px; /* Espacio para el separador/borde */
    padding-bottom: 20px;
    margin-top: 50px;
    color: white;
    background: linear-gradient(135deg, #1f2937 0%, #4b5563 100%); /* Gradiente oscuro */
    box-shadow: 0 -10px 20px rgba(0, 0, 0, 0.3);
}

/* Separador Ondulado SVG (Toque especial) */
.separador-svg {
    position: absolute;
    top: -50px; /* Subirlo para que se monte en la sección de arriba */
    left: 0;
    width: 100%;
    height: 50px;
    overflow: hidden;
    line-height: 0;
    transform: rotate(180deg); /* Para que la curva apunte hacia arriba */
}
.separador-svg svg {
    position: relative;
    display: block;
    width: calc(100% + 1.3px);
    height: 50px;
}
/* Separador ondulado */
.separador-svg .forma-relleno {
    fill: #1f2937;
}

/* Footer robusto */
.pie-pagina {
    background: linear-gradient(135deg, #111827 0%, #1f2937 40%, #4b5563 100%);
    backdrop-filter: blur(6px);
    box-shadow: 0 -10px 25px rgba(0,0,0,0.5);
}

/* Enlaces */
.pie-pagina a {
    transition: 0.3s;
}
.pie-pagina a:hover {
    color: #fff;
    text-shadow: 0 0 8px rgba(255,255,255,0.8);
}

/* Separador ondulado */
.separador-svg .forma-relleno {
    fill: #1f2937;
}

</style>
</head>

<body class="bg-gradient-to-br from-indigo-50 via-white to-purple-50">

<header class="w-full bg-white/70 backdrop-blur-lg shadow-md sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
    
    <!-- LOGO / TÍTULO -->
    <h1 class="text-2xl font-bold bg-gradient-to-r from-purple-600 to-blue-600 bg-clip-text text-transparent">
      Wiki de Personajes
    </h1>

    <!-- NAV (ESCRITORIO) -->
    <nav class="hidden md:flex gap-8 text-gray-700 font-medium">

      <a href="index.php" class="flex items-center gap-2 hover:text-purple-600 transition">
        <span>🏠</span> Inicio
      </a>

      <a href="crear.php" class="flex items-center gap-2 hover:text-purple-600 transition">
        <span>➕</span> Crear
      </a>

      <a href="buscar.php" class="flex items-center gap-2 hover:text-purple-600 transition">
        <span>🔍</span> Buscar
      </a>

      <a href="lista.php" class="flex items-center gap-2 hover:text-purple-600 transition">
        <span>📄</span> Lista
      </a>

    </nav>

    <!-- BOTÓN MENÚ (MÓVIL) -->
    <button id="menu-btn" class="md:hidden text-3xl">
      ☰
    </button>

  </div>

  <!-- MENÚ MÓVIL -->
  <div id="menu-mobile" class="hidden md:hidden flex-col bg-white/90 backdrop-blur-lg px-6 pb-4 shadow-lg">
    
    <a href="index.php" class="py-2 flex items-center gap-2 hover:text-purple-600">
      🏠 Inicio
    </a>

    <a href="crear.php" class="py-2 flex items-center gap-2 hover:text-purple-600">
      ➕ Crear
    </a>

    <a href="buscar.php" class="py-2 flex items-center gap-2 hover:text-purple-600">
      🔍 Buscar
    </a>

    <a href="lista.php" class="py-2 flex items-center gap-2 hover:text-purple-600">
      📄 Lista
    </a>

  </div>
</header>


<script>
  // Menú móvil toggle
  const btn = document.getElementById("menu-btn");
  const menu = document.getElementById("menu-mobile");
  btn.onclick = () => menu.classList.toggle("hidden");
</script>


<div class="flex justify-center gap-3 md:gap-6 bg-white shadow-xl p-4 sticky top-0 z-50 border-b-4 border-indigo-600">
    <button id="btn_crear" class="btn-menu text-white bg-gradient-to-r from-indigo-500 to-purple-600 hover:from-indigo-600 hover:to-purple-700 px-4 py-2 rounded-full font-semibold aura-indigo">➕ Crear</button>
    <button id="btn_buscar" class="btn-menu text-white bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 px-4 py-2 rounded-full font-semibold aura-esmeralda">🔍 Buscar</button>
    <button id="btn_actualizar" class="btn-menu text-white bg-gradient-to-r from-yellow-500 to-amber-600 hover:from-yellow-600 hover:to-amber-700 px-4 py-2 rounded-full font-semibold aura-ambar">✏️ Actualizar</button>
    <button id="btn_eliminar" class="btn-menu text-white bg-gradient-to-r from-red-500 to-pink-600 hover:from-red-600 hover:to-pink-700 px-4 py-2 rounded-full font-semibold aura-rojo">🗑️ Eliminar</button>
    <button id="btn_lista" class="btn-menu text-white bg-gradient-to-r from-blue-500 to-sky-600 hover:from-blue-600 hover:to-sky-700 px-4 py-2 rounded-full font-semibold aura-azul">📋 Lista</button>
</div>

<div class="max-w-5xl mx-auto mt-10 p-4">

    <div id="seccion_crear" class="bg-white p-8 rounded-xl shadow-2xl border-t-4 border-indigo-500">        <h2 class="text-3xl font-extrabold mb-6 text-center text-indigo-700">Crear Nuevo Personaje ✨</h2>
        <form method="POST" enctype="multipart/form-data" class="flex flex-col gap-5">
            <input name="nombre" class="campo-formulario" placeholder="Nombre del Personaje" required>
            <textarea name="descripcion" class="campo-formulario h-40" placeholder="Descripción detallada" required></textarea>
            
            <label class="font-semibold text-gray-700">Seleccionar Imagen</label>
            <input type="file" name="imagen" accept="image/*" class="file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
            
            <input type="submit" name="crear_personaje" value="➕ Registrar Personaje" class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white p-3 rounded-xl cursor-pointer font-bold text-lg hover:from-indigo-600 hover:to-purple-700 transition duration-300 transform hover:scale-[1.01] shadow-lg">
        </form>
    </div>

    <div id="seccion_buscar" class="seccion-oculta bg-white p-8 rounded-xl shadow-2xl border-t-4 border-emerald-500">
        <h2 class="text-3xl font-extrabold mb-6 text-center text-emerald-700">Buscar Personaje por ID 🔍</h2>
        <form method="POST" class="flex flex-col gap-5">
            <input type="number" name="id_personaje" class="campo-formulario" placeholder="ID del personaje a buscar" required>
            <input type="submit" name="buscar_personaje" value="🔍 Buscar" class="bg-gradient-to-r from-emerald-500 to-teal-600 text-white p-3 rounded-xl cursor-pointer font-bold text-lg hover:from-emerald-600 hover:to-teal-700 transition duration-300 transform hover:scale-[1.01] shadow-lg">
        </form>

        <?php if($personaje_buscado): ?>
            <div class="mt-8 p-6 bg-gray-50 rounded-lg border border-gray-200 flex items-center shadow-md animate-pulse-once">
                <img src="<?=!empty($personaje_buscado['imagen']) ? $personaje_buscado['imagen'] : 'placeholder.png'?>" class="w-24 h-24 object-cover rounded-full mr-6 border-4 border-emerald-400">
                <div>
                    <p class="text-sm text-gray-500">ID: <span class="font-bold text-gray-800"><?=$personaje_buscado['id']?></span></p>
                    <p class="text-2xl font-bold text-emerald-800 mb-2"><?=$personaje_buscado['nombre']?></p>
                    <p class="text-gray-600 italic line-clamp-2"><?=$personaje_buscado['descripcion']?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div id="seccion_actualizar" class="seccion-oculta bg-white p-8 rounded-xl shadow-2xl border-t-4 border-amber-500">
        <h2 class="text-3xl font-extrabold mb-6 text-center text-amber-700">Actualizar Personaje ✏️</h2>

        <form method="POST" class="flex flex-col gap-5 mb-8 pb-4 border-b">
            <input type="number" name="id_personaje" class="campo-formulario" placeholder="ID del personaje para editar" required>
            <input type="submit" name="buscar_editar" value="🔎 Cargar Personaje" class="bg-gradient-to-r from-yellow-500 to-amber-600 text-white p-3 rounded-xl cursor-pointer font-bold text-lg hover:from-yellow-600 hover:to-amber-700 transition duration-300 transform hover:scale-[1.01] shadow-lg">
        </form>

        <?php if($personaje_editar): ?>
            <p class="text-center text-xl font-bold text-amber-600 mb-4">Editando: <?=$personaje_editar['nombre']?></p>
            <form method="POST" enctype="multipart/form-data" class="flex flex-col gap-5">
                <input type="hidden" name="id" value="<?=$personaje_editar['id']?>">
                <input name="nombre" class="campo-formulario" value="<?=$personaje_editar['nombre']?>" required>
                <textarea name="descripcion" class="campo-formulario h-40"><?=$personaje_editar['descripcion']?></textarea>
                <label class="font-semibold text-gray-700">Imagen actual:</label>
                <img src="<?=!empty($personaje_editar['imagen']) ? $personaje_editar['imagen'] : 'placeholder.png'?>" class="w-24 h-24 object-cover rounded-full mr-6 border-4 border-amber-400 mb-2">
                <label class="font-semibold text-gray-700">Seleccionar Imagen Nueva (opcional)</label>
                <input type="file" name="imagen" accept="image/*" class="file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100 cursor-pointer">
                <input type="submit" name="actualizar_personaje" value="💾 Guardar Cambios" class="bg-gradient-to-r from-green-500 to-lime-600 text-white p-3 rounded-xl cursor-pointer font-bold text-lg hover:from-green-600 hover:to-lime-700 transition duration-300 transform hover:scale-[1.01] shadow-lg">
            </form>
        <?php endif; ?>
    </div>

    <div id="seccion_eliminar" class="seccion-oculta bg-white p-8 rounded-xl shadow-2xl border-t-4 border-red-500">
        <h2 class="text-3xl font-extrabold mb-6 text-center text-red-700">Eliminar Personaje 🗑️</h2>

        <form method="POST" class="flex flex-col gap-5 mb-8 pb-4 border-b">
            <input type="number" name="id_personaje" class="campo-formulario" placeholder="ID del personaje a eliminar" required>
            <input type="submit" name="buscar_eliminar" value="🔎 Cargar para Eliminar" class="bg-gradient-to-r from-red-500 to-pink-600 text-white p-3 rounded-xl cursor-pointer font-bold text-lg hover:from-red-600 hover:to-pink-700 transition duration-300 transform hover:scale-[1.01] shadow-lg">
        </form>

        <?php if($personaje_eliminar): ?>
            <form method="POST" class="mt-4 p-6 bg-red-50 rounded-xl shadow-lg border border-red-300 animate-bounce-once">
                <h3 class="text-xl font-bold mb-3 text-red-700">⚠️ Confirmar Eliminación</h3>
                <p class="text-lg mb-4">¿Estás seguro de que deseas eliminar permanentemente a **<?=$personaje_eliminar['nombre']?>** (ID: <?=$personaje_eliminar['id']?>)?</p>
                <img src="<?=!empty($personaje_eliminar['imagen']) ? $personaje_eliminar['imagen'] : 'placeholder.png'?>" class="w-20 h-20 object-cover rounded-full border-4 border-red-400 mx-auto mb-4">
                <input type="hidden" name="id" value="<?=$personaje_eliminar['id']?>">
                <input type="submit" name="eliminar_personaje" value="¡Sí, Eliminar Ahora!" class="bg-red-600 text-white p-3 rounded-xl cursor-pointer font-bold text-lg w-full hover:bg-red-700 transition duration-300 transform hover:scale-[1.02] shadow-xl">
            </form>
        <?php endif; ?>
    </div>

    <div id="seccion_lista" class="seccion-oculta p-8 bg-white rounded-xl shadow-2xl border-t-4 border-blue-500">
        <h2 class="text-3xl font-extrabold mb-6 text-center text-blue-700">Enciclopedia de Personajes 📚</h2>
        
        <input type="text" id="filtro_personajes" class="campo-formulario mb-8 w-full" placeholder="🔎 Escribe para filtrar personajes por nombre o descripción...">

        <div id="contenedor_tarjetas" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8 pb-4">
        <?php
        $resultado = $conexion->query("SELECT * FROM personajes ORDER BY id DESC");
        if($resultado->num_rows > 0){
            while($p = $resultado->fetch_assoc()){
        ?>
            <div class="tarjeta-volteable tarjeta-personaje" 
                 data-nombre="<?=strtolower($p['nombre'])?>"
                 data-descripcion="<?=strtolower($p['descripcion'])?>">
                <div class="contenedor-tarjeta">

                    <div class="frente-tarjeta">
                        <img src="<?=!empty($p['imagen']) ? $p['imagen'] : 'placeholder.png'?>"
                             alt="Imagen del personaje: <?=$p['nombre']?>"
                             loading="lazy"
                             onload="this.classList.add('imagen-cargada'); this.parentNode.classList.add('pulso-detenido');">
                    </div>

                    <div class="atras-tarjeta">
                        <h3 class="text-2xl font-bold mb-3 text-sky-300 border-b pb-2 border-sky-600"><?=$p['nombre']?></h3>
                        <p class="text-sm text-gray-200 line-clamp-6 overflow-hidden mb-4"><?=$p['descripcion']?></p>
                        <span class="text-xs text-blue-400 font-semibold">ID: <?=$p['id']?></span>
                    </div>

                </div>
            </div>
        <?php
            }
        } else {
            echo "<p class='text-gray-500 text-center text-lg col-span-full py-10'>😥 No hay personajes registrados. ¡Empieza a crear uno!</p>";
        }
        ?>
        </div>
    </div>

</div>

<div id="contenedor_notificaciones" class="fixed bottom-5 right-5 z-50 flex flex-col space-y-3">
    </div>

<script>
// =============================================
// FUNCIÓN PARA MOSTRAR LA SECCIÓN SELECCIONADA CON ANIMACIÓN
// =============================================
// =============================================
// FUNCIÓN PARA MOSTRAR LA SECCIÓN SELECCIONADA CON ANIMACIÓN
// =============================================
// Debe ser una función normal, definida en el alcance global del script.
function mostrar(seccion){
    const secciones = document.querySelectorAll('#seccion_crear, #seccion_buscar, #seccion_actualizar, #seccion_eliminar, #seccion_lista');
    
    // Ocultar todas las secciones
    secciones.forEach(s => {
        s.classList.add('seccion-oculta'); 
        s.classList.remove('seccion-animada');
    });

    const seccionActiva = document.getElementById(seccion);
    if(seccionActiva) {
        // Mostrar la sección activa y aplicar la animación
        seccionActiva.classList.remove('seccion-oculta'); 
        
        // Pequeño retraso para aplicar animación
        setTimeout(() => {
            seccionActiva.classList.add('seccion-animada');
        }, 10);
        
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

// =============================================
// FUNCIÓN PARA FILTRAR PERSONAJES EN TIEMPO REAL
// =============================================
function filtrarPersonajes() {
    const textoFiltro = document.getElementById('filtro_personajes').value.toLowerCase();
    const tarjetas = document.querySelectorAll('.tarjeta-personaje');
    
    tarjetas.forEach(tarjeta => {
        const nombre = tarjeta.getAttribute('data-nombre');
        const descripcion = tarjeta.getAttribute('data-descripcion');
        
        if (nombre.includes(textoFiltro) || descripcion.includes(textoFiltro)) {
            tarjeta.classList.remove('hidden'); // Mostrar tarjeta
        } else {
            tarjeta.classList.add('hidden');  // Ocultar tarjeta
        }
    });
}

// =============================================
// FUNCIÓN PARA MOSTRAR TOAST
// =============================================
function mostrarToast(tipo, texto) {
    const contenedor = document.getElementById('contenedor_notificaciones');
    
    let bg_color;
    let icono;

    switch (tipo) {
        case 'exito':
            bg_color = 'bg-gradient-to-r from-green-500 to-emerald-600';
            icono = '✔️';
            break;
        case 'error':
            bg_color = 'bg-gradient-to-r from-red-600 to-pink-600';
            icono = '❌';
            break;
        case 'aviso':
            bg_color = 'bg-gradient-to-r from-yellow-500 to-amber-600';
            icono = '💡';
            break;
        default:
            bg_color = 'bg-gray-700';
            icono = 'i';
    }

    const toast = document.createElement('div');
    toast.className = `${bg_color} text-white p-4 rounded-lg shadow-xl opacity-0 transition-all duration-500 transform translate-x-full w-80`;
    toast.innerHTML = `<p class="font-bold">${icono} ${tipo.toUpperCase()}</p><p class="text-sm">${texto}</p>`;
    
    contenedor.appendChild(toast);

    // Animación de entrada
    setTimeout(() => {
        toast.classList.remove('opacity-0', 'translate-x-full');
        toast.classList.add('opacity-100', 'translate-x-0');
    }, 10);

    // Animación de salida
    setTimeout(() => {
        toast.classList.remove('opacity-100', 'translate-x-0');
        toast.classList.add('opacity-0', 'translate-x-full');
        setTimeout(() => {
            contenedor.removeChild(toast);
        }, 500);
    }, 5000);
}

// =============================================
// INICIO DE LA APLICACIÓN
// =============================================
window.onload = function(){
    
    // 1. Asignar listeners a los botones de navegación
    document.getElementById('btn_crear').addEventListener('click', () => mostrar('seccion_crear'));
    document.getElementById('btn_buscar').addEventListener('click', () => mostrar('seccion_buscar'));
    document.getElementById('btn_actualizar').addEventListener('click', () => mostrar('seccion_actualizar'));
    document.getElementById('btn_eliminar').addEventListener('click', () => mostrar('seccion_eliminar'));
    document.getElementById('btn_lista').addEventListener('click', () => mostrar('seccion_lista'));
    
    // 2. Asignar el listener al campo de filtro
    const campoFiltro = document.getElementById('filtro_personajes');
    if (campoFiltro) {
        campoFiltro.addEventListener('keyup', filtrarPersonajes);
    }
    
    // 3. Muestra la sección correcta (Lógica PRG)
    const seccionInicial = "<?= !empty($seccion_activa) ? $seccion_activa : 'seccion_crear' ?>";
    mostrar(seccionInicial);
    
    // 4. Mostrar mensaje flotante si existe
    <?php if(!empty($tipo_mensaje)): ?>
        mostrarToast('<?= $tipo_mensaje ?>', '<?= $texto_mensaje ?>');
    <?php endif; ?>
}
</script>

<script>
// Ocultar todas las secciones
function ocultarTodo() {
    document.querySelectorAll("#seccion_crear, #seccion_buscar, #seccion_actualizar, #seccion_eliminar, #seccion_lista")
    .forEach(sec => sec.classList.add("seccion-oculta"));
}

// Mostrar una sección
function mostrar(id) {
    ocultarTodo();
    const s = document.getElementById(id);
    s.classList.remove("seccion-oculta");
    s.classList.add("seccion-animada"); // Animación
}

// Botones de navegación
document.getElementById("btn_crear").onclick = () => mostrar("seccion_crear");
document.getElementById("btn_buscar").onclick = () => mostrar("seccion_buscar");
document.getElementById("btn_actualizar").onclick = () => mostrar("seccion_actualizar");
document.getElementById("btn_eliminar").onclick = () => mostrar("seccion_eliminar");
document.getElementById("btn_lista").onclick = () => mostrar("seccion_lista");

// Cargar la sección correcta después de PRG
<?php if(!empty($seccion_activa)): ?>
    mostrar("<?= $seccion_activa ?>");
<?php else: ?>
    mostrar("seccion_crear");
<?php endif; ?>
</script>

<footer class="w-full bg-gray-900 text-gray-300 py-8 mt-10">
  <div class="max-w-6xl mx-auto px-6 grid grid-cols-1 md:grid-cols-3 gap-8">

    <!-- Columna 1 -->
    <div>
      <h3 class="text-lg font-semibold text-white mb-3">Mi Sitio</h3>
      <p class="text-sm text-gray-400">
        Proyecto Web Recopilatorio de Personajes. Creado con ❤️ usando PHP, MySQL y Tailwind CSS.
      </p>

      <!-- Redes sociales -->
      <div class="flex space-x-4 mt-4">

        <!-- Facebook -->
        <a href="#" class="hover:text-white transition">
          <svg xmlns="http://www.w3.org/2000/svg" 
               viewBox="0 0 24 24" width="22" height="22" 
               fill="none" stroke="currentColor" stroke-width="2"
               class="text-gray-300 hover:text-white">
            <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
          </svg>
        </a>

        <!-- Instagram -->
        <a href="#" class="hover:text-white transition">
          <svg xmlns="http://www.w3.org/2000/svg" 
               viewBox="0 0 24 24" width="22" height="22" 
               fill="none" stroke="currentColor" stroke-width="2"
               class="text-gray-300 hover:text-white">
            <rect x="3" y="3" width="18" height="18" rx="4"/>
            <circle cx="12" cy="12" r="3"/>
            <path d="M16.5 7.5v0"/>
          </svg>
        </a>

        <!-- X / Twitter -->
        <a href="#" class="hover:text-white transition">
          <svg xmlns="http://www.w3.org/2000/svg" 
               viewBox="0 0 24 24" width="22" height="22" 
               fill="none" stroke="currentColor" stroke-width="2"
               class="text-gray-300 hover:text-white">
            <path d="M4 4l16 16m0-16L4 20"/>
          </svg>
        </a>

      </div>
    </div>

    <!-- Columna 2 -->
    <div>
      <h3 class="text-lg font-semibold text-white mb-3">Navegación</h3>
      <ul class="space-y-2 text-sm">
        <li><a href="#" class="hover:text-white transition">Inicio</a></li>
        <li><a href="#" class="hover:text-white transition">Acerca de</a></li>
        <li><a href="#" class="hover:text-white transition">Servicios</a></li>
        <li><a href="#" class="hover:text-white transition">Contacto</a></li>
      </ul>
    </div>

    <!-- Columna 3 -->
    <div>
      <h3 class="text-lg font-semibold text-white mb-3">Contacto</h3>
      <ul class="space-y-2 text-sm">
        <li>Email: olafbussines@correo.com</li>
        <li>Tel: (+52) 997-4944-446</li>
        <li>Santa Ana, Sonora</li>
      </ul>
    </div>

  </div>

  <!-- Línea inferior -->
  <div class="text-center text-gray-500 text-sm mt-10 border-t border-gray-700 pt-4">
    © 2025 Mi Sitio — Todos los derechos reservados.
  </div>
</footer>


</body>

</html>