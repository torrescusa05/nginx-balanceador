<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Añadir usuario</title>
<link rel="stylesheet" href="estilo.css">
</head>
<body>
<main>
<h1>Panel de Usuarios <span class="garabato">✎</span></h1>
<?php
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["nombre"]) && isset($_POST["email"])) {
    $nombre = $_POST["nombre"];
    $email  = $_POST["email"];
    include_once 'DatabaseService.php';
    $databaseService = new DatabaseService();
    $connection = $databaseService->getConnection();
    try {
        $query = "INSERT INTO usuarios (nombre, email) VALUES (:nombre, :email)";
        $stmt = $connection->prepare($query);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':email', $email);
        $resultadoEjecucion = $stmt->execute();
        if (!$resultadoEjecucion) {
            echo "<p class='mensaje error'>Se ha producido un error en la inserción.</p>";
        } else {
            echo "<p class='mensaje'>¡Usuario añadido correctamente! ✓</p>";
        }
    } catch (Exception $e) {
        echo "<p class='mensaje error'>Error al insertar: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</p>";
    }
} else {
    echo "<p class='mensaje error'>No has enviado la información suficiente.</p>";
}
?>
<p><a class="boton" href="index.php">← Volver a la lista de usuarios</a></p>
</main>
</body>
</html>
