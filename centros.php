<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'admin') {
    header("Location: index.php");
    exit();
}

$usuario = [
    'nombre' => $_SESSION['nombre'],
    'identificacion' => $_SESSION['user_id'],
    'rol' => $_SESSION['rol'],
    'centro_nombre' => $_SESSION['centro_nombre']
];
$titulo_pagina = "Gestión de Centros";

// Consultar centros reales de la BD
$database = new Database();
$conn = $database->getConnection();
$stmt = $conn->query("SELECT * FROM centros ORDER BY id DESC");
$lista_centros = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Centros - Sidertech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style> body { font-family: 'Poppins', sans-serif; } </style>
    <script>
    tailwind.config = {
        theme: { 
            extend: { 
                colors: { 
                    brand: { 
                        900: '#0f172a', 
                        800: '#1e293b', 
                        700: '#334155', 
                        600: '#2563eb', 
                        500: '#3b82f6', 
                        400: '#60a5fa',
                        100: '#dbeafe' 
                    } 
                } 
            } 
        }
    }
</script>
</head>
<body class="bg-slate-50 text-slate-800 h-screen flex overflow-hidden">

    <?php include 'layouts/sidebar.php'; ?>

    <main class="flex-1 flex flex-col h-screen overflow-hidden bg-slate-50/50">
        <?php include 'layouts/topbar.php'; ?>

        <div class="p-8 max-w-7xl mx-auto w-full flex-1 overflow-y-auto">
            
            <!-- Mostrar Alertas de Éxito/Error -->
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

            <!-- Botón Nuevo Centro -->
            <div class="flex mb-6">
                <!-- Se llama a la función para abrir el modal en modo "crear" -->
                <button onclick="abrirModalCentro('crear')" class="flex items-center px-5 py-3 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 shadow-lg shadow-indigo-600/30 transition-all font-medium">
                    <i class="ph ph-buildings text-xl mr-2"></i> Nuevo Centro
                </button>
            </div>

            <!-- Tabla de Centros -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden">
                <div class="overflow-x-auto p-4">
                    <table class="w-full text-left text-sm text-slate-600 border-separate border-spacing-y-2">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">ID</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Nombre del Centro</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Estado</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lista_centros as $c): ?>
                            <tr class="group bg-slate-50 hover:bg-indigo-50/50 transition-colors rounded-xl">
                                <td class="px-4 py-4 rounded-l-xl font-mono text-slate-500">#<?= $c['id'] ?></td>
                                <td class="px-4 py-4 font-bold text-slate-800"><?= htmlspecialchars($c['nombre']) ?></td>
                                <td class="px-4 py-4">
                                    <?php if ($c['estado']): ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Activo</span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-4 rounded-r-xl text-right">
                                    <!-- Botón Editar -->
                                    <button onclick="abrirModalCentro('editar', <?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['nombre'])) ?>')" class="text-slate-400 hover:text-indigo-600 p-2 transition-colors" title="Editar Centro">
                                        <i class="ph ph-pencil-simple text-xl"></i>
                                    </button>
                                    
                                    <!-- Formulario para Eliminar (oculto) -->
                                    <form action="controllers/CentroController.php" method="POST" class="inline-block" onsubmit="return confirm('¿Estás seguro de que deseas eliminar este centro? Esta acción no se puede deshacer.');">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="centro_id" value="<?= $c['id'] ?>">
                                        <button type="submit" class="text-slate-400 hover:text-rose-600 p-2 transition-colors" title="Eliminar Centro">
                                            <i class="ph ph-trash text-xl"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($lista_centros)): ?>
                                <tr><td colspan="4" class="text-center py-6 text-slate-500">No hay centros registrados.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Formulario Centro (Sirve para Crear y Editar) -->
    <div id="modal-form-centro" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center z-50 transition-opacity opacity-0">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl overflow-hidden transform scale-95 transition-transform duration-300">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center">
                <h3 id="modal-titulo" class="text-lg font-bold text-slate-800 flex items-center">
                    <i class="ph-fill ph-buildings text-indigo-500 mr-2 text-2xl"></i> Nuevo Centro
                </h3>
                <button type="button" onclick="toggleModal('modal-form-centro')" class="text-slate-400 hover:bg-slate-100 w-8 h-8 rounded-full flex items-center justify-center transition-colors"><i class="ph ph-x"></i></button>
            </div>
            <div class="p-6">
                <form action="controllers/CentroController.php" method="POST" class="space-y-5">
                    <!-- Campo oculto para saber si es crear o editar -->
                    <input type="hidden" name="accion" id="input-accion" value="crear">
                    <input type="hidden" name="centro_id" id="input-centro-id" value="">
                    
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Nombre del Centro</label>
                        <input type="text" name="nombre" id="input-nombre" required 
                               oninput="this.value = this.value.toUpperCase()" 
                               class="w-full uppercase bg-slate-50 border border-slate-200 rounded-xl p-3.5 focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none transition-all" 
                               placeholder="EJ: SEDE NORTE">
                    </div>
                    <button type="submit" id="btn-submit" class="w-full bg-slate-900 text-white p-3.5 rounded-xl hover:bg-indigo-600 transition-colors font-semibold shadow-md mt-2">Guardar Centro</button>
                </form>
            </div>
        </div>
    </div>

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

        // Función para preparar el modal dependiendo de la acción
        function abrirModalCentro(modo, id = null, nombre = '') {
            const titulo = document.getElementById('modal-titulo');
            const inputAccion = document.getElementById('input-accion');
            const inputId = document.getElementById('input-centro-id');
            const inputNombre = document.getElementById('input-nombre');
            const btnSubmit = document.getElementById('btn-submit');

            if (modo === 'editar') {
                titulo.innerHTML = '<i class="ph-fill ph-pencil-simple text-indigo-500 mr-2 text-2xl"></i> Editar Centro';
                inputAccion.value = 'editar';
                inputId.value = id;
                inputNombre.value = nombre;
                btnSubmit.textContent = 'Actualizar Centro';
            } else {
                titulo.innerHTML = '<i class="ph-fill ph-buildings text-indigo-500 mr-2 text-2xl"></i> Nuevo Centro';
                inputAccion.value = 'crear';
                inputId.value = '';
                inputNombre.value = '';
                btnSubmit.textContent = 'Guardar Centro';
            }
            
            toggleModal('modal-form-centro');
        }
    </script>
</body>
</html>