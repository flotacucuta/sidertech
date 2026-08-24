<?php
session_start();
require_once 'config/database.php';

// Validar que el usuario esté logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$usuario = [
    'nombre' => $_SESSION['nombre'],
    'identificacion' => $_SESSION['user_id'],
    'rol' => $_SESSION['rol'],
    'centro_id' => $_SESSION['centro_id'],
    'centro_nombre' => $_SESSION['centro_nombre']
];

$database = new Database();
$conn = $database->getConnection();

// --- CONSULTAS DE STOCK REAL ---
$stmt = $conn->prepare("SELECT COUNT(*) FROM precintos WHERE centro_id = :centro_id AND estado = 'bodega'");
$stmt->execute([':centro_id' => $usuario['centro_id']]);
$stock_bodega = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM precintos WHERE centro_id = :centro_id AND estado = 'area'");
$stmt->execute([':centro_id' => $usuario['centro_id']]);
$stock_areas = $stmt->fetchColumn();

$stock_total = $stock_bodega + $stock_areas;

// Detalle por área
$query_detalle = "SELECT a.id, a.nombre, COUNT(p.numero) as cantidad FROM areas a LEFT JOIN precintos p ON a.id = p.area_id AND p.estado = 'area' WHERE a.centro_id = :centro_id AND a.estado = 1 GROUP BY a.id, a.nombre ORDER BY cantidad DESC, a.nombre ASC";
$stmt_detalle = $conn->prepare($query_detalle);
$stmt_detalle->execute([':centro_id' => $usuario['centro_id']]);
$detalle_areas = $stmt_detalle->fetchAll(PDO::FETCH_ASSOC);

