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

<div class="max-w-md mx-auto bg-white p-8 rounded-lg shadow-md">
    <h2 class="text-2xl font-bold text-center mb-6 text-slate-700">Iniciar Sesión</h2>
    
    <form action="../src/controllers/procesar_login.php" method="POST">
        <div class="mb-4">
            <label for="nombre_usuario" class="block text-sm font-medium text-slate-600 mb-2">Nombre de Usuario</label>
            <input type="text" id="nombre_usuario" name="nombre_usuario" required
                   class="w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        
        <div class="mb-6">
            <label for="password" class="block text-sm font-medium text-slate-600 mb-2">Contraseña</label>
            <input type="password" id="password" name="password" required
                   class="w-full px-3 py-2 border border-slate-300 rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        
        <div>
            <button type="submit" 
                    class="w-full bg-blue-600 text-white py-2 px-4 rounded-md font-semibold hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                Entrar
            </button>
        </div>
    </form>
    
    <p class="text-center text-sm text-slate-500 mt-6">
        ¿No tienes cuenta? 
        <a href="index.php?vista=registro" class="font-medium text-blue-600 hover:text-blue-500">
            Regístrate aquí
        </a>
    </p>
</div>