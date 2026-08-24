<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if (basename($_SERVER['PHP_SELF']) == 'admin.php' && $_SESSION['rol'] == 'usuario') {
    header("Location: index.php");
    exit();
}

$usuario = [
    'nombre' => $_SESSION['nombre'],
    'identificacion' => $_SESSION['user_id'],
    'rol' => $_SESSION['rol'],
    'centro' => $_SESSION['centro_id'],
    'centro_nombre' => $_SESSION['centro_nombre']
];
$titulo_pagina = "Dashboard";

$database = new Database();
$conn = $database->getConnection();

// --- ESTADÍSTICAS REALES DESDE LA BASE DE DATOS ---
$filtro_centro = ($usuario['rol'] == 'admin') ? "" : "WHERE centro_id = " . $usuario['centro'];

// AGREGAR ESTA LÍNEA (El 'm.' es la clave)
$filtro_movimientos = ($usuario['rol'] == 'admin') ? "" : "WHERE m.centro_id = " . $usuario['centro'];
// Stock Bodega
$stmt = $conn->query("SELECT COUNT(*) FROM precintos $filtro_centro " . ($filtro_centro ? "AND" : "WHERE") . " estado = 'bodega'");
$en_bodega = $stmt->fetchColumn();

// Stock Áreas
$stmt = $conn->query("SELECT COUNT(*) FROM precintos $filtro_centro " . ($filtro_centro ? "AND" : "WHERE") . " estado = 'area'");
$en_areas = $stmt->fetchColumn();

// Total
$total_precintos = $en_bodega + $en_areas;

// Bajas
$stmt = $conn->query("SELECT COUNT(*) FROM precintos $filtro_centro " . ($filtro_centro ? "AND" : "WHERE") . " estado = 'salida'");
$bajas_totales = $stmt->fetchColumn();

// Últimos movimientos (Historial)
$query_mov = "SELECT m.*, u.nombre as usuario_nombre, c.nombre as centro_nombre 
              FROM movimientos m 
              JOIN usuarios u ON m.usuario_id = u.identificacion 
              JOIN centros c ON m.centro_id = c.id 
              $filtro_movimientos 
              ORDER BY m.fecha DESC LIMIT 5";
$ultimos_movimientos = $conn->query($query_mov)->fetchAll(PDO::FETCH_ASSOC);

// Si es admin, necesitamos cargar los centros para el modal de Entrada
if ($usuario['rol'] == 'admin') {
    $lista_centros = $conn->query("SELECT id, nombre FROM centros WHERE estado = 1")->fetchAll(PDO::FETCH_ASSOC);
}

