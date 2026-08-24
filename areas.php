<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['rol'] != 'admin' && $_SESSION['rol'] != 'lider')) {
    header("Location: index.php");
    exit();
}

$usuario = [
    'nombre' => $_SESSION['nombre'],
    'identificacion' => $_SESSION['user_id'],
    'rol' => $_SESSION['rol'],
    'centro_nombre' => $_SESSION['centro_nombre']
];
$titulo_pagina = "Gestión de Áreas";

$database = new Database();
$conn = $database->getConnection();

// Si es admin ve todas las áreas, si es lider solo las de su centro
if ($usuario['rol'] == 'admin') {
    $query_areas = "SELECT a.*, c.nombre as centro_nombre FROM areas a JOIN centros c ON a.centro_id = c.id ORDER BY a.id DESC";
    $stmt_areas = $conn->query($query_areas);
    
    // Obtener centros para el modal (solo Admin)
    $stmt_centros = $conn->query("SELECT id, nombre FROM centros WHERE estado = 1 ORDER BY nombre ASC");
    $lista_centros = $stmt_centros->fetchAll(PDO::FETCH_ASSOC);
} else {
    $query_areas = "SELECT a.*, c.nombre as centro_nombre FROM areas a JOIN centros c ON a.centro_id = c.id WHERE a.centro_id = :centro_id ORDER BY a.id DESC";
    $stmt_areas = $conn->prepare($query_areas);
    $stmt_areas->execute([':centro_id' => $_SESSION['centro_id']]);
}
$lista_areas = $stmt_areas->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Áreas - Sidertech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Poppins', sans-serif; } </style>
    <script>
    tailwind.config = {
        theme: { extend: { colors: { brand: { 900: '#0f172a', 800: '#1e293b', 700: '#334155', 600: '#2563eb', 500: '#3b82f6', 400: '#60a5fa', 100: '#dbeafe' } } } }
    }
    </script>
