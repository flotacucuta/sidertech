<?php
session_start();
require_once 'config/database.php';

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
$titulo_pagina = "Gestión de Personal";

$database = new Database();
$conn = $database->getConnection();

if ($usuario['rol'] == 'admin') {
    $query = "SELECT u.*, c.nombre as centro_nombre FROM usuarios u LEFT JOIN centros c ON u.centro_id = c.id ORDER BY u.fecha_creacion DESC";
    $stmt_usuarios = $conn->query($query);
    
    $stmt_centros = $conn->query("SELECT id, nombre FROM centros WHERE estado = 1");
    $lista_centros = $stmt_centros->fetchAll(PDO::FETCH_ASSOC);
} else {
    $query = "SELECT u.*, c.nombre as centro_nombre FROM usuarios u LEFT JOIN centros c ON u.centro_id = c.id WHERE u.centro_id = :centro_id ORDER BY u.fecha_creacion DESC";
    $stmt_usuarios = $conn->prepare($query);
    $stmt_usuarios->execute([':centro_id' => $_SESSION['centro_id']]);
}
$lista_usuarios = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);

$roles = [
    ['id' => 'usuario', 'nombre' => 'Usuario Estándar', 'desc' => 'Operador de áreas'],
    ['id' => 'lider', 'nombre' => 'Líder de Centro', 'desc' => 'Gestor de sede'],
    ['id' => 'admin', 'nombre' => 'Administrador', 'desc' => 'Acceso global']
];

