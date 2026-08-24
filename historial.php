<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$usuario = ['nombre' => $_SESSION['nombre'], 'rol' => $_SESSION['rol'], 'centro_nombre' => $_SESSION['centro_nombre']];
$titulo_pagina = "Historial de Movimientos";

$database = new Database();
$conn = $database->getConnection();

$filtro = ($usuario['rol'] == 'admin') ? "" : "WHERE m.centro_id = " . $_SESSION['centro_id'];
$query = "SELECT m.*, u.nombre as usuario_nombre, c.nombre as centro, a.nombre as area_destino 
          FROM movimientos m 
          JOIN usuarios u ON m.usuario_id = u.identificacion 
          JOIN centros c ON m.centro_id = c.id 
          LEFT JOIN areas a ON m.area_destino_id = a.id 
          $filtro ORDER BY m.fecha DESC";
$movimientos = $conn->query($query)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial - Sidertech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Poppins', sans-serif; } </style>
    <script> tailwind.config = { theme: { extend: { colors: { brand: { 900: '#0f172a', 600: '#2563eb', 500: '#3b82f6', 100: '#dbeafe' } } } } } </script>
</head>
<body class="bg-slate-50 text-slate-800 h-screen flex overflow-hidden">
    <?php include 'layouts/sidebar.php'; ?>
    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-slate-50/50">
        <?php include 'layouts/topbar.php'; ?>
        <div class="p-8 max-w-7xl mx-auto w-full flex-1 overflow-y-auto">
            
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="overflow-x-auto p-4">
                    <table class="w-full text-left text-sm text-slate-600 border-separate border-spacing-y-2">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Fecha</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Tipo</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Rango (Cant)</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Ruta</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Usuario</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movimientos as $m): ?>
                            <tr class="bg-slate-50 hover:bg-slate-100 rounded-xl">
                                <td class="px-4 py-4 rounded-l-xl font-medium"><?= date('d/m/Y H:i', strtotime($m['fecha'])) ?></td>
                                <td class="px-4 py-4">
                                    <?php if($m['tipo_movimiento'] == 'entrada_bodega'): ?>
                                        <span class="bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-full text-xs font-bold">ENTRADA</span>
                                    <?php elseif($m['tipo_movimiento'] == 'traslado_area'): ?>
                                        <span class="bg-blue-100 text-blue-700 px-2.5 py-1 rounded-full text-xs font-bold">TRASLADO</span>
                                    <?php else: ?>
                                        <span class="bg-rose-100 text-rose-700 px-2.5 py-1 rounded-full text-xs font-bold">BAJA</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-4 font-mono font-bold text-slate-700">
                                    <?= $m['rango_inicio'] ?> - <?= $m['rango_fin'] ?> <br><span class="text-xs text-slate-400 font-sans"><?= $m['cantidad'] ?> unds</span>
                                </td>
                                <td class="px-4 py-4 text-xs font-semibold uppercase text-slate-500">
                                    <?= $m['tipo_movimiento'] == 'entrada_bodega' ? "EXTERNO &rarr; BODEGA" : "BODEGA &rarr; " . $m['area_destino'] ?>
                                </td>
                                <td class="px-4 py-4 rounded-r-xl font-medium text-slate-700"><i class="ph-fill ph-user mr-1 text-slate-400"></i> <?= $m['usuario_nombre'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</body>
</html>