</head>
<body class="bg-slate-50 text-slate-800 h-screen flex overflow-hidden">

    <?php include 'layouts/sidebar.php'; ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-slate-50/50">
        <?php include 'layouts/topbar.php'; ?>

        <div class="p-8 max-w-7xl mx-auto w-full flex-1 overflow-y-auto">
            
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="bg-emerald-100 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6 flex items-center">
                    <i class="ph-fill ph-check-circle mr-2 text-xl"></i> <?= $_SESSION['mensaje'] ?>
                </div>
                <?php unset($_SESSION['mensaje']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-rose-100 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl mb-6 flex items-center">
                    <i class="ph-fill ph-warning-circle mr-2 text-xl"></i> <?= $_SESSION['error'] ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="flex mb-6">
                <button onclick="abrirModalArea('crear')" class="flex items-center px-5 py-3 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 shadow-lg shadow-emerald-600/30 transition-all font-medium">
                    <i class="ph ph-tree-structure text-xl mr-2"></i> Nueva Área
                </button>
            </div>

            <!-- Tabla de Áreas -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden">
                <div class="overflow-x-auto p-4">
                    <table class="w-full text-left text-sm text-slate-600 border-separate border-spacing-y-2">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Nombre del Área</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Centro Asignado</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Estado</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lista_areas as $a): ?>
                            <tr class="group bg-slate-50 hover:bg-emerald-50/50 transition-colors rounded-xl">
                                <td class="px-4 py-4 rounded-l-xl font-bold text-slate-800"><?= htmlspecialchars($a['nombre']) ?></td>
                                <td class="px-4 py-4 text-slate-600">
                                    <div class="flex items-center">
                                        <i class="ph-fill ph-buildings text-slate-400 mr-2"></i> <?= htmlspecialchars($a['centro_nombre']) ?>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <?php if ($a['estado']): ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Activa</span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Inactiva</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-4 rounded-r-xl text-right">
                                    <button onclick="abrirModalArea('editar', <?= $a['id'] ?>, '<?= htmlspecialchars(addslashes($a['nombre'])) ?>', '<?= $a['centro_id'] ?>', '<?= htmlspecialchars(addslashes($a['centro_nombre'])) ?>')" class="text-slate-400 hover:text-emerald-600 p-2 transition-colors">
                                        <i class="ph ph-pencil-simple text-xl"></i>
                                    </button>
                                    <form action="controllers/AreaController.php" method="POST" class="inline-block" onsubmit="return confirm('¿Estás seguro de eliminar esta área?');">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="area_id" value="<?= $a['id'] ?>">
                                        <button type="submit" class="text-slate-400 hover:text-rose-600 p-2 transition-colors">
                                            <i class="ph ph-trash text-xl"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($lista_areas)): ?>
                                <tr><td colspan="4" class="text-center py-6 text-slate-500">No hay áreas registradas.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Formulario Área -->
    <div id="modal-form-area" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center z-50 transition-opacity opacity-0">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl overflow-hidden transform scale-95 transition-transform duration-300">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center">
                <h3 id="modal-titulo-area" class="text-lg font-bold text-slate-800 flex items-center">
                    <i class="ph-fill ph-tree-structure text-emerald-500 mr-2 text-2xl"></i> Nueva Área
                </h3>
                <button type="button" onclick="toggleModal('modal-form-area')" class="text-slate-400 hover:bg-slate-100 w-8 h-8 rounded-full flex items-center justify-center transition-colors"><i class="ph ph-x"></i></button>
            </div>
            <div class="p-6">
                <form action="controllers/AreaController.php" method="POST" class="space-y-5">
                    <input type="hidden" name="accion" id="input-accion-area" value="crear">
                    <input type="hidden" name="area_id" id="input-area-id" value="">
                    
                    <?php if($usuario['rol'] == 'admin'): ?>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Pertenece al Centro</label>
                        <button type="button" onclick="toggleModal('modal-select-centro')" class="w-full flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl p-3.5 hover:bg-slate-100 hover:border-slate-300 transition-all text-left group">
                            <span id="txt-centro-seleccionado" class="text-slate-600 font-medium">Seleccionar Centro...</span>
                            <i class="ph ph-caret-down text-slate-400 group-hover:text-slate-600 text-lg"></i>
                        </button>
                        <input type="hidden" name="centro_id" id="input-centro-id" required>
                    </div>
                    <?php else: ?>
                    <div class="bg-slate-50 border border-slate-100 rounded-xl p-3.5 mb-2 flex items-center">
                        <i class="ph-fill ph-buildings text-slate-400 mr-2 text-lg"></i>
                        <span class="text-sm font-semibold text-slate-700">Creando en: <?= $usuario['centro_nombre'] ?></span>
                    </div>
                    <?php endif; ?>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Nombre del Área</label>
                        <input type="text" name="nombre" id="input-nombre-area" required 
                               oninput="this.value = this.value.toUpperCase()" 
                               class="w-full uppercase bg-slate-50 border border-slate-200 rounded-xl p-3.5 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none transition-all" 
                               placeholder="EJ: EMPAQUE">
                    </div>
                    <button type="submit" id="btn-submit-area" class="w-full bg-slate-900 text-white p-3.5 rounded-xl hover:bg-emerald-600 transition-colors font-semibold shadow-md mt-2">Guardar Área</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Seleccionar Centro (Solo para Admin, z-index 60) -->
    <?php if($usuario['rol'] == 'admin'): ?>
    <div id="modal-select-centro" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md hidden items-center justify-center z-[60] transition-opacity opacity-0">
        <div class="bg-white w-full max-w-sm rounded-3xl shadow-2xl overflow-hidden transform scale-95 transition-transform duration-300 border border-slate-200">
            <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="font-bold text-slate-800">Seleccionar Centro</h3>
                <button onclick="toggleModal('modal-select-centro')" class="w-8 h-8 flex items-center justify-center rounded-full bg-slate-200 text-slate-500 hover:bg-slate-300 transition-colors"><i class="ph ph-x"></i></button>
            </div>
            <div class="p-5 max-h-96 overflow-y-auto space-y-3">
                <?php foreach($lista_centros as $c): ?>
                <label class="cursor-pointer block relative">
                    <input type="radio" name="temp_centro" class="peer sr-only" value="<?= $c['id'] ?>" data-name="<?= htmlspecialchars($c['nombre']) ?>" onchange="seleccionarCentro(this)">
                    <div class="p-4 border-2 border-slate-100 rounded-2xl peer-checked:border-emerald-500 peer-checked:bg-emerald-50 hover:border-slate-300 hover:bg-slate-50 transition-all flex items-center">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-500 flex items-center justify-center mr-3 peer-checked:bg-emerald-600 peer-checked:text-white transition-colors">
                            <i class="ph-fill ph-buildings text-xl"></i>
                        </div>
                        <div>
                            <p class="font-bold text-slate-800 peer-checked:text-emerald-700 text-sm"><?= htmlspecialchars($c['nombre']) ?></p>
                        </div>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function toggleModal(id) {
            const modal = document.getElementById(id);
            const content = modal.children[0];
            if (modal.classList.contains('hidden')) {
                modal.classList.remove('hidden'); modal.classList.add('flex');
                setTimeout(() => { modal.classList.remove('opacity-0'); content.classList.remove('scale-95'); content.classList.add('scale-100'); }, 10);
            } else {
                modal.classList.add('opacity-0'); content.classList.remove('scale-100'); content.classList.add('scale-95');
                setTimeout(() => { modal.classList.add('hidden'); modal.classList.remove('flex'); }, 300);
            }
        }

        function abrirModalArea(modo, id = null, nombre = '', centro_id = '', centro_nombre = '') {
            const titulo = document.getElementById('modal-titulo-area');
            const inputAccion = document.getElementById('input-accion-area');
            const inputId = document.getElementById('input-area-id');
            const inputNombre = document.getElementById('input-nombre-area');
            const btnSubmit = document.getElementById('btn-submit-area');
            
            // Si es admin, actualizar el botón de selección de centro
            const txtCentro = document.getElementById('txt-centro-seleccionado');
            const inputCentro = document.getElementById('input-centro-id');

            if (modo === 'editar') {
                titulo.innerHTML = '<i class="ph-fill ph-pencil-simple text-emerald-500 mr-2 text-2xl"></i> Editar Área';
                inputAccion.value = 'editar';
                inputId.value = id;
                inputNombre.value = nombre;
                btnSubmit.textContent = 'Actualizar Área';
                
                if(txtCentro) {
                    txtCentro.textContent = centro_nombre;
                    txtCentro.classList.add('text-slate-900', 'font-bold');
                    inputCentro.value = centro_id;
                }
            } else {
                titulo.innerHTML = '<i class="ph-fill ph-tree-structure text-emerald-500 mr-2 text-2xl"></i> Nueva Área';
                inputAccion.value = 'crear';
                inputId.value = '';
                inputNombre.value = '';
                btnSubmit.textContent = 'Guardar Área';
                
                if(txtCentro) {
                    txtCentro.textContent = 'Seleccionar Centro...';
                    txtCentro.classList.remove('text-slate-900', 'font-bold');
                    inputCentro.value = '';
                }
            }
            
            toggleModal('modal-form-area');
        }

        function seleccionarCentro(radioInput) {
            const val = radioInput.value;
            const name = radioInput.getAttribute('data-name');
            document.getElementById('txt-centro-seleccionado').textContent = name;
            document.getElementById('txt-centro-seleccionado').classList.add('text-slate-900', 'font-bold');
            document.getElementById('input-centro-id').value = val;
            setTimeout(() => toggleModal('modal-select-centro'), 200);
        }
    </script>
</body>
</html>