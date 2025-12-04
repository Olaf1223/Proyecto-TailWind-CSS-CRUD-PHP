<?php
session_start();

// =============================================
// CONFIGURACIÓN DE BASE DE DATOS
// =============================================
$servidor = "localhost";
$usuario = "root";
$clave = "";
$base = "personajes_db";

$conexion = new mysqli($servidor, $usuario, $clave, $base);

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// =============================================
// PROCESO DE VALIDACIÓN DE USUARIO
// =============================================
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user = $_POST["usuario"];
    $pass = $_POST["contrasena"];

    // Consulta para buscar el usuario
    $sql = "SELECT * FROM usuarios WHERE usuario = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows == 1) {
        $fila = $resultado->fetch_assoc();

        if (password_verify($pass, $fila["password"])) {

            $_SESSION["usuario"] = $fila["usuario"];
            header("Location: personajes-wiki.php");
            exit;

        } else {
            $mensaje = "❌ Contraseña incorrecta";
        }
    } else {
        $mensaje = "❌ El usuario no existe";
    }

    $stmt->close();
}

$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Login - Wiki de Personajes</title>

<!-- Tailwind 2.2.19 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css">

<style>
/* Fondo con degradado dinámico */
body {
    background: linear-gradient(135deg, #1e1b4b, #312e81, #1e40af);
    background-size: 400% 400%;
    animation: gradient 12s ease infinite;
}

@keyframes gradient {
    0% {
     background-position: 0% 50%;
      }
    50% { 
    background-position: 100% 50%;
     }
    100% {
     background-position: 0% 50%; 
     }
}

/* Glow para caja */
.card-glow {
    box-shadow: 0 0 25px rgba(167, 139, 250, 0.7);
}

input {
    transition: 0.2s;
}

input:focus {
    outline: none;
    box-shadow: 0 0 12px rgba(167, 139, 250, 0.8);
}
</style>

</head>

<body class="flex justify-center items-center h-screen text-white">

<div class="bg-gray-800 bg-opacity-80 p-10 rounded-2xl w-96 card-glow">

    <h2 class="text-3xl font-bold text-center mb-6 text-purple-300 drop-shadow-lg">
        🔮 Iniciar Sesión
    </h2>

    <?php if ($mensaje != ""): ?>
        <div class="bg-red-600 text-white p-3 rounded mb-4 text-center shadow-lg">
            <?= $mensaje ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label class="block mb-2 font-semibold">Usuario:</label>
        <input type="text" name="usuario"
               class="w-full p-3 rounded bg-gray-700 focus:bg-gray-600 mb-4"
               required>

        <label class="block mb-2 font-semibold">Contraseña:</label>
        <input type="password" name="contrasena"
               class="w-full p-3 rounded bg-gray-700 focus:bg-gray-600 mb-6"
               required>

        <button class="w-full bg-purple-600 hover:bg-purple-700 transition p-3 rounded-xl font-bold shadow-lg">
            Entrar 🚀
        </button>

    </form>

</div>

</body>
</html>
