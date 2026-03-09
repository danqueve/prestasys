<?php
// Mostraremos mensajes de error o éxito aquí
if (isset($_SESSION['mensaje'])): ?>
    <div class="p-4 mb-4 text-sm 
        <?php if ($_SESSION['mensaje_tipo'] == 'error'): ?>
            <!-- Estilo de error para modo oscuro -->
            bg-red-900 border border-red-700 text-red-100
        <?php else: ?>
            <!-- Estilo de éxito para modo oscuro -->
            bg-green-900 border border-green-700 text-green-100
        <?php endif; ?>
        rounded-md" role="alert">
        <?php
        echo $_SESSION['mensaje'];
        unset($_SESSION['mensaje']); // Limpiar mensaje
        unset($_SESSION['mensaje_tipo']); // Limpiar tipo
        ?>
    </div>
<?php endif; ?>

<!-- 
  ESTILOS "DARK MODE" APLICADOS:
  - bg-slate-800: Fondo de la tarjeta
  - shadow-lg: Sombra
  - labels: text-slate-300
  - inputs: bg-slate-700, border-slate-600, text-white
  - focus: ring-blue-500 (acento)
  - button: bg-blue-600 (acento)
  - links: text-blue-500
-->
<div
    class="max-w-[400px] w-full mx-auto bg-white dark:bg-slate-900 px-8 py-10 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] dark:shadow-[0_8px_30px_rgb(0,0,0,0.2)] border border-slate-100 dark:border-slate-800">
    <h2 class="text-2xl font-bold text-center mb-8 text-slate-900 dark:text-white tracking-tight">Registro de Usuario
    </h2>

    <!-- El formulario envía los datos al controlador de registro -->
    <form action="../src/controllers/procesar_registro.php" method="POST">
        <div class="mb-5">
            <label for="nombre_usuario" class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Nombre
                de Usuario (Login)</label>
            <input type="text" id="nombre_usuario" name="nombre_usuario" required
                class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition-all shadow-sm">
        </div>

        <div class="mb-5">
            <label for="password"
                class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Contraseña</label>
            <input type="password" id="password" name="password" required
                class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition-all shadow-sm">
        </div>

        <div class="mb-8">
            <label for="confirmar_password"
                class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-2">Confirmar Contraseña</label>
            <input type="password" id="confirmar_password" name="confirmar_password" required
                class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50 text-slate-900 dark:text-white placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition-all shadow-sm">
        </div>

        <div>
            <button type="submit"
                class="w-full bg-blue-600 text-white py-3 px-4 rounded-full font-semibold tracking-wide hover:bg-blue-700 hover:shadow-lg hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2 dark:focus:ring-offset-slate-900 transition-all duration-200">
                Registrarse
            </button>
        </div>
    </form>

    <p class="text-center text-sm text-slate-500 dark:text-slate-400 mt-8">
        ¿Ya tienes cuenta?
        <a href="index.php?vista=login"
            class="font-medium text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 underline-offset-4 hover:underline transition-colors">
            Inicia Sesión
        </a>
    </p>
</div>