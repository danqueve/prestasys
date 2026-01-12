<?php
// Obtenemos la vista actual para el estado 'active'
$vista_actual = $_GET['vista'] ?? 'login';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Préstamos</title>
    <!-- Incluimos Tailwind CSS vía CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
    // Configuración de colores
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            'acento': '#3b82f6', // Azul-500
          }
        }
      }
    }
    </script>
    <!-- Iconos (IonIcons) -->
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>
</head>

<body class="bg-slate-900 text-slate-200" x-data="{ menuAbierto: false }">
    
    <!-- Barra de Navegación Principal -->
    <nav class="bg-slate-800 shadow-lg">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center h-16">
                <!-- Logo/Marca -->
                <a href="index.php?vista=dashboard" class="text-2xl font-bold text-white">
                    Presta<span class="text-blue-500">Sys</span>
                </a>

                <!-- Menú Desktop -->
                <div class="hidden md:flex items-center space-x-6">
                    <a href="index.php?vista=dashboard" 
                       class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors
                              <?= ($vista_actual == 'dashboard') ? 'bg-slate-900 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                        <ion-icon name="grid-outline" class="mr-2 text-xl"></ion-icon>
                        Dashboard
                    </a>
                    <a href="index.php?vista=clientes" 
                       class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors
                              <?= ($vista_actual == 'clientes' || $vista_actual == 'detalle_cliente') ? 'bg-slate-900 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                        <ion-icon name="people-outline" class="mr-2 text-xl"></ion-icon>
                        Clientes
                    </a>
                    <a href="index.php?vista=atrasados" 
                       class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors
                              <?= ($vista_actual == 'atrasados') ? 'bg-slate-900 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                        <ion-icon name="warning-outline" class="mr-2 text-xl"></ion-icon>
                        Atrasados
                    </a>
                    <a href="index.php?vista=caja" 
                       class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors
                              <?= ($vista_actual == 'caja') ? 'bg-slate-900 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                        <ion-icon name="cash-outline" class="mr-2 text-xl"></ion-icon>
                        Caja
                    </a>
                    <!-- ===== NUEVO LINK DE HISTORIAL ===== -->
                    <a href="index.php?vista=historial" 
                       class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors
                              <?= ($vista_actual == 'historial' || $vista_actual == 'detalle_historial') ? 'bg-slate-900 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">
                        <ion-icon name="archive-outline" class="mr-2 text-xl"></ion-icon>
                        Historial
                    </a>
                    <!-- ===== FIN NUEVO LINK ===== -->
                    <a href="index.php?vista=logout" 
                       class="flex items-center px-3 py-2 rounded-md text-sm font-medium text-slate-300 hover:bg-red-700 hover:text-white transition-colors">
                        <ion-icon name="log-out-outline" class="mr-2 text-xl"></ion-icon>
                        Salir
                    </a>
                </div>

                <!-- Botón Menú Móvil -->
                <div class="md:hidden flex items-center">
                    <button @click="menuAbierto = !menuAbierto" class="text-slate-300 hover:text-white focus:outline-none p-2 rounded-md">
                        <ion-icon :name="menuAbierto ? 'close-outline' : 'menu-outline'" class="text-3xl"></ion-icon>
                    </button>
                </div>
            </div>
        </div>

        <!-- Menú Desplegable Móvil -->
        <div x-show="menuAbierto" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="md:hidden px-2 pt-2 pb-3 space-y-1 sm:px-3">
            <a href="index.php?vista=dashboard" class="block px-3 py-2 rounded-md text-base font-medium <?= ($vista_actual == 'dashboard') ? 'bg-slate-900 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">Dashboard</a>
            <a href="index.php?vista=clientes" class="block px-3 py-2 rounded-md text-base font-medium <?= ($vista_actual == 'clientes' || $vista_actual == 'detalle_cliente') ? 'bg-slate-900 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">Clientes</a>
            <a href="index.php?vista=atrasados" class="block px-3 py-2 rounded-md text-base font-medium <?= ($vista_actual == 'atrasados') ? 'bg-slate-900 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">Atrasados</a>
            <a href="index.php?vista=caja" class="block px-3 py-2 rounded-md text-base font-medium <?= ($vista_actual == 'caja') ? 'bg-slate-900 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">Caja</a>
            <!-- ===== NUEVO LINK DE HISTORIAL (MÓVIL) ===== -->
            <a href="index.php?vista=historial" class="block px-3 py-2 rounded-md text-base font-medium <?= ($vista_actual == 'historial' || $vista_actual == 'detalle_historial') ? 'bg-slate-900 text-white' : 'text-slate-300 hover:bg-slate-700 hover:text-white' ?>">Historial</a>
            <a href="index.php?vista=logout" class="block px-3 py-2 rounded-md text-base font-medium text-slate-300 hover:bg-red-700 hover:text-white">Salir</a>
        </div>
    </nav>
    
    <main class="container mx-auto p-4 md:p-6 lg:p-8">
        <!-- El contenido de cada página irá aquí -->