// Si es admin, cargar centros
if ($usuario['rol'] == 'admin') {
    $lista_centros = $conn->query("SELECT id, nombre FROM centros WHERE estado = 1")->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sidertech - Operaciones</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Poppins', sans-serif; } 
        input[type=number]::-webkit-inner-spin-button, 
        input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
        
        /* Animaciones para las páginas del Wizard */
        .page-enter { animation: fadeSlideIn 0.4s ease-out forwards; }
        @keyframes fadeSlideIn {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }
    </style>
    <script>
    tailwind.config = { theme: { extend: { colors: { brand: { 900: '#0a0f1c', 800: '#111827', 700: '#1f2937', 600: '#2563eb', 500: '#3b82f6', 400: '#60a5fa' } } } } }
    </script>
</head>
<body class="bg-slate-50 text-slate-800 h-screen flex flex-col overflow-hidden">

    <!-- HEADER TECNOLÓGICO MINIMALISTA -->
    <header class="bg-brand-900 text-white border-b border-brand-800 px-6 py-4 flex justify-between items-center shrink-0 z-20 shadow-lg">
        <div class="flex items-center">
            <div class="w-10 h-10 bg-gradient-to-tr from-brand-600 to-brand-400 rounded-xl flex items-center justify-center mr-3 shadow-[0_0_15px_rgba(59,130,246,0.4)]">
                <i class="ph-fill ph-radar text-xl text-white"></i>
            </div>
            <div>
                <h1 class="text-lg font-black tracking-widest leading-none">SIDERTECH</h1>
                <p class="text-[10px] text-brand-400 uppercase tracking-[0.2em] mt-0.5 font-semibold">Terminal Operativo</p>
            </div>
        </div>

        <div class="flex flex-col items-center justify-center absolute left-1/2 transform -translate-x-1/2 hidden md:flex">
            <p class="text-sm font-bold text-white"><i class="ph-fill ph-user text-brand-500 mr-1"></i> <?= $usuario['nombre'] ?></p>
            <div class="flex items-center text-[10px] uppercase tracking-widest font-bold mt-1">
                <span class="text-brand-400 mr-2 border border-brand-400/30 bg-brand-400/10 px-2 py-0.5 rounded-md"><?= $usuario['rol'] ?></span>
                <span class="text-slate-400"><i class="ph-fill ph-buildings mr-1"></i> <?= $usuario['centro_nombre'] ?></span>
            </div>
        </div>
        
        <div class="flex items-center space-x-3">
            <?php if($usuario['rol'] == 'admin' || $usuario['rol'] == 'lider'): ?>
                <a href="admin.php" class="w-10 h-10 rounded-full flex items-center justify-center bg-brand-800 text-brand-400 hover:text-white hover:bg-brand-700 hover:shadow-[0_0_10px_rgba(59,130,246,0.3)] transition-all border border-brand-700">
                    <i class="ph-fill ph-gear text-xl"></i>
                </a>
                <div class="h-6 w-px bg-brand-800 mx-1"></div>
            <?php endif; ?>
            <a href="logout.php" class="w-10 h-10 rounded-full flex items-center justify-center bg-rose-500/10 text-rose-500 hover:bg-rose-500 hover:text-white transition-colors border border-rose-500/20">
                <i class="ph-bold ph-power text-xl"></i>
            </a>
        </div>
    </header>

    <!-- TIRA DE STOCK EN VIVO -->
    <div class="bg-white border-b border-slate-200 px-6 py-3 flex items-center gap-3 overflow-x-auto scrollbar-hide shrink-0 relative z-10 shadow-sm">
        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center shrink-0 border-r border-slate-200 pr-3">
            <i class="ph-fill ph-record text-rose-500 mr-1 text-base animate-pulse"></i> Live
        </div>
        
        <div class="flex items-center gap-2 shrink-0 bg-slate-50 p-1 rounded-xl border border-slate-100">
            <div class="px-3 py-1 text-center"><p class="text-[9px] uppercase font-bold text-slate-400">Total</p><p class="text-base font-black text-slate-700 leading-none"><?= number_format($stock_total) ?></p></div>
            <div class="w-px h-6 bg-slate-200"></div>
            <div class="px-3 py-1 text-center"><p class="text-[9px] uppercase font-bold text-emerald-500">Bodega</p><p class="text-base font-black text-emerald-700 leading-none"><?= number_format($stock_bodega) ?></p></div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <?php foreach ($detalle_areas as $area): ?>
            <div class="bg-white border border-slate-200 px-3 py-1.5 rounded-lg flex items-center shadow-sm">
                <span class="text-[10px] uppercase font-bold text-slate-500 truncate max-w-[100px] mr-2"><?= htmlspecialchars($area['nombre']) ?></span>
                <span class="bg-brand-50 text-brand-600 font-black px-2 py-0.5 rounded text-xs"><?= number_format($area['cantidad']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ÁREA DE LA APLICACIÓN (WIZARD PAGINADO) -->
    <!-- CORRECCIÓN: flex block normal para que fluya hacia abajo permitiendo scroll -->
    <main class="flex-1 overflow-y-auto relative p-4 sm:p-8 bg-slate-50">
        
        <div class="w-full max-w-5xl mx-auto relative mb-12">

            <!-- Alertas -->
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-2xl mb-6 text-sm font-bold flex items-center shadow-sm"><i class="ph-fill ph-check-circle mr-2 text-xl"></i> <?= $_SESSION['mensaje'] ?></div>
                <?php unset($_SESSION['mensaje']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-2xl mb-6 text-sm font-bold flex items-center shadow-sm"><i class="ph-fill ph-warning-circle mr-2 text-xl"></i> <?= $_SESSION['error'] ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <form id="wizard-form" action="controllers/StockController.php" method="POST">
                <input type="hidden" name="accion" id="inp-accion">
                <input type="hidden" name="centro_id" id="inp-centro" value="<?= $usuario['centro_id'] ?>">
                <input type="hidden" name="area_id" id="inp-area">
                <input type="hidden" name="cantidad" id="inp-cantidad">

                <!-- ================== PÁGINA 1: SELECCIONAR OPERACIÓN ================== -->
                <div id="page-1" class="page-enter block pt-4 md:pt-10">
                    <div class="text-center mb-8">
                        <h2 class="text-3xl md:text-4xl font-black text-brand-900 tracking-tight">¿Qué operación realizaremos?</h2>
                        <p class="text-slate-500 mt-2 font-medium">Selecciona el tipo de movimiento para iniciar el asistente.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        
                        <?php if($usuario['rol'] == 'admin' || $usuario['rol'] == 'lider'): ?>
                        <button type="button" onclick="avanzarAPaso2('entrada')" class="group relative overflow-hidden bg-brand-900 rounded-[2rem] p-8 text-left shadow-2xl hover:shadow-emerald-500/20 hover:-translate-y-2 transition-all duration-300 border border-slate-800">
                            <div class="absolute -right-8 -bottom-8 text-emerald-500/10 group-hover:text-emerald-500/20 transition-colors duration-500">
                                <i class="ph-fill ph-arrow-down-left text-[160px]"></i>
                            </div>
                            <div class="relative z-10">
                                <div class="w-16 h-16 bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 rounded-2xl flex items-center justify-center text-3xl mb-6 group-hover:scale-110 group-hover:bg-emerald-500 group-hover:text-white transition-all shadow-[0_0_15px_rgba(16,185,129,0)] group-hover:shadow-[0_0_20px_rgba(16,185,129,0.4)]">
                                    <i class="ph-bold ph-arrow-down-left"></i>
                                </div>
                                <h3 class="text-2xl font-black text-white mb-2">Entrada</h3>
                                <p class="text-slate-400 font-medium text-sm leading-relaxed">Ingresar un nuevo lote de precintos a la bodega central.</p>
                            </div>
                        </button>
                        <?php endif; ?>

                        <button type="button" onclick="avanzarAPaso2('traslado')" class="group relative overflow-hidden bg-brand-900 rounded-[2rem] p-8 text-left shadow-2xl hover:shadow-indigo-500/20 hover:-translate-y-2 transition-all duration-300 border border-slate-800">
                            <div class="absolute -right-8 -bottom-8 text-indigo-500/10 group-hover:text-indigo-500/20 transition-colors duration-500">
                                <i class="ph-fill ph-truck text-[160px]"></i>
                            </div>
                            <div class="relative z-10">
                                <div class="w-16 h-16 bg-indigo-500/20 text-indigo-400 border border-indigo-500/30 rounded-2xl flex items-center justify-center text-3xl mb-6 group-hover:scale-110 group-hover:bg-indigo-500 group-hover:text-white transition-all group-hover:shadow-[0_0_20px_rgba(99,102,241,0.4)]">
                                    <i class="ph-bold ph-truck"></i>
                                </div>
                                <h3 class="text-2xl font-black text-white mb-2">Trasladar</h3>
                                <p class="text-slate-400 font-medium text-sm leading-relaxed">Mover precintos de bodega a las áreas operativas.</p>
                            </div>
                        </button>

                        <button type="button" onclick="avanzarAPaso2('baja')" class="group relative overflow-hidden bg-brand-900 rounded-[2rem] p-8 text-left shadow-2xl hover:shadow-rose-500/20 hover:-translate-y-2 transition-all duration-300 border border-slate-800">
                            <div class="absolute -right-8 -bottom-8 text-rose-500/10 group-hover:text-rose-500/20 transition-colors duration-500">
                                <i class="ph-fill ph-sign-out text-[160px]"></i>
                            </div>
                            <div class="relative z-10">
                                <div class="w-16 h-16 bg-rose-500/20 text-rose-400 border border-rose-500/30 rounded-2xl flex items-center justify-center text-3xl mb-6 group-hover:scale-110 group-hover:bg-rose-500 group-hover:text-white transition-all group-hover:shadow-[0_0_20px_rgba(244,63,94,0.4)]">
                                    <i class="ph-bold ph-sign-out"></i>
                                </div>
                                <h3 class="text-2xl font-black text-white mb-2">Dar de Baja</h3>
                                <p class="text-slate-400 font-medium text-sm leading-relaxed">Asignar precintos a siders y restarlos del sistema.</p>
                            </div>
                        </button>

                    </div>
                </div>

                <!-- ================== PÁGINA 2: SELECCIONAR UBICACIÓN ================== -->
                <div id="page-2" class="hidden pt-4 md:pt-10">
                    <div class="bg-white rounded-[2rem] shadow-xl border border-slate-100 p-8 md:p-10 max-w-3xl mx-auto">
                        
                        <div class="flex items-center justify-between mb-8 border-b border-slate-100 pb-6">
                            <div>
                                <span class="bg-brand-100 text-brand-600 font-black px-3 py-1 rounded-lg text-sm tracking-widest uppercase mb-2 inline-block">Paso 2 de 3</span>
                                <h2 id="titulo-paso-2" class="text-2xl md:text-3xl font-black text-slate-800 tracking-tight">Destino / Origen</h2>
                            </div>
                            <button type="button" onclick="volverPaso(1)" class="w-12 h-12 rounded-full bg-slate-50 text-slate-400 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center transition-colors shadow-sm">
                                <i class="ph-bold ph-arrow-left text-xl"></i>
                            </button>
                        </div>

                        <div id="seccion-centro" class="hidden mb-6">
                            <p class="text-sm font-bold text-slate-500 uppercase tracking-widest mb-4">Selecciona el Centro Destino</p>
                            <button type="button" onclick="toggleModal('modal-centros')" class="w-full bg-slate-50 hover:bg-emerald-50 border-2 border-dashed border-slate-200 hover:border-emerald-300 rounded-2xl p-6 flex flex-col items-center justify-center transition-all group">
                                <div class="w-16 h-16 rounded-full bg-white shadow-sm flex items-center justify-center mb-3 group-hover:scale-110 transition-transform">
                                    <i class="ph-fill ph-buildings text-3xl text-slate-400 group-hover:text-emerald-500"></i>
                                </div>
                                <span id="txt-centro-elegido" class="text-lg font-bold text-slate-600 group-hover:text-emerald-700">Click para elegir Centro</span>
                            </button>
                        </div>

                        <div id="seccion-areas" class="hidden">
                            <p class="text-sm font-bold text-slate-500 uppercase tracking-widest mb-4">Selecciona el Área</p>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                                <?php foreach($detalle_areas as $a): ?>
                                <label class="cursor-pointer">
                                    <input type="radio" name="ui_area" value="<?= $a['id'] ?>" class="peer sr-only" onchange="habilitarSiguientePaso2()">
                                    <div class="p-4 border-2 border-slate-100 rounded-2xl peer-checked:border-brand-500 peer-checked:bg-brand-50 hover:bg-slate-50 transition-all text-center group flex flex-col items-center justify-center h-full">
                                        <i class="ph-fill ph-tree-structure text-2xl text-slate-300 peer-checked:text-brand-500 mb-2"></i>
                                        <h4 class="font-bold text-slate-700 peer-checked:text-brand-800 text-sm leading-tight uppercase"><?= htmlspecialchars($a['nombre']) ?></h4>
                                        <p class="text-[10px] font-bold text-slate-400 peer-checked:text-brand-600 mt-1 stock-area hidden">Disp: <?= $a['cantidad'] ?></p>
                                    </div>
                                </label>
                                <?php endforeach; ?>
                                <?php if(empty($detalle_areas)): ?>
                                    <div class="col-span-full bg-slate-50 p-6 rounded-2xl text-center border border-slate-100">
                                        <i class="ph-fill ph-warning-circle text-4xl text-slate-300 mb-2"></i>
                                        <p class="font-bold text-slate-600">No hay áreas operativas.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mt-10 flex justify-end">
                            <button type="button" id="btn-next-2" disabled onclick="avanzarAPaso3()" class="px-8 py-4 bg-slate-200 text-slate-400 rounded-xl font-bold text-lg flex items-center transition-all cursor-not-allowed">
                                Siguiente Paso <i class="ph-bold ph-arrow-right ml-2"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ================== PÁGINA 3: RANGO MATEMÁTICO ================== -->
                <div id="page-3" class="hidden pt-4 md:pt-10">
                    <div class="bg-white rounded-[2rem] shadow-xl border border-slate-100 p-8 md:p-10 max-w-4xl mx-auto">
                        
                        <div class="flex items-center justify-between mb-8 border-b border-slate-100 pb-6">
                            <div>
                                <span id="badge-paso-3" class="bg-brand-100 text-brand-600 font-black px-3 py-1 rounded-lg text-sm tracking-widest uppercase mb-2 inline-block">Paso 3 de 3</span>
                                <h2 class="text-2xl md:text-3xl font-black text-slate-800 tracking-tight">Rango de Precintos</h2>
                            </div>
                            <button type="button" onclick="volverPaso(2)" class="w-12 h-12 rounded-full bg-slate-50 text-slate-400 hover:bg-slate-100 hover:text-slate-700 flex items-center justify-center transition-colors shadow-sm">
                                <i class="ph-bold ph-arrow-left text-xl"></i>
                            </button>
                        </div>

                        <div class="flex flex-col md:flex-row gap-8 items-center">
                            <div class="w-full md:w-1/2 space-y-6">
                                <div class="bg-slate-50 p-6 rounded-2xl border border-slate-100">
                                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-widest mb-2"><i class="ph-bold ph-play mr-1 text-slate-500"></i> Consecutivo Inicial</label>
                                    <input type="number" name="rango_inicio" id="val-inicio" min="1" required oninput="calcularRangoSeguro()" class="w-full bg-white border-2 border-slate-200 rounded-xl p-4 focus:border-brand-500 outline-none font-mono text-2xl font-black text-slate-700 transition-all shadow-sm placeholder-slate-300" placeholder="Ej: 1000">
                                </div>
                                
                                <div class="bg-slate-50 p-6 rounded-2xl border border-slate-100">
                                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-widest mb-2"><i class="ph-bold ph-stop mr-1 text-slate-500"></i> Consecutivo Final</label>
                                    <input type="number" id="val-fin" min="1" required oninput="calcularRangoSeguro()" class="w-full bg-white border-2 border-slate-200 rounded-xl p-4 focus:border-brand-500 outline-none font-mono text-2xl font-black text-slate-700 transition-all shadow-sm placeholder-slate-300" placeholder="Ej: 1099">
                                </div>
                            </div>

                            <div class="w-full md:w-1/2">
                                <div id="box-resultado" class="bg-brand-900 rounded-3xl p-8 border border-slate-800 shadow-2xl relative overflow-hidden h-full flex flex-col justify-center text-center group transition-colors duration-500">
                                    <div class="absolute -right-4 -bottom-4 text-white/5 group-hover:scale-110 transition-transform duration-500">
                                        <i class="ph-fill ph-sigma text-[180px]"></i>
                                    </div>
                                    <div class="relative z-10">
                                        <div class="w-16 h-16 rounded-full bg-white/10 flex items-center justify-center mx-auto mb-4 backdrop-blur-md border border-white/10">
                                            <i id="icon-resultado" class="ph-bold ph-calculator text-3xl text-brand-400"></i>
                                        </div>
                                        <h4 class="text-sm font-bold text-brand-300 uppercase tracking-widest mb-2">Cantidad Total Generada</h4>
                                        <div class="flex items-baseline justify-center">
                                            <span id="txt-cantidad-final" class="text-6xl font-black text-white font-mono tracking-tighter">0</span>
                                            <span class="text-lg font-bold text-brand-400 ml-2">unds</span>
                                        </div>
                                        <p class="text-xs text-slate-400 mt-4 px-4">Esta es la cantidad exacta que se procesará en la base de datos.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-10 border-t border-slate-100 pt-8 flex justify-end">
                            <button type="submit" id="btn-submit-final" disabled class="px-10 py-5 bg-slate-200 text-slate-400 rounded-2xl font-black text-xl flex items-center transition-all shadow-lg cursor-not-allowed">
                                Completar Operación <i class="ph-bold ph-lock-key ml-3 text-2xl"></i>
                            </button>
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </main>

    <?php if($usuario['rol'] == 'admin'): ?>
    <div id="modal-centros" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm hidden items-center justify-center z-[100] transition-opacity opacity-0">
        <div class="bg-white w-full max-w-md rounded-[2rem] p-6 transform scale-95 transition-transform duration-300 shadow-2xl">
            <div class="flex justify-between items-center mb-6 border-b border-slate-100 pb-4">
                <h3 class="font-black text-xl text-slate-800">Elegir Centro</h3>
                <button type="button" onclick="toggleModal('modal-centros')" class="w-10 h-10 rounded-full bg-slate-100 flex justify-center items-center text-slate-500 hover:bg-slate-200 transition-colors"><i class="ph-bold ph-x"></i></button>
            </div>
            <div class="max-h-[400px] overflow-y-auto space-y-3 pr-2 scrollbar-hide">
                <?php foreach($lista_centros as $c): ?>
                <label class="cursor-pointer block">
                    <input type="radio" name="ui_centro_modal" value="<?= $c['id'] ?>" class="peer sr-only" onchange="seleccionarCentro(this, '<?= htmlspecialchars(addslashes($c['nombre'])) ?>')">
                    <div class="p-5 border-2 border-slate-100 rounded-2xl peer-checked:border-emerald-500 peer-checked:bg-emerald-50 hover:bg-slate-50 transition-all flex items-center">
                        <div class="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center mr-4 peer-checked:bg-emerald-500 peer-checked:text-white text-slate-400 transition-colors">
                            <i class="ph-fill ph-buildings text-2xl"></i>
                        </div>
                        <span class="font-black text-slate-700 peer-checked:text-emerald-800 text-lg uppercase"><?= htmlspecialchars($c['nombre']) ?></span>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
        const page1 = document.getElementById('page-1');
        const page2 = document.getElementById('page-2');
        const page3 = document.getElementById('page-3');
        
        const inpAccion = document.getElementById('inp-accion');
        const inpArea = document.getElementById('inp-area');
        const inpCentro = document.getElementById('inp-centro');
        const inpCantidad = document.getElementById('inp-cantidad');
        
        const btnNext2 = document.getElementById('btn-next-2');
        const btnSubmitFinal = document.getElementById('btn-submit-final');
        
        const colores = { 'entrada': 'emerald', 'traslado': 'indigo', 'baja': 'rose' };
        let accionGlobal = '';

        function mostrarPagina(pagNum) {
            page1.className = 'hidden';
            page2.className = 'hidden';
            page3.className = 'hidden';
            document.getElementById('page-' + pagNum).className = 'page-enter block pt-4 md:pt-10';
        }

        function volverPaso(pagNum) {
            mostrarPagina(pagNum);
            if(pagNum === 1) {
                document.querySelectorAll('input[name="ui_area"]').forEach(r => r.checked = false);
                btnNext2.disabled = true;
                btnNext2.className = "px-8 py-4 bg-slate-200 text-slate-400 rounded-xl font-bold text-lg flex items-center transition-all cursor-not-allowed";
            }
        }

        function avanzarAPaso2(accion) {
            accionGlobal = accion;
            inpAccion.value = accion;
            
            document.getElementById('seccion-centro').classList.add('hidden');
            document.getElementById('seccion-areas').classList.add('hidden');
            document.querySelectorAll('.stock-area').forEach(el => el.classList.add('hidden'));

            if (accion === 'entrada') {
                <?php if($usuario['rol'] == 'admin'): ?>
                    document.getElementById('titulo-paso-2').textContent = "Centro de Destino";
                    document.getElementById('seccion-centro').classList.remove('hidden');
                    mostrarPagina(2);
                <?php else: ?>
                    configurarPaso3();
                    mostrarPagina(3);
                <?php endif; ?>
            } 
            else if (accion === 'traslado') {
                document.getElementById('titulo-paso-2').textContent = "¿Hacia dónde van?";
                document.getElementById('seccion-areas').classList.remove('hidden');
                mostrarPagina(2);
            } 
            else if (accion === 'baja') {
                document.getElementById('titulo-paso-2').textContent = "¿De dónde salen?";
                document.getElementById('seccion-areas').classList.remove('hidden');
                document.querySelectorAll('.stock-area').forEach(el => el.classList.remove('hidden'));
                mostrarPagina(2);
            }
        }

        function habilitarSiguientePaso2() {
            const areaSeleccionada = document.querySelector('input[name="ui_area"]:checked');
            if (areaSeleccionada) {
                inpArea.value = areaSeleccionada.value;
                const col = colores[accionGlobal];
                btnNext2.disabled = false;
                btnNext2.className = `px-8 py-4 bg-${col}-600 text-white rounded-xl font-bold text-lg flex items-center shadow-lg shadow-${col}-500/30 hover:bg-${col}-700 hover:scale-105 transition-all cursor-pointer`;
            }
        }

        function seleccionarCentro(radio, nombre) {
            inpCentro.value = radio.value;
            const boton = document.getElementById('txt-centro-elegido');
            boton.textContent = nombre;
            
            const col = colores[accionGlobal];
            btnNext2.disabled = false;
            btnNext2.className = `px-8 py-4 bg-${col}-600 text-white rounded-xl font-bold text-lg flex items-center shadow-lg shadow-${col}-500/30 hover:bg-${col}-700 hover:scale-105 transition-all cursor-pointer`;
            
            toggleModal('modal-centros');
        }

        function avanzarAPaso3() {
            configurarPaso3();
            mostrarPagina(3);
        }

        function configurarPaso3() {
            const col = colores[accionGlobal];
            const badge = document.getElementById('badge-paso-3');
            const boxRes = document.getElementById('box-resultado');
            const iconRes = document.getElementById('icon-resultado');

            badge.className = `bg-${col}-100 text-${col}-600 font-black px-3 py-1 rounded-lg text-sm tracking-widest uppercase mb-2 inline-block`;
            
            if(accionGlobal === 'entrada') {
                boxRes.className = "bg-emerald-900 rounded-3xl p-8 border border-emerald-800 shadow-2xl relative overflow-hidden h-full flex flex-col justify-center text-center group transition-all duration-500";
                iconRes.className = "ph-bold ph-arrow-down-left text-3xl text-emerald-400";
            } else if (accionGlobal === 'traslado') {
                boxRes.className = "bg-indigo-900 rounded-3xl p-8 border border-indigo-800 shadow-2xl relative overflow-hidden h-full flex flex-col justify-center text-center group transition-all duration-500";
                iconRes.className = "ph-bold ph-truck text-3xl text-indigo-400";
            } else {
                boxRes.className = "bg-rose-900 rounded-3xl p-8 border border-rose-800 shadow-2xl relative overflow-hidden h-full flex flex-col justify-center text-center group transition-all duration-500";
                iconRes.className = "ph-bold ph-sign-out text-3xl text-rose-400";
            }
            
            calcularRangoSeguro();
        }

        function calcularRangoSeguro() {
            const inicio = parseInt(document.getElementById('val-inicio').value) || 0;
            const fin = parseInt(document.getElementById('val-fin').value) || 0;
            const col = colores[accionGlobal];

            if (inicio > 0 && fin >= inicio) {
                const cantidad = (fin - inicio) + 1;
                inpCantidad.value = cantidad;
                document.getElementById('txt-cantidad-final').textContent = cantidad;
                
                btnSubmitFinal.disabled = false;
                btnSubmitFinal.innerHTML = `Confirmar Operación <i class="ph-bold ph-check-circle ml-3 text-2xl"></i>`;
                btnSubmitFinal.className = `px-10 py-5 bg-${col}-600 text-white rounded-2xl font-black text-xl flex items-center shadow-xl shadow-${col}-500/40 hover:bg-${col}-700 hover:scale-105 transition-all cursor-pointer`;
            } else {
                inpCantidad.value = '';
                document.getElementById('txt-cantidad-final').textContent = '0';
                
                btnSubmitFinal.disabled = true;
                btnSubmitFinal.innerHTML = `Rango Inválido <i class="ph-bold ph-lock-key ml-3 text-2xl"></i>`;
                btnSubmitFinal.className = "px-10 py-5 bg-slate-200 text-slate-400 rounded-2xl font-black text-xl flex items-center transition-all shadow-lg cursor-not-allowed";
            }
        }

        function toggleModal(id) {
            const m = document.getElementById(id); const c = m.children[0];
            if(m.classList.contains('hidden')) { 
                m.classList.remove('hidden'); m.classList.add('flex'); 
                setTimeout(() => { m.classList.remove('opacity-0'); c.classList.remove('scale-95'); }, 10); 
            } else { 
                m.classList.add('opacity-0'); c.classList.add('scale-95'); 
                setTimeout(() => { m.classList.add('hidden'); m.classList.remove('flex'); }, 300); 
            }
        }
    </script>
</body>
</html>