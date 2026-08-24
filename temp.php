<?php
// temp.php - EJECUTAR SOLO UNA VEZ Y LUEGO ELIMINAR
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

if($conn) {
    // Datos del primer Administrador
    $cedula = "1094046736";
    $nombre = "Super Administrador";
    $password_plana = "admin123"; // Contraseña por defecto
    $password_encriptada = password_hash($password_plana, PASSWORD_BCRYPT);
    $rol = "admin";

    try {
        // Verificar si el usuario ya existe para no duplicarlo
        $check = $conn->prepare("SELECT identificacion FROM usuarios WHERE identificacion = :cedula");
        $check->execute([':cedula' => $cedula]);

        if($check->rowCount() > 0) {
            echo "<h3 style='color:blue;'>El usuario Administrador ya existe en la base de datos.</h3>";
        } else {
            // Insertar el usuario
            $query = "INSERT INTO usuarios (identificacion, password, nombre, rol, centro_id, estado) 
                      VALUES (:cedula, :password, :nombre, :rol, NULL, 1)";
            $stmt = $conn->prepare($query);
            $stmt->execute([
                ':cedula' => $cedula,
                ':password' => $password_encriptada,
                ':nombre' => $nombre,
                ':rol' => $rol
            ]);

            echo "<h3 style='color:green;'>¡Administrador creado con éxito!</h3>";
            echo "<b>Cédula:</b> " . $cedula . "<br>";
            echo "<b>Contraseña:</b> " . $password_plana . "<br>";
            echo "<p style='color:red;'>IMPORTANTE: Elimina este archivo (temp.php) por seguridad después de usarlo.</p>";
        }
    } catch(PDOException $e) {
        echo "<h3 style='color:red;'>Error al crear el usuario: " . $e->getMessage() . "</h3>";
    }
}
?>