// --- CARGAR ÁREAS PARA EL MODAL DE TRASLADO ---
if ($usuario['rol'] == 'admin') {
    // El admin ve todas las áreas
    $query_areas = "SELECT id, nombre, centro_id FROM areas WHERE estado = 1 ORDER BY nombre ASC";
    $lista_areas = $conn->query($query_areas)->fetchAll(PDO::FETCH_ASSOC);
} else {
    // El líder ve solo las áreas de su centro
    $query_areas = "SELECT id, nombre, centro_id FROM areas WHERE estado = 1 AND centro_id = :centro_id ORDER BY nombre ASC";
    $stmt_areas = $conn->prepare($query_areas);
    $stmt_areas->execute([':centro_id' => $_SESSION['centro_id']]);
    $lista_areas = $stmt_areas->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sidertech</title>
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
            
            <!-- Alertas -->
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="bg-emerald-100 text-emerald-700 px-4 py-3 rounded-xl mb-6 flex items-center shadow-sm"><i class="ph-fill ph-check-circle mr-2 text-xl"></i> <?= $_SESSION['mensaje'] ?></div>
                <?php unset($_SESSION['mensaje']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-rose-100 text-rose-700 px-4 py-3 rounded-xl mb-6 flex items-center shadow-sm"><i class="ph-fill ph-warning-circle mr-2 text-xl"></i> <?= $_SESSION['error'] ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <!-- BOTONES DE ACCIONES RÁPIDAS -->
            <div class="flex flex-wrap gap-4 mb-8">
                <?php if($usuario['rol'] == 'admin' || $usuario['rol'] == 'lider'): ?>
                <button onclick="toggleModal('modal-entrada')" class="flex items-center px-6 py-3.5 bg-brand-600 text-white rounded-xl hover:bg-brand-700 shadow-lg shadow-brand-600/30 transition-all font-bold">
                    <i class="ph-bold ph-arrow-down-left text-xl mr-2"></i> Entrada a Bodega
                </button>
                <?php endif; ?>
                
               <button onclick="toggleModal('modal-traslado')" class="flex items-center px-6 py-3.5 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 shadow-lg shadow-indigo-600/30 transition-all font-bold">
    <i class="ph-bold ph-truck text-xl mr-2"></i> Trasladar a Área
</button>
                
                <button class="flex items-center px-6 py-3.5 bg-rose-600 text-white rounded-xl hover:bg-rose-700 shadow-lg shadow-rose-600/30 transition-all font-bold">
                    <i class="ph-bold ph-sign-out text-xl mr-2"></i> Dar de Baja
                </button>
            </div>

            <!-- TARJETAS DE ESTADÍSTICAS (Ahora con datos reales) -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] relative overflow-hidden group">
                    <div class="absolute -right-4 -top-4 text-brand-50 opacity-50 group-hover:scale-110 transition duration-500"><i class="ph-fill ph-database text-9xl"></i></div>
                    <div class="relative z-10">
                        <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center mb-4"><i class="ph ph-sigma text-xl"></i></div>
                        <p class="text-sm font-semibold text-slate-500 uppercase tracking-wider mb-1">Stock Total</p>
                        <h3 class="text-4xl font-black text-slate-800 mt-2"><?= number_format($total_precintos) ?></h3>
                    </div>
                </div>

                <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] relative overflow-hidden group">
                    <div class="absolute -right-4 -top-4 text-emerald-50 opacity-50 group-hover:scale-110 transition duration-500"><i class="ph-fill ph-warehouse text-9xl"></i></div>
                    <div class="relative z-10">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4"><i class="ph ph-package text-xl"></i></div>
                        <p class="text-sm font-semibold text-slate-500 uppercase tracking-wider mb-1">En Bodega Central</p>
                        <h3 class="text-4xl font-black text-slate-800 mt-2"><?= number_format($en_bodega) ?></h3>
                    </div>
                </div>

                <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] relative overflow-hidden group">
                    <div class="absolute -right-4 -top-4 text-amber-50 opacity-50 group-hover:scale-110 transition duration-500"><i class="ph-fill ph-tree-structure text-9xl"></i></div>
                    <div class="relative z-10">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-4"><i class="ph ph-share-network text-xl"></i></div>
                        <p class="text-sm font-semibold text-slate-500 uppercase tracking-wider mb-1">Distribuidos (Áreas)</p>
                        <h3 class="text-4xl font-black text-slate-800 mt-2"><?= number_format($en_areas) ?></h3>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-slate-800 to-slate-900 rounded-3xl p-6 border border-slate-700 shadow-xl relative overflow-hidden group">
                    <div class="absolute -right-4 -top-4 text-white/5 opacity-50 group-hover:scale-110 transition duration-500"><i class="ph-fill ph-trend-down text-9xl"></i></div>
                    <div class="relative z-10">
                        <div class="w-10 h-10 rounded-xl bg-white/10 text-rose-400 flex items-center justify-center mb-4"><i class="ph ph-sign-out text-xl"></i></div>
                        <p class="text-sm font-semibold text-slate-400 uppercase tracking-wider mb-1">Total Bajas</p>
                        <h3 class="text-4xl font-black text-white mt-2"><?= number_format($bajas_totales) ?></h3>
                    </div>
                </div>
            </div>

            <!-- Movimientos Recientes Reales -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] p-6">
                <h3 class="text-lg font-bold text-slate-700 mb-4 flex items-center"><i class="ph-fill ph-clock-counter-clockwise text-slate-400 mr-2 text-xl"></i> Últimos Movimientos</h3>
                <div class="space-y-4">
                    <?php if(empty($ultimos_movimientos)): ?>
                        <p class="text-sm text-slate-500 text-center py-4">No hay movimientos registrados.</p>
                    <?php else: ?>
                        <?php foreach($ultimos_movimientos as $mov): ?>
                        <div class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 border border-slate-100 hover:bg-slate-100 transition-colors">
                            <div class="flex items-center">
                                <?php if($mov['tipo_movimiento'] == 'entrada_bodega'): ?>
                                    <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center mr-4"><i class="ph-bold ph-arrow-down-left text-xl"></i></div>
                                    <div>
                                        <p class="font-bold text-slate-800">Entrada a Bodega (<?= $mov['centro_nombre'] ?>)</p>
                                <?php else: ?>
                                    <div class="w-10 h-10 rounded-xl bg-slate-200 text-slate-500 flex items-center justify-center mr-4"><i class="ph-bold ph-arrows-left-right text-xl"></i></div>
                                    <div>
                                        <p class="font-bold text-slate-800">Otro Movimiento</p>
                                <?php endif; ?>
                                        <p class="text-xs text-slate-500">Rango: <?= $mov['rango_inicio'] ?> - <?= $mov['rango_fin'] ?> (<?= $mov['cantidad'] ?> unds) • Por: <?= $mov['usuario_nombre'] ?></p>
                                    </div>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-semibold text-slate-500"><?= date('d/m/Y H:i', strtotime($mov['fecha'])) ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- ================= MODAL ENTRADA A BODEGA ================= -->
    <div id="modal-entrada" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center z-50 transition-opacity opacity-0">
        <div class="bg-white w-full max-w-lg rounded-3xl shadow-2xl overflow-hidden transform scale-95 transition-transform duration-300">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-gradient-to-r from-brand-600 to-brand-700">
                <h3 class="text-lg font-bold text-white flex items-center"><i class="ph-bold ph-arrow-down-left mr-2 text-2xl"></i> Entrada a Bodega Central</h3>
                <button onclick="toggleModal('modal-entrada')" class="text-white hover:bg-white/20 w-8 h-8 rounded-full flex items-center justify-center transition-colors"><i class="ph ph-x"></i></button>
            </div>
            
            <div class="p-6 bg-slate-50">
                <form action="controllers/StockController.php" method="POST" class="space-y-5">
                    <input type="hidden" name="accion" value="entrada">
                    
                    <?php if($usuario['rol'] == 'admin'): ?>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">Ingresar al Centro</label>
                        <button type="button" onclick="toggleModal('modal-select-centro')" class="w-full flex items-center justify-between bg-white border border-slate-200 rounded-xl p-3.5 text-left group">
                            <span id="txt-centro" class="text-slate-600 font-medium">Seleccionar Centro...</span><i class="ph ph-caret-down text-slate-400"></i>
                        </button>
                        <input type="hidden" name="centro_id" id="input-centro-id" required>
                    </div>
                    <?php else: ?>
                        <div class="bg-white border border-slate-200 rounded-xl p-4 flex items-center shadow-sm">
                            <i class="ph-fill ph-buildings text-brand-500 mr-3 text-xl"></i>
                            <div>
                                <p class="text-xs text-slate-500 font-semibold uppercase">Centro Destino</p>
                                <p class="text-sm font-bold text-slate-800"><?= $usuario['centro_nombre'] ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">Consecutivo Inicial</label>
                            <input type="number" name="rango_inicio" id="val-inicio" required min="1" class="w-full bg-white border border-slate-200 rounded-xl p-3.5 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none font-mono text-lg font-bold text-slate-700" placeholder="Ej: 1000">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">Cantidad a Ingresar</label>
                            <input type="number" name="cantidad" id="val-cantidad" required min="1" class="w-full bg-white border border-slate-200 rounded-xl p-3.5 focus:border-brand-500 focus:ring-2 focus:ring-brand-200 outline-none font-mono text-lg font-bold text-brand-600" placeholder="Ej: 500">
                        </div>
                    </div>

                    <!-- Resumen visual dinámico -->
                    <div class="bg-brand-50 border border-brand-100 rounded-xl p-4 flex items-start">
                        <i class="ph-fill ph-info text-brand-500 text-xl mr-3 mt-0.5"></i>
                        <div>
                            <p class="text-sm text-brand-900">Se crearán precintos desde el consecutivo <strong class="font-mono bg-white px-1.5 py-0.5 rounded text-brand-700 shadow-sm" id="res-inicio">0</strong> hasta el <strong class="font-mono bg-white px-1.5 py-0.5 rounded text-brand-700 shadow-sm" id="res-fin">0</strong>.</p>
                            <p class="text-xs text-brand-600 mt-1 font-medium">El sistema verificará que ninguno exista previamente.</p>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-brand-600 text-white p-4 rounded-xl hover:bg-brand-700 font-bold shadow-lg shadow-brand-600/30 text-lg transition-all flex justify-center items-center">
                        <i class="ph-bold ph-check-circle mr-2 text-xl"></i> Confirmar Entrada
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODAL TRASLADO A ÁREA ================= -->
    <div id="modal-traslado" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center z-50 transition-opacity opacity-0">
        <div class="bg-white w-full max-w-lg rounded-3xl shadow-2xl overflow-hidden transform scale-95 transition-transform duration-300">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-gradient-to-r from-indigo-600 to-indigo-700">
                <h3 class="text-lg font-bold text-white flex items-center"><i class="ph-bold ph-truck mr-2 text-2xl"></i> Trasladar a Área Operativa</h3>
                <button onclick="toggleModal('modal-traslado')" class="text-white hover:bg-white/20 w-8 h-8 rounded-full flex items-center justify-center transition-colors"><i class="ph ph-x"></i></button>
            </div>
            
            <div class="p-6 bg-slate-50">
                <form action="controllers/StockController.php" method="POST" class="space-y-5">
                    <input type="hidden" name="accion" value="traslado">
                    
                    <?php if($usuario['rol'] == 'admin'): ?>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">1. Centro de Origen</label>
                        <button type="button" onclick="toggleModal('modal-select-centro-traslado')" class="w-full flex items-center justify-between bg-white border border-slate-200 rounded-xl p-3.5 text-left group">
                            <span id="txt-centro-traslado" class="text-slate-600 font-medium">Seleccionar Centro...</span><i class="ph ph-caret-down text-slate-400"></i>
                        </button>
                        <input type="hidden" name="centro_id" id="input-centro-traslado-id" required>
                    </div>
                    <?php else: ?>
                        <!-- Si es líder, origen fijo -->
                        <input type="hidden" name="centro_id" value="<?= $usuario['centro'] ?>">
                    <?php endif; ?>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">2. Área Destino</label>
                        <button type="button" onclick="abrirModalAreasDestino()" class="w-full flex items-center justify-between bg-white border border-slate-200 rounded-xl p-3.5 text-left group">
                            <span id="txt-area-destino" class="text-slate-600 font-medium">Seleccionar Área...</span><i class="ph ph-caret-down text-slate-400"></i>
                        </button>
                        <input type="hidden" name="area_id" id="input-area-destino-id" required>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">Consecutivo Inicial</label>
                            <input type="number" name="rango_inicio" id="val-inicio-traslado" required min="1" class="w-full bg-white border border-slate-200 rounded-xl p-3.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none font-mono text-lg font-bold text-slate-700" placeholder="Ej: 1000">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">Cantidad a Mover</label>
                            <input type="number" name="cantidad" id="val-cantidad-traslado" required min="1" class="w-full bg-white border border-slate-200 rounded-xl p-3.5 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none font-mono text-lg font-bold text-indigo-600" placeholder="Ej: 100">
                        </div>
                    </div>

                    <div class="bg-indigo-50 border border-indigo-100 rounded-xl p-4 flex items-start">
                        <i class="ph-fill ph-info text-indigo-500 text-xl mr-3 mt-0.5"></i>
                        <div>
                            <p class="text-sm text-indigo-900">Se moverán de bodega al área desde el <strong class="font-mono bg-white px-1.5 py-0.5 rounded text-indigo-700 shadow-sm" id="res-inicio-traslado">0</strong> hasta el <strong class="font-mono bg-white px-1.5 py-0.5 rounded text-indigo-700 shadow-sm" id="res-fin-traslado">0</strong>.</p>
                            <p class="text-xs text-indigo-600 mt-1 font-medium">El sistema verificará la disponibilidad exacta.</p>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-indigo-600 text-white p-4 rounded-xl hover:bg-indigo-700 font-bold shadow-lg shadow-indigo-600/30 text-lg transition-all flex justify-center items-center">
                        <i class="ph-bold ph-check-circle mr-2 text-xl"></i> Confirmar Traslado
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Seleccionar Área (Z-Index 60) -->
    <div id="modal-select-area" class="fixed inset-0 bg-slate-900/60 hidden items-center justify-center z-[60] transition-opacity opacity-0">
        <div class="bg-white w-full max-w-sm rounded-3xl p-5 transform scale-95 transition-transform duration-300">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-bold text-slate-800">Seleccionar Área</h3>
                <button onclick="toggleModal('modal-select-area')" class="w-8 h-8 rounded-full bg-slate-100 flex justify-center items-center"><i class="ph ph-x"></i></button>
            </div>
            <div class="max-h-72 overflow-y-auto pr-2" id="lista-areas-dinamica">
                <?php foreach($lista_areas as $a): ?>
                <label class="block mb-2 cursor-pointer area-item" data-centro="<?= $a['centro_id'] ?>">
                    <input type="radio" name="temp_area" class="peer sr-only" value="<?= $a['id'] ?>" data-name="<?= htmlspecialchars($a['nombre']) ?>" onchange="seleccionarArea(this)">
                    <div class="p-4 border-2 border-slate-100 rounded-xl peer-checked:bg-indigo-50 peer-checked:border-indigo-500 font-bold text-slate-700 peer-checked:text-indigo-700 transition-all flex items-center justify-between">
                        <div class="flex items-center">
                            <i class="ph-fill ph-tree-structure mr-2 text-slate-400 peer-checked:text-indigo-500"></i>
                            <?= htmlspecialchars($a['nombre']) ?>
                        </div>
                    </div>
                </label>
                <?php endforeach; ?>
                <?php if(empty($lista_areas)): ?>
                    <p class="text-sm text-slate-500 text-center py-4">No hay áreas disponibles.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if($usuario['rol'] == 'admin'): ?>
    <!-- Modal Seleccionar Centro para Traslado (Admin) -->
    <div id="modal-select-centro-traslado" class="fixed inset-0 bg-slate-900/60 hidden items-center justify-center z-[60] transition-opacity opacity-0">
        <div class="bg-white w-full max-w-sm rounded-3xl p-5 transform scale-95 transition-transform duration-300">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-bold text-slate-800">Centro Origen</h3>
                <button onclick="toggleModal('modal-select-centro-traslado')" class="w-8 h-8 rounded-full bg-slate-100 flex justify-center items-center"><i class="ph ph-x"></i></button>
            </div>
            <div class="max-h-72 overflow-y-auto pr-2">
                <?php foreach($lista_centros as $c): ?>
                <label class="block mb-2 cursor-pointer">
                    <input type="radio" name="temp_centro_tras" class="peer sr-only" value="<?= $c['id'] ?>" data-name="<?= htmlspecialchars($c['nombre']) ?>" onchange="seleccionarCentroTraslado(this)">
                    <div class="p-4 border-2 border-slate-100 rounded-xl peer-checked:bg-indigo-50 peer-checked:border-indigo-500 font-bold text-slate-700 peer-checked:text-indigo-700 transition-all">
                        <?= htmlspecialchars($c['nombre']) ?>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if($usuario['rol'] == 'admin'): ?>
    <!-- Modal Seleccionar Centro -->
    <div id="modal-select-centro" class="fixed inset-0 bg-slate-900/60 hidden items-center justify-center z-[60] transition-opacity opacity-0">
        <div class="bg-white w-full max-w-sm rounded-3xl p-5 transform scale-95 transition-transform duration-300">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-bold text-slate-800">Seleccionar Centro</h3>
                <button onclick="toggleModal('modal-select-centro')" class="w-8 h-8 rounded-full bg-slate-100 flex justify-center items-center"><i class="ph ph-x"></i></button>
            </div>
            <div class="max-h-72 overflow-y-auto pr-2">
                <?php foreach($lista_centros as $c): ?>
                <label class="block mb-2 cursor-pointer">
                    <input type="radio" name="temp_centro" class="peer sr-only" value="<?= $c['id'] ?>" data-name="<?= htmlspecialchars($c['nombre']) ?>" onchange="seleccionarCentro(this)">
                    <div class="p-4 border-2 border-slate-100 rounded-xl peer-checked:bg-brand-50 peer-checked:border-brand-500 font-bold text-slate-700 peer-checked:text-brand-700 transition-all">
                        <?= htmlspecialchars($c['nombre']) ?>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function toggleModal(id) {
            const m = document.getElementById(id); const c = m.children[0];
            if(m.classList.contains('hidden')) { m.classList.remove('hidden'); m.classList.add('flex'); setTimeout(() => { m.classList.remove('opacity-0'); c.classList.remove('scale-95'); c.classList.add('scale-100'); }, 10); } 
            else { m.classList.add('opacity-0'); c.classList.remove('scale-100'); c.classList.add('scale-95'); setTimeout(() => { m.classList.add('hidden'); m.classList.remove('flex'); }, 300); }
        }

        function seleccionarCentro(radio) {
            document.getElementById('txt-centro').textContent = radio.getAttribute('data-name');
            document.getElementById('txt-centro').classList.add('text-slate-900', 'font-black');
            document.getElementById('input-centro-id').value = radio.value;
            toggleModal('modal-select-centro');
        }

        // Lógica Matemática en Tiempo Real para el Modal
        const valInicio = document.getElementById('val-inicio');
        const valCantidad = document.getElementById('val-cantidad');
        const resInicio = document.getElementById('res-inicio');
        const resFin = document.getElementById('res-fin');

        function calcularRango() {
            let inicio = parseInt(valInicio.value) || 0;
            let cantidad = parseInt(valCantidad.value) || 0;
            
            resInicio.textContent = inicio;
            if (cantidad > 0) {
                resFin.textContent = (inicio + cantidad - 1);
            } else {
                resFin.textContent = inicio;
            }
        }

        valInicio.addEventListener('input', calcularRango);
        valCantidad.addEventListener('input', calcularRango);

        function seleccionarArea(radio) {
            document.getElementById('txt-area-destino').textContent = radio.getAttribute('data-name');
            document.getElementById('txt-area-destino').classList.add('text-slate-900', 'font-black');
            document.getElementById('input-area-destino-id').value = radio.value;
            toggleModal('modal-select-area');
        }

        <?php if($usuario['rol'] == 'admin'): ?>
        function seleccionarCentroTraslado(radio) {
            document.getElementById('txt-centro-traslado').textContent = radio.getAttribute('data-name');
            document.getElementById('txt-centro-traslado').classList.add('text-slate-900', 'font-black');
            document.getElementById('input-centro-traslado-id').value = radio.value;
            
            // Limpiar el área previamente seleccionada si cambia el centro
            document.getElementById('txt-area-destino').textContent = 'Seleccionar Área...';
            document.getElementById('txt-area-destino').classList.remove('text-slate-900', 'font-black');
            document.getElementById('input-area-destino-id').value = '';

            toggleModal('modal-select-centro-traslado');
        }
        <?php endif; ?>

        function abrirModalAreasDestino() {
            // Si es admin, debe haber elegido un centro primero para filtrar las áreas
            <?php if($usuario['rol'] == 'admin'): ?>
            const centroSeleccionado = document.getElementById('input-centro-traslado-id').value;
            if(!centroSeleccionado) {
                alert("Por favor, selecciona primero el Centro de Origen.");
                return;
            }
            // Filtrar visualmente la lista de áreas según el centro
            const areas = document.querySelectorAll('.area-item');
            areas.forEach(area => {
                if(area.getAttribute('data-centro') === centroSeleccionado) {
                    area.style.display = 'block';
                } else {
                    area.style.display = 'none';
                }
            });
            <?php endif; ?>
            
            toggleModal('modal-select-area');
        }

        // Lógica Matemática Traslado
        const valInicioTraslado = document.getElementById('val-inicio-traslado');
        const valCantidadTraslado = document.getElementById('val-cantidad-traslado');
        const resInicioTraslado = document.getElementById('res-inicio-traslado');
        const resFinTraslado = document.getElementById('res-fin-traslado');

        function calcularRangoTraslado() {
            let inicio = parseInt(valInicioTraslado.value) || 0;
            let cantidad = parseInt(valCantidadTraslado.value) || 0;
            resInicioTraslado.textContent = inicio;
            resFinTraslado.textContent = cantidad > 0 ? (inicio + cantidad - 1) : inicio;
        }

        valInicioTraslado.addEventListener('input', calcularRangoTraslado);
        valCantidadTraslado.addEventListener('input', calcularRangoTraslado);
    </script>
</body>
</html>