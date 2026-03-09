<?php
// Mostraremos mensajes de éxito (ej. "¡Registrado con éxito!") o error
if (isset($_SESSION['mensaje'])): ?>
    <div class="p-4 mb-4 text-sm 
        <?php if ($_SESSION['mensaje_tipo'] == 'error'): ?>
            bg-red-100 border border-red-400 text-red-700
        <?php else: ?>
            bg-green-100 border border-green-400 text-green-700
        <?php endif; ?>
        rounded" role="alert">
        <?php
        echo $_SESSION['mensaje'];
        unset($_SESSION['mensaje']); // Limpiar mensaje
        unset($_SESSION['mensaje_tipo']); // Limpiar tipo
        ?>
    </div>
<?php endif; ?>

<div
    class="max-w-[400px] w-full bg-white dark:bg-slate-900 px-8 py-10 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border border-slate-100 dark:border-slate-800">
    <h2 class="text-2xl font-bold text-center mb-8 text-slate-900 dark:text-white tracking-tight">Iniciar Sesión</h2>

    <script>
        function setFormLoading(form, defaultText = 'Procesando...') {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) {
                // Tailwind spinner SVG inline
                btn.innerHTML = `<svg class="animate-spin -ml-1 mr-2 h-5 w-5 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> ${defaultText}`;
                btn.disabled = true;
                btn.classList.add('opacity-75', 'cursor-not-allowed');
            }
        }
    </script>
    <form action="../src/controllers/procesar_login.php" method="POST" onsubmit="setFormLoading(this, 'Entrando...')">
        <?php
        require_once '../src/helpers.php';
        csrf_field();
        ?>
        <div class="mb-5">
            <label for="nombre_usuario" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Nombre
                de Usuario</label>
            <input type="text" id="nombre_usuario" name="nombre_usuario" required
                class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition-all shadow-sm">
        </div>

        <div class="mb-8">
            <label for="password"
                class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Contraseña</label>
            <input type="password" id="password" name="password" required
                class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition-all shadow-sm">
        </div>

        <div>
            <button type="submit"
                class="w-full bg-blue-600 text-white py-3 px-4 rounded-full font-semibold tracking-wide hover:bg-blue-700 hover:shadow-lg hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 dark:focus:ring-offset-slate-900 transition-all duration-200">
                Entrar
            </button>
        </div>
    </form>

    <p class="text-center text-sm text-slate-500 dark:text-slate-400 mt-8">
        ¿No tienes cuenta?
        <a href="index.php?vista=registro"
            class="font-medium text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 underline-offset-4 hover:underline transition-colors">
            Regístrate aquí
        </a>
    </p>
</div>