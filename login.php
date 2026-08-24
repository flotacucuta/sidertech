<?php
// login.php
session_start();
// Si ya hay una sesión activa, lo mandamos al index para que no vuelva a loguearse
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sidertech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Poppins', sans-serif; } 
        input[type=number]::-webkit-inner-spin-button, 
        input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    </style>
    <script>
        tailwind.config = {
            theme: { extend: { colors: { brand: { 900: '#0a0f1c', 800: '#111827', 700: '#1f2937', 600: '#2563eb', 500: '#3b82f6', 400: '#60a5fa' } } } }
        }
    </script>
</head>
<body class="bg-slate-50 h-screen flex overflow-hidden">

    <!-- LADO IZQUIERDO: Branding (Oculto en móviles) -->
    <div class="hidden lg:flex w-1/2 bg-brand-900 flex-col justify-center items-center relative overflow-hidden p-12 shadow-2xl z-10">
        <!-- Efectos de luz de fondo estilo Sci-Fi -->
        <div class="absolute top-[-10%] left-[-10%] w-96 h-96 bg-brand-600 rounded-full mix-blend-multiply filter blur-[128px] opacity-50 animate-pulse"></div>
        <div class="absolute bottom-[-10%] right-[-10%] w-96 h-96 bg-brand-400 rounded-full mix-blend-multiply filter blur-[128px] opacity-30 animate-pulse" style="animation-delay: 2s;"></div>
        
        <div class="relative z-10 text-center flex flex-col items-center">
            <div class="w-28 h-28 bg-gradient-to-tr from-brand-600 to-brand-400 rounded-[2rem] flex items-center justify-center mb-8 shadow-[0_0_40px_rgba(59,130,246,0.4)] border border-white/10">
                <i class="ph-fill ph-radar text-6xl text-white"></i>
            </div>
            <h1 class="text-5xl font-black text-white tracking-widest mb-2">SIDERTECH</h1>
            <p class="text-brand-400 text-lg uppercase tracking-[0.3em] font-bold mb-8">Terminal Operativo</p>
            <div class="h-px w-24 bg-brand-700 mb-8"></div>
            <p class="text-slate-400 max-w-sm text-center leading-relaxed font-medium">
                Plataforma integral para el control, trazabilidad y gestión segura de inventarios de precintos.
            </p>
        </div>
    </div>

    <!-- LADO DERECHO: Formulario de Login -->
    <div class="w-full lg:w-1/2 flex items-center justify-center p-8 sm:p-12 relative bg-slate-50">
        
        <!-- Branding para versión móvil -->
        <div class="absolute top-8 left-8 lg:hidden flex items-center">
            <div class="w-10 h-10 bg-brand-600 rounded-xl flex items-center justify-center mr-3 shadow-md shadow-brand-600/30">
                <i class="ph-fill ph-radar text-xl text-white"></i>
            </div>
            <div>
                <h1 class="text-lg font-black text-slate-800 tracking-wider leading-none">SIDERTECH</h1>
            </div>
        </div>

        <div class="w-full max-w-md">
            <div class="mb-10">
                <h2 class="text-3xl md:text-4xl font-black text-brand-900 tracking-tight mb-3">Acceso al Sistema</h2>
                <p class="text-slate-500 font-medium">Por favor, ingresa tus credenciales para continuar.</p>
            </div>

            <!-- Alerta de Error -->
            <?php if (isset($_SESSION['login_error'])): ?>
                <div class="bg-rose-50 border-2 border-rose-100 text-rose-700 px-5 py-4 rounded-2xl mb-8 text-sm font-bold flex items-center shadow-sm">
                    <i class="ph-fill ph-warning-circle text-2xl mr-3 text-rose-500"></i>
                    <?= $_SESSION['login_error']; ?>
                </div>
                <?php unset($_SESSION['login_error']); ?>
            <?php endif; ?>

            <form action="controllers/AuthController.php" method="POST" class="space-y-6">
                <!-- Input Identificación -->
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Cédula de Identidad</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none">
                            <i class="ph-fill ph-identification-card text-2xl text-slate-400 group-focus-within:text-brand-500 transition-colors"></i>
                        </div>
                        <input type="number" name="identificacion" required class="w-full pl-14 pr-5 py-4 bg-white border-2 border-slate-200 rounded-2xl focus:bg-slate-50 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 outline-none transition-all font-mono text-xl font-bold text-slate-700 placeholder-slate-300" placeholder="Ej: 1000000000">
                    </div>
                </div>
                
                <!-- Input Contraseña -->
                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">Contraseña</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none">
                            <i class="ph-fill ph-lock-key text-2xl text-slate-400 group-focus-within:text-brand-500 transition-colors"></i>
                        </div>
                        <input type="password" name="password" required class="w-full pl-14 pr-5 py-4 bg-white border-2 border-slate-200 rounded-2xl focus:bg-slate-50 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 outline-none transition-all font-mono text-xl font-bold text-slate-700 placeholder-slate-300" placeholder="••••••••">
                    </div>
                </div>
                
                <!-- Botón Login -->
                <button type="submit" class="w-full bg-brand-600 text-white font-black text-lg py-5 rounded-2xl hover:bg-brand-700 hover:-translate-y-1 hover:shadow-[0_15px_30px_rgba(37,99,235,0.3)] transition-all duration-300 shadow-[0_10px_20px_rgba(37,99,235,0.2)] mt-8 flex justify-center items-center group">
                    Ingresar <i class="ph-bold ph-arrow-right ml-2 group-hover:translate-x-1 transition-transform"></i>
                </button>
            </form>
            
            <div class="mt-12 text-center">
                <p class="text-xs text-slate-400 font-semibold tracking-wide">&copy; <?= date('Y') ?> Sidertech. Todos los derechos reservados.</p>
            </div>
        </div>
    </div>

</body>
</html>