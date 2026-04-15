<?php
// Mostrar mensajes de sesión
$mensaje = $_SESSION['mensaje'] ?? null;
$mensaje_tipo = $_SESSION['mensaje_tipo'] ?? 'error';
if ($mensaje) {
    unset($_SESSION['mensaje'], $_SESSION['mensaje_tipo']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PrestaSys — Crear Cuenta</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>
    <style>
        @keyframes gradientMove {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        @keyframes fadeSlideUp {
            from { opacity: 0; transform: translateY(24px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes pulse-glow {
            0%, 100% { box-shadow: 0 0 20px rgba(59, 130, 246, 0.15); }
            50% { box-shadow: 0 0 40px rgba(59, 130, 246, 0.3); }
        }
        .gradient-animated {
            background: linear-gradient(-45deg, #0f172a, #1e3a5f, #1e293b, #0c1e3a);
            background-size: 400% 400%;
            animation: gradientMove 12s ease infinite;
        }
        .card-glass {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(71, 85, 105, 0.4);
            animation: fadeSlideUp 0.5s ease-out both;
        }
        .input-premium {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(71, 85, 105, 0.5);
            transition: all 0.25s ease;
        }
        .input-premium:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
            background: rgba(15, 23, 42, 1);
        }
        .btn-premium {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            transition: all 0.3s ease;
        }
        .btn-premium:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 25px rgba(59, 130, 246, 0.35);
        }
        .btn-premium:active { transform: translateY(0); }
        .branding-panel {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.08), rgba(30, 41, 59, 0.95));
        }
        .alert-animate { animation: fadeSlideUp 0.4s ease-out both; }
        .strength-bar { transition: width 0.3s ease, background-color 0.3s ease; }
        .floating-shapes div {
            position: absolute;
            border-radius: 50%;
            opacity: 0.06;
            background: #3b82f6;
        }
    </style>
</head>
<body class="gradient-animated min-h-screen flex items-center justify-center p-4" x-data="registroApp()">

    <!-- Formas decorativas -->
    <div class="floating-shapes fixed inset-0 overflow-hidden pointer-events-none">
        <div class="w-96 h-96 -top-20 -left-20" style="position:absolute;"></div>
        <div class="w-72 h-72 top-1/3 -right-16" style="position:absolute;"></div>
        <div class="w-64 h-64 -bottom-10 left-1/4" style="position:absolute;"></div>
    </div>

    <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-2 gap-0 relative z-10">

        <!-- PANEL IZQUIERDO: Branding -->
        <div class="hidden lg:flex branding-panel rounded-l-3xl flex-col justify-center items-center p-12 border border-slate-700/40 border-r-0" style="animation: fadeSlideUp 0.4s ease-out both;">
            <div class="text-center">
                <div class="mb-8">
                    <div class="w-20 h-20 mx-auto rounded-2xl bg-gradient-to-br from-blue-500 to-blue-700 flex items-center justify-center shadow-lg shadow-blue-500/20 mb-6" style="animation: pulse-glow 3s ease-in-out infinite;">
                        <ion-icon name="person-add" class="text-4xl text-white"></ion-icon>
                    </div>
                    <h1 class="text-4xl font-black text-white tracking-tight">
                        Presta<span class="text-blue-400">Sys</span>
                    </h1>
                    <p class="text-slate-400 text-sm mt-2 font-medium">Crear nueva cuenta de usuario</p>
                </div>

                <div class="w-16 h-0.5 bg-gradient-to-r from-transparent via-blue-500 to-transparent mx-auto mb-8"></div>

                <div class="space-y-4 text-left max-w-xs mx-auto">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-emerald-500/10 flex items-center justify-center flex-shrink-0">
                            <ion-icon name="shield-checkmark-outline" class="text-emerald-400 text-lg"></ion-icon>
                        </div>
                        <span class="text-slate-300 text-sm">Contraseña encriptada y segura</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-blue-500/10 flex items-center justify-center flex-shrink-0">
                            <ion-icon name="finger-print-outline" class="text-blue-400 text-lg"></ion-icon>
                        </div>
                        <span class="text-slate-300 text-sm">Acceso personal e intransferible</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-amber-500/10 flex items-center justify-center flex-shrink-0">
                            <ion-icon name="analytics-outline" class="text-amber-400 text-lg"></ion-icon>
                        </div>
                        <span class="text-slate-300 text-sm">Trazabilidad de cada operación</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- PANEL DERECHO: Formulario de Registro -->
        <div class="card-glass rounded-3xl lg:rounded-l-none lg:rounded-r-3xl p-8 md:p-12 shadow-2xl">

            <!-- Logo mobile -->
            <div class="lg:hidden text-center mb-8">
                <div class="w-14 h-14 mx-auto rounded-xl bg-gradient-to-br from-blue-500 to-blue-700 flex items-center justify-center shadow-lg shadow-blue-500/20 mb-4">
                    <ion-icon name="person-add" class="text-2xl text-white"></ion-icon>
                </div>
                <h1 class="text-2xl font-black text-white">
                    Presta<span class="text-blue-400">Sys</span>
                </h1>
            </div>

            <div class="mb-8">
                <h2 class="text-2xl font-bold text-white">Crear Cuenta</h2>
                <p class="text-slate-400 text-sm mt-1">Completá los datos para registrar un nuevo usuario</p>
            </div>

            <!-- Alerta de mensaje -->
            <?php if ($mensaje): ?>
                <div class="alert-animate mb-6 p-4 rounded-xl flex items-center gap-3 text-sm
                    <?php if ($mensaje_tipo === 'error'): ?>
                        bg-red-500/10 border border-red-500/20 text-red-300
                    <?php else: ?>
                        bg-emerald-500/10 border border-emerald-500/20 text-emerald-300
                    <?php endif; ?>">
                    <ion-icon name="<?= $mensaje_tipo === 'error' ? 'alert-circle' : 'checkmark-circle' ?>" class="text-xl flex-shrink-0"></ion-icon>
                    <span><?= htmlspecialchars($mensaje) ?></span>
                </div>
            <?php endif; ?>

            <form action="../src/controllers/procesar_registro.php" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <!-- Usuario -->
                <div class="mb-5">
                    <label for="nombre_usuario" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Nombre de Usuario</label>
                    <div class="relative">
                        <ion-icon name="person-outline" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-lg"></ion-icon>
                        <input type="text" id="nombre_usuario" name="nombre_usuario" required maxlength="50"
                               class="input-premium w-full text-white rounded-xl py-3 pl-11 pr-4 text-sm placeholder-slate-600 outline-none"
                               placeholder="Elegí un nombre de usuario">
                    </div>
                </div>

                <!-- Contraseña -->
                <div class="mb-5">
                    <label for="password" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Contraseña</label>
                    <div class="relative">
                        <ion-icon name="lock-closed-outline" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-lg"></ion-icon>
                        <input :type="showPassword ? 'text' : 'password'" id="password" name="password" required
                               x-model="password" @input="evaluateStrength()"
                               class="input-premium w-full text-white rounded-xl py-3 pl-11 pr-11 text-sm placeholder-slate-600 outline-none"
                               placeholder="Mínimo 6 caracteres">
                        <button type="button" @click="showPassword = !showPassword"
                                class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-300 transition-colors">
                            <ion-icon :name="showPassword ? 'eye-off-outline' : 'eye-outline'" class="text-lg"></ion-icon>
                        </button>
                    </div>
                    <!-- Indicador de fuerza -->
                    <div class="mt-2" x-show="password.length > 0" x-transition>
                        <div class="w-full bg-slate-700/50 rounded-full h-1.5 overflow-hidden">
                            <div class="strength-bar h-full rounded-full"
                                 :style="'width: ' + strengthPercent + '%; background-color: ' + strengthColor + ';'">
                            </div>
                        </div>
                        <p class="text-xs mt-1.5 font-medium" :style="'color: ' + strengthColor">
                            <span x-text="strengthText"></span>
                        </p>
                    </div>
                </div>

                <!-- Confirmar Contraseña -->
                <div class="mb-6">
                    <label for="confirmar_password" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Confirmar Contraseña</label>
                    <div class="relative">
                        <ion-icon name="lock-closed-outline" class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500 text-lg"></ion-icon>
                        <input :type="showConfirm ? 'text' : 'password'" id="confirmar_password" name="confirmar_password" required
                               x-model="confirmPassword"
                               class="input-premium w-full text-white rounded-xl py-3 pl-11 pr-20 text-sm placeholder-slate-600 outline-none"
                               placeholder="Repetí tu contraseña">
                        <div class="absolute right-3.5 top-1/2 -translate-y-1/2 flex items-center gap-1">
                            <!-- Indicador de coincidencia -->
                            <template x-if="confirmPassword.length > 0">
                                <ion-icon :name="passwordsMatch ? 'checkmark-circle' : 'close-circle'"
                                          :class="passwordsMatch ? 'text-emerald-400' : 'text-red-400'"
                                          class="text-lg"></ion-icon>
                            </template>
                            <button type="button" @click="showConfirm = !showConfirm"
                                    class="text-slate-500 hover:text-slate-300 transition-colors">
                                <ion-icon :name="showConfirm ? 'eye-off-outline' : 'eye-outline'" class="text-lg"></ion-icon>
                            </button>
                        </div>
                    </div>
                    <p x-show="confirmPassword.length > 0 && !passwordsMatch" x-transition
                       class="text-xs text-red-400 mt-1.5 font-medium">
                        Las contraseñas no coinciden
                    </p>
                </div>

                <!-- Botón Registrar -->
                <button type="submit"
                        class="btn-premium w-full text-white py-3.5 rounded-xl font-bold text-sm tracking-wide shadow-lg">
                    <span class="flex items-center justify-center gap-2">
                        <ion-icon name="person-add-outline" class="text-lg"></ion-icon>
                        Crear Cuenta
                    </span>
                </button>
            </form>

            <!-- Link a Login -->
            <p class="text-center text-sm text-slate-500 mt-6">
                ¿Ya tenés cuenta?
                <a href="index.php?vista=login" class="font-semibold text-blue-400 hover:text-blue-300 transition-colors">
                    Iniciá Sesión
                </a>
            </p>

            <p class="text-center text-xs text-slate-600 mt-6">
                PrestaSys &copy; <?= date('Y') ?> — Sistema de Gestión de Créditos
            </p>
        </div>
    </div>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        function registroApp() {
            return {
                showPassword: false,
                showConfirm: false,
                password: '',
                confirmPassword: '',
                strengthPercent: 0,
                strengthColor: '#ef4444',
                strengthText: '',

                get passwordsMatch() {
                    return this.password === this.confirmPassword && this.password.length > 0;
                },

                evaluateStrength() {
                    const p = this.password;
                    let score = 0;

                    if (p.length >= 6) score += 20;
                    if (p.length >= 8) score += 10;
                    if (p.length >= 12) score += 10;
                    if (/[A-Z]/.test(p)) score += 15;
                    if (/[a-z]/.test(p)) score += 10;
                    if (/[0-9]/.test(p)) score += 15;
                    if (/[^A-Za-z0-9]/.test(p)) score += 20;

                    this.strengthPercent = Math.min(score, 100);

                    if (score < 30) {
                        this.strengthColor = '#ef4444'; // red
                        this.strengthText = 'Muy débil';
                    } else if (score < 50) {
                        this.strengthColor = '#f97316'; // orange
                        this.strengthText = 'Débil';
                    } else if (score < 70) {
                        this.strengthColor = '#eab308'; // yellow
                        this.strengthText = 'Aceptable';
                    } else if (score < 90) {
                        this.strengthColor = '#22c55e'; // green
                        this.strengthText = 'Fuerte';
                    } else {
                        this.strengthColor = '#10b981'; // emerald
                        this.strengthText = 'Muy fuerte';
                    }
                }
            }
        }
    </script>
</body>
</html>
