<?php
include_once 'DatabaseService.php';
$nodo = gethostname();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Panel de Usuarios</title>
<link rel="stylesheet" href="estilo.css">
</head>
<body>
<main>
<h1>Panel de Usuarios <span class="garabato">✎</span></h1>
<p class="nodo"><strong>Nodo actual:</strong> <?= htmlspecialchars($nodo, ENT_QUOTES, 'UTF-8') ?></p>

<h2>Añadir usuario</h2>
<section class="tarjeta">
<form method="post" action="insertar-usuario.php">
    <label for="nombre">Nombre:</label><br>
    <input type="text" id="nombre" name="nombre" required><br><br>
    <label for="email">Email:</label><br>
    <input type="text" id="email" name="email" required><br><br>
    <input type="submit" value="Añadir usuario →">
</form>
</section>

<hr>

<?php
$databaseService = new DatabaseService();
$connection = $databaseService->getConnection();
$query = "SELECT id, nombre, email, rol, creado_en FROM usuarios ORDER BY id DESC";
try {
    $stmt = $connection->query($query);
    $rows = $stmt->fetchAll();
    echo "<h2>Lista de usuarios</h2>";
    $num_rows = $stmt->rowCount();
    echo "<p class='nodo'>Número de usuarios: $num_rows</p>";
    echo "<table><tr><th>ID</th><th>Nombre</th><th>Email</th><th>Rol</th><th>Creado en</th></tr>";
    foreach ($rows as $aRow) {
        echo "<tr>";
        foreach (['id','nombre','email','rol','creado_en'] as $campo) {
            echo "<td>" . htmlspecialchars((string)$aRow[$campo], ENT_QUOTES, 'UTF-8') . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "<p class='mensaje error'>Error en la consulta: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</p>";
}
?>
</main>
</body>
</html>
