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
<div class="max-w-md mx-auto bg-slate-800 p-8 rounded-lg shadow-lg">
    <h2 class="text-2xl font-bold text-center mb-6 text-white">Crear Cuenta</h2>
    
    <!-- El formulario envía los datos al controlador de registro -->
    <form action="../src/controllers/procesar_registro.php" method="POST">
        <div class="mb-4">
            <label for="nombre_usuario" class="block text-sm font-medium text-slate-300 mb-2">Nombre de Usuario</label>
            <input type="text" id="nombre_usuario" name="nombre_usuario" required
                   class="w-full px-3 py-2 bg-slate-700 border border-slate-600 text-white rounded-md shadow-sm 
                          focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
        
        <div class="mb-4">
            <label for="password" class="block text-sm font-medium text-slate-300 mb-2">Contraseña</label>
            <input type="password" id="password" name="password" required
                   class="w-full px-3 py-2 bg-slate-700 border border-slate-600 text-white rounded-md shadow-sm 
                          focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
        
        <div class="mb-6">
            <label for="confirmar_password" class="block text-sm font-medium text-slate-300 mb-2">Confirmar Contraseña</label>
            <input type="password" id="confirmar_password" name="confirmar_password" required
                   class="w-full px-3 py-2 bg-slate-700 border border-slate-600 text-white rounded-md shadow-sm 
                          focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
        </div>
        
        <div>
            <button type="submit" 
                    class="w-full bg-blue-600 text-white py-2 px-4 rounded-md font-semibold 
                           hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-slate-800">
                Registrarse
            </button>
        </div>
    </form>
    
    <p class="text-center text-sm text-slate-400 mt-6">
        ¿Ya tienes cuenta? 
        <a href="index.php?vista=login" class="font-medium text-blue-500 hover:text-blue-400">
            Inicia Sesión
        </a>
    </p>
</div>
