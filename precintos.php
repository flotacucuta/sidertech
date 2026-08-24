<?php
session_start();
require_once 'config/database.php';

// Validar acceso
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$usuario = [
    'nombre' => $_SESSION['nombre'],
    'identificacion' => $_SESSION['user_id'],
    'rol' => $_SESSION['rol'],
    'centro_nombre' => $_SESSION['centro_nombre']
];
$titulo_pagina = "Inventario de Precintos";

$database = new Database();
$conn = $database->getConnection();

// --- LA MAGIA SQL ---
// Usamos CTE (Common Table Expression) y ROW_NUMBER para agrupar números consecutivos
$sql = "WITH secuencias AS (
            SELECT p.numero, p.centro_id, p.area_id, p.estado,
                   c.nombre as centro_nombre,
                   a.nombre as area_nombre,
                   p.numero - ROW_NUMBER() OVER (PARTITION BY p.centro_id, p.area_id, p.estado ORDER BY p.numero) as grp
            FROM precintos p
            LEFT JOIN centros c ON p.centro_id = c.id
            LEFT JOIN areas a ON p.area_id = a.id
            WHERE p.estado != 'salida' ";

// Filtro por rol
if ($usuario['rol'] != 'admin') {
    $sql .= " AND p.centro_id = :centro_id ";
}

$sql .= ")
        SELECT 
            MIN(numero) as rango_inicio, 
            MAX(numero) as rango_fin, 
            COUNT(*) as stock, 
            centro_nombre, 
            area_nombre, 
            estado
        FROM secuencias
        GROUP BY centro_id, area_id, estado, centro_nombre, area_nombre, grp
        ORDER BY centro_nombre ASC, estado ASC, rango_inicio ASC";

$stmt = $conn->prepare($sql);

if ($usuario['rol'] != 'admin') {
    $stmt->execute([':centro_id' => $_SESSION['centro_id']]);
} else {
    $stmt->execute();
}

$lista_rangos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Precintos - Sidertech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Poppins', sans-serif; } </style>
    <script>
    tailwind.config = { theme: { extend: { colors: { brand: { 900: '#0f172a', 800: '#1e293b', 700: '#334155', 600: '#2563eb', 500: '#3b82f6', 100: '#dbeafe' } } } } }
    </script>
</head>
<body class="bg-slate-50 text-slate-800 h-screen flex overflow-hidden">
    
    <?php include 'layouts/sidebar.php'; ?>
    
    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-slate-50/50">
        <?php include 'layouts/topbar.php'; ?>
        
        <div class="p-8 max-w-7xl mx-auto w-full flex-1 overflow-y-auto">
            
            <!-- Encabezado de la sección -->
            <div class="flex justify-between items-end mb-8">
                <div>
                    <h2 class="text-2xl font-bold text-slate-800">Control de Rangos</h2>
                    <p class="text-sm text-slate-500 mt-1">Vista consolidada de los precintos agrupados por lotes.</p>
                </div>
                <!-- Aquí futuramente podemos poner un botón de Filtrar si lo necesitas -->
            </div>

            <!-- Tabla Principal -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden">
                <div class="overflow-x-auto p-4">
                    <table class="w-full text-left text-sm text-slate-600 border-separate border-spacing-y-2">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase tracking-wider">Ubicación Actual</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase tracking-wider">Rango (Inicio - Fin)</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase tracking-wider">Cantidad</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase tracking-wider">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lista_rangos as $rango): ?>
                            <tr class="group bg-slate-50 hover:bg-brand-50/50 transition-colors rounded-xl">
                                
                                <!-- Ubicación (Bodega o Área) -->
                                <td class="px-4 py-4 rounded-l-xl">
                                    <div class="flex items-center">
                                        <?php if ($rango['estado'] == 'bodega'): ?>
                                            <div class="w-10 h-10 rounded-xl bg-slate-200 text-slate-600 flex items-center justify-center mr-4 group-hover:bg-brand-100 group-hover:text-brand-600 transition-colors">
                                                <i class="ph-fill ph-warehouse text-xl"></i>
                                            </div>
                                            <div>
                                                <p class="font-bold text-slate-800">Bodega Central</p>
                                                <p class="text-xs text-slate-500"><?= htmlspecialchars($rango['centro_nombre']) ?></p>
                                            </div>
                                        <?php else: ?>
                                            <div class="w-10 h-10 rounded-xl bg-slate-200 text-slate-600 flex items-center justify-center mr-4 group-hover:bg-emerald-100 group-hover:text-emerald-600 transition-colors">
                                                <i class="ph-fill ph-tree-structure text-xl"></i>
                                            </div>
                                            <div>
                                                <p class="font-bold text-slate-800"><?= htmlspecialchars($rango['area_nombre']) ?></p>
                                                <p class="text-xs text-slate-500"><?= htmlspecialchars($rango['centro_nombre']) ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                
                                <!-- Rango Consolidado -->
                                <td class="px-4 py-4">
                                    <span class="font-mono bg-slate-200/60 text-slate-700 px-3 py-1.5 rounded-lg text-sm font-semibold tracking-wide">
                                        <?= $rango['rango_inicio'] ?> - <?= $rango['rango_fin'] ?>
                                    </span>
                                </td>
                                
                                <!-- Stock -->
                                <td class="px-4 py-4">
                                    <span class="font-bold text-slate-800 text-base"><?= number_format($rango['stock']) ?></span> 
                                    <span class="text-xs text-slate-400">unds</span>
                                </td>
                                
                                <!-- Estado visual -->
                                <td class="px-4 py-4 rounded-r-xl">
                                    <?php if ($rango['estado'] == 'bodega'): ?>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            <span class="w-2 h-2 mr-2 bg-emerald-500 rounded-full"></span> Disponible
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                                            <span class="w-2 h-2 mr-2 bg-blue-500 rounded-full"></span> En Área
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($lista_rangos)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-12">
                                    <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-slate-100 text-slate-400 mb-4">
                                        <i class="ph-fill ph-package text-3xl"></i>
                                    </div>
                                    <h4 class="text-lg font-bold text-slate-700">Inventario Vacío</h4>
                                    <p class="text-sm text-slate-500 mt-1">Aún no hay precintos registrados en tu centro.</p>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</body>
</html>