// Mapa para mostrar nombres bonitos en JavaScript
$roles_nombres = array_column($roles, 'nombre', 'id');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios - Sidertech</title>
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
            
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="bg-emerald-100 text-emerald-700 px-4 py-3 rounded-xl mb-6 flex items-center"><i class="ph-fill ph-check-circle mr-2 text-xl"></i> <?= $_SESSION['mensaje'] ?></div>
                <?php unset($_SESSION['mensaje']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-rose-100 text-rose-700 px-4 py-3 rounded-xl mb-6 flex items-center"><i class="ph-fill ph-warning-circle mr-2 text-xl"></i> <?= $_SESSION['error'] ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="flex mb-6">
                <button onclick="abrirModalUsuario('crear')" class="flex items-center px-5 py-3 bg-brand-600 text-white rounded-xl hover:bg-brand-700 shadow-lg font-medium transition-colors">
                    <i class="ph ph-user-plus text-xl mr-2"></i> Nuevo Personal
                </button>
            </div>

            <div class="bg-white rounded-3xl border border-slate-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden">
                <div class="overflow-x-auto p-4">
                    <table class="w-full text-left text-sm text-slate-600 border-separate border-spacing-y-2">
                        <thead>
                            <tr>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Cédula</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Nombre Completo</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Rol</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase">Centro</th>
                                <th class="px-4 py-3 font-semibold text-xs text-slate-400 uppercase text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lista_usuarios as $u): ?>
                            <tr class="group bg-slate-50 hover:bg-brand-50/50 transition-colors rounded-xl">
                                <td class="px-4 py-4 rounded-l-xl font-mono text-slate-500"><?= $u['identificacion'] ?></td>
                                <td class="px-4 py-4 font-bold text-slate-800"><?= htmlspecialchars($u['nombre']) ?></td>
                                <td class="px-4 py-4 uppercase text-xs font-bold text-brand-600"><?= $roles_nombres[$u['rol']] ?? $u['rol'] ?></td>
                                <td class="px-4 py-4 text-slate-500"><?= htmlspecialchars($u['centro_nombre'] ?? 'Global') ?></td>
                                <td class="px-4 py-4 rounded-r-xl text-right">
                                    <!-- Botón Editar -->
                                    <button onclick="abrirModalUsuario('editar', '<?= $u['identificacion'] ?>', '<?= htmlspecialchars(addslashes($u['nombre'])) ?>', '<?= $u['rol'] ?>', '<?= $roles_nombres[$u['rol']] ?? $u['rol'] ?>', '<?= $u['centro_id'] ?>', '<?= htmlspecialchars(addslashes($u['centro_nombre'] ?? '')) ?>')" class="text-slate-400 hover:text-brand-600 p-2 transition-colors">
                                        <i class="ph ph-pencil-simple text-xl"></i>
                                    </button>

                                    <!-- Formulario Eliminar -->
                                    <form action="controllers/UsuarioController.php" method="POST" class="inline-block" onsubmit="return confirm('¿Eliminar usuario permanentemente?');">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="identificacion" value="<?= $u['identificacion'] ?>">
                                        <button type="submit" class="text-slate-400 hover:text-rose-600 p-2 transition-colors"><i class="ph ph-trash text-xl"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Modal Formulario Usuario -->
    <div id="modal-form-usuario" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm hidden items-center justify-center z-50 transition-opacity opacity-0">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl overflow-hidden transform scale-95 transition-transform duration-300">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center">
                <h3 id="modal-titulo-usuario" class="text-lg font-bold text-slate-800 flex items-center">
                    <i class="ph-fill ph-user-plus text-brand-500 mr-2 text-2xl"></i> Registro de Personal
                </h3>
                <button onclick="toggleModal('modal-form-usuario')" class="text-slate-400 hover:bg-slate-100 w-8 h-8 rounded-full flex items-center justify-center transition-colors"><i class="ph ph-x"></i></button>
            </div>
            <div class="p-6">
                <form action="controllers/UsuarioController.php" method="POST" class="space-y-4">
                    <input type="hidden" name="accion" id="input-accion-usuario" value="crear">
                    
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">Cédula</label>
                        <input type="number" name="identificacion" id="input-identificacion" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 focus:border-brand-500 outline-none transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">Nombre Completo</label>
                        <input type="text" name="nombre" id="input-nombre" required oninput="this.value = this.value.toUpperCase()" class="w-full uppercase bg-slate-50 border border-slate-200 rounded-xl p-3 focus:border-brand-500 outline-none transition-all">
                    </div>
                    
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">Contraseña</label>
                        <input type="password" name="password" id="input-password" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 focus:border-brand-500 outline-none transition-all" placeholder="Ingrese una contraseña">
                    </div>

                    <?php if($usuario['rol'] == 'admin'): ?>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">Centro Asignado</label>
                        <button type="button" onclick="toggleModal('modal-select-centro')" class="w-full flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl p-3 text-left group transition-all">
                            <span id="txt-centro" class="text-slate-600">Seleccionar Centro...</span><i class="ph ph-caret-down text-slate-400 group-hover:text-slate-600"></i>
                        </button>
                        <input type="hidden" name="centro_id" id="input-centro-id">
                    </div>
                    <?php endif; ?>

                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase mb-2">Rol del Usuario</label>
                        <button type="button" onclick="toggleModal('modal-select-rol')" class="w-full flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl p-3 text-left group transition-all">
                            <span id="txt-rol" class="text-slate-600">Seleccionar Rol...</span><i class="ph ph-caret-down text-slate-400 group-hover:text-slate-600"></i>
                        </button>
                        <input type="hidden" name="rol_id" id="input-rol-id" required>
                    </div>

                    <button type="submit" id="btn-submit-usuario" class="w-full bg-brand-600 text-white p-3.5 rounded-xl hover:bg-brand-700 font-bold mt-4 shadow-lg shadow-brand-600/30 transition-all">Guardar Usuario</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Roles (Z-Index 60) -->
    <div id="modal-select-rol" class="fixed inset-0 bg-slate-900/60 hidden items-center justify-center z-[60] transition-opacity opacity-0">
        <div class="bg-white w-full max-w-sm rounded-3xl p-5 transform scale-95 transition-transform duration-300">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-bold text-slate-800">Seleccionar Rol</h3>
                <button onclick="toggleModal('modal-select-rol')" class="w-8 h-8 rounded-full bg-slate-100 flex justify-center items-center"><i class="ph ph-x"></i></button>
            </div>
            <?php foreach($roles as $r): if($usuario['rol'] != 'admin' && $r['id'] != 'usuario') continue; ?>
            <label class="block mb-2 cursor-pointer">
                <input type="radio" name="temp_rol" class="peer sr-only" value="<?= $r['id'] ?>" data-name="<?= $r['nombre'] ?>" onchange="seleccionarDato('rol', this)">
                <div class="p-4 border-2 border-slate-100 rounded-xl peer-checked:bg-brand-50 peer-checked:border-brand-500 font-bold text-slate-700 peer-checked:text-brand-700 transition-all flex items-center justify-between">
                    <?= $r['nombre'] ?>
                    <i class="ph-fill ph-check-circle text-xl opacity-0 peer-checked:opacity-100 text-brand-500"></i>
                </div>
            </label>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if($usuario['rol'] == 'admin'): ?>
    <!-- Modal Centros (Z-Index 60) -->
    <div id="modal-select-centro" class="fixed inset-0 bg-slate-900/60 hidden items-center justify-center z-[60] transition-opacity opacity-0">
        <div class="bg-white w-full max-w-sm rounded-3xl p-5 transform scale-95 transition-transform duration-300">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-bold text-slate-800">Seleccionar Centro</h3>
                <button onclick="toggleModal('modal-select-centro')" class="w-8 h-8 rounded-full bg-slate-100 flex justify-center items-center"><i class="ph ph-x"></i></button>
            </div>
            <?php foreach($lista_centros as $c): ?>
            <label class="block mb-2 cursor-pointer">
                <input type="radio" name="temp_centro" class="peer sr-only" value="<?= $c['id'] ?>" data-name="<?= htmlspecialchars($c['nombre']) ?>" onchange="seleccionarDato('centro', this)">
                <div class="p-4 border-2 border-slate-100 rounded-xl peer-checked:bg-brand-50 peer-checked:border-brand-500 font-bold text-slate-700 peer-checked:text-brand-700 transition-all flex items-center justify-between">
                    <?= htmlspecialchars($c['nombre']) ?>
                    <i class="ph-fill ph-check-circle text-xl opacity-0 peer-checked:opacity-100 text-brand-500"></i>
                </div>
            </label>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function toggleModal(id) {
            const m = document.getElementById(id); const c = m.children[0];
            if(m.classList.contains('hidden')) { m.classList.remove('hidden'); m.classList.add('flex'); setTimeout(() => { m.classList.remove('opacity-0'); c.classList.remove('scale-95'); c.classList.add('scale-100'); }, 10); } 
            else { m.classList.add('opacity-0'); c.classList.remove('scale-100'); c.classList.add('scale-95'); setTimeout(() => { m.classList.add('hidden'); m.classList.remove('flex'); }, 300); }
        }
        
        function abrirModalUsuario(modo, id = '', nombre = '', rol_id = '', rol_nombre = '', centro_id = '', centro_nombre = '') { 
            const titulo = document.getElementById('modal-titulo-usuario');
            const inputAccion = document.getElementById('input-accion-usuario');
            const inputId = document.getElementById('input-identificacion');
            const inputNombre = document.getElementById('input-nombre');
            const inputPass = document.getElementById('input-password');
            const btnSubmit = document.getElementById('btn-submit-usuario');
            
            const txtRol = document.getElementById('txt-rol');
            const inputRol = document.getElementById('input-rol-id');
            const txtCentro = document.getElementById('txt-centro');
            const inputCentro = document.getElementById('input-centro-id');

            inputAccion.value = modo;

            if (modo === 'editar') {
                titulo.innerHTML = '<i class="ph-fill ph-pencil-simple text-brand-500 mr-2 text-2xl"></i> Editar Personal';
                btnSubmit.textContent = 'Actualizar Usuario';
                
                // Cédula: Llenar y bloquear
                inputId.value = id;
                inputId.readOnly = true;
                inputId.classList.add('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
                
                // Nombre
                inputNombre.value = nombre;
                
                // Contraseña: Hacerla opcional
                inputPass.required = false;
                inputPass.placeholder = "Dejar en blanco para no cambiar";

                // Rol
                txtRol.textContent = rol_nombre;
                txtRol.classList.add('font-bold', 'text-slate-900');
                inputRol.value = rol_id;

                // Centro (Solo visible para Admin)
                if(txtCentro) {
                    txtCentro.textContent = centro_nombre || 'Global (Sin centro)';
                    txtCentro.classList.add('font-bold', 'text-slate-900');
                    inputCentro.value = centro_id;
                }

            } else {
                titulo.innerHTML = '<i class="ph-fill ph-user-plus text-brand-500 mr-2 text-2xl"></i> Registro de Personal';
                btnSubmit.textContent = 'Guardar Usuario';
                
                // Limpiar campos
                inputId.value = '';
                inputId.readOnly = false;
                inputId.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
                
                inputNombre.value = '';
                
                // Contraseña requerida
                inputPass.required = true;
                inputPass.placeholder = "Ingrese una contraseña";

                txtRol.textContent = 'Seleccionar Rol...';
                txtRol.classList.remove('font-bold', 'text-slate-900');
                inputRol.value = '';

                if(txtCentro) {
                    txtCentro.textContent = 'Seleccionar Centro...';
                    txtCentro.classList.remove('font-bold', 'text-slate-900');
                    inputCentro.value = '';
                }
            }
            toggleModal('modal-form-usuario'); 
        }

        function seleccionarDato(tipo, radio) {
            document.getElementById('txt-' + tipo).textContent = radio.getAttribute('data-name');
            document.getElementById('txt-' + tipo).classList.add('font-bold', 'text-slate-900');
            document.getElementById('input-' + tipo + '-id').value = radio.value;
            toggleModal('modal-select-' + tipo);
        }
    </script>
</body>
</html>