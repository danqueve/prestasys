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
    <!-- Fuente Inter (Local o CDN de Google Font ya pre-empaquetado en app.css, pero la cargamos aca por si acaso) -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Incluimos Tailwind CSS compilado localmente -->
    <link rel="stylesheet" href="css/app.css">

    <!-- Script Dark Mode inicial -->
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark')
        } else {
            document.documentElement.classList.remove('dark')
        }

        function toggleTheme() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.theme = 'light';
            } else {
                document.documentElement.classList.add('dark');
                localStorage.theme = 'dark';
            }
        }
    </script>
    <!-- Iconos (IonIcons) -->
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>
</head>

<body
    class="bg-slate-50 text-slate-900 dark:bg-slate-900 dark:text-slate-100 transition-colors duration-300 font-sans antialiased"
    x-data="{ menuAbierto: false }">

    <!-- Barra de Navegación Principal -->
    <nav
        class="sticky top-0 z-50 bg-white/80 backdrop-blur-md border-b border-slate-200 dark:bg-slate-900/80 dark:border-slate-800 transition-colors duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo/Marca -->
                <a href="index.php?vista=dashboard"
                    class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight flex items-center">
                    <ion-icon name="analytics" class="mr-2 text-blue-600"></ion-icon>
                    Presta<span class="text-blue-600">Sys</span>
                </a>

                <!-- Menú Desktop -->
                <div class="hidden md:flex items-center space-x-1">
                    <a href="index.php?vista=dashboard"
                        class="flex items-center px-4 py-2 rounded-full text-sm font-medium transition-all duration-200
                               <?= ($vista_actual == 'dashboard') ? 'bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-white' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-white' ?>">
                        <ion-icon name="grid-outline" class="mr-2 text-lg"></ion-icon>
                        Overview
                    </a>
                    <a href="index.php?vista=clientes"
                        class="flex items-center px-4 py-2 rounded-full text-sm font-medium transition-all duration-200
                               <?= ($vista_actual == 'clientes' || $vista_actual == 'detalle_cliente') ? 'bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-white' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-white' ?>">
                        <ion-icon name="people-outline" class="mr-2 text-lg"></ion-icon>
                        Clientes
                    </a>
                    <a href="index.php?vista=atrasados"
                        class="flex items-center px-4 py-2 rounded-full text-sm font-medium transition-all duration-200
                               <?= ($vista_actual == 'atrasados') ? 'bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-white' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-white' ?>">
                        <ion-icon name="warning-outline" class="mr-2 text-lg"></ion-icon>
                        Atrasados
                    </a>
                    <a href="index.php?vista=caja"
                        class="flex items-center px-4 py-2 rounded-full text-sm font-medium transition-all duration-200
                               <?= ($vista_actual == 'caja') ? 'bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-white' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-white' ?>">
                        <ion-icon name="wallet-outline" class="mr-2 text-lg"></ion-icon>
                        Caja
                    </a>
                    <!-- ===== NUEVO LINK DE HISTORIAL ===== -->
                    <a href="index.php?vista=historial"
                        class="flex items-center px-4 py-2 rounded-full text-sm font-medium transition-all duration-200
                               <?= ($vista_actual == 'historial' || $vista_actual == 'detalle_historial') ? 'bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-white' : 'text-slate-500 hover:text-slate-900 hover:bg-slate-50 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-white' ?>">
                        <ion-icon name="archive-outline" class="mr-2 text-lg"></ion-icon>
                        Historial
                    </a>

                    <div class="h-6 w-px bg-slate-200 dark:bg-slate-700 mx-2"></div>

                    <a href="index.php?vista=logout"
                        class="flex items-center px-4 py-2 rounded-full text-sm font-medium text-slate-500 hover:bg-red-50 hover:text-red-600 dark:text-slate-400 dark:hover:bg-red-900/30 dark:hover:text-red-400 transition-all duration-200">
                        <ion-icon name="log-out-outline" class="mr-2 text-lg"></ion-icon>
                        Salir
                    </a>

                    <!-- Theme Toggle Btn -->
                    <button onclick="toggleTheme()"
                        class="text-slate-400 hover:text-slate-900 focus:outline-none p-2 rounded-full hover:bg-slate-100 transition-all dark:hover:bg-slate-800 dark:hover:text-white ml-1">
                        <ion-icon name="moon-outline" class="text-xl hidden dark:block"></ion-icon>
                        <ion-icon name="sunny-outline" class="text-xl block dark:hidden"></ion-icon>
                    </button>
                </div>

                <!-- Botón Menú Móvil -->
                <div class="md:hidden flex items-center">
                    <button @click="menuAbierto = !menuAbierto"
                        class="text-slate-500 hover:text-slate-900 focus:outline-none p-2 rounded-md dark:text-slate-400 dark:hover:text-white">
                        <ion-icon :name="menuAbierto ? 'close-outline' : 'menu-outline'" class="text-3xl"></ion-icon>
                    </button>
                </div>
            </div>
        </div>

        <!-- Menú Desplegable Móvil -->
        <div x-show="menuAbierto" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            class="md:hidden bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 px-4 pt-2 pb-4 space-y-1 shadow-lg">
            <a href="index.php?vista=dashboard"
                class="block px-4 py-2 rounded-xl text-base font-medium <?= ($vista_actual == 'dashboard') ? 'bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-white' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-white' ?>">Dashboard</a>
            <a href="index.php?vista=clientes"
                class="block px-4 py-2 rounded-xl text-base font-medium <?= ($vista_actual == 'clientes' || $vista_actual == 'detalle_cliente') ? 'bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-white' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-white' ?>">Clientes</a>
            <a href="index.php?vista=atrasados"
                class="block px-4 py-2 rounded-xl text-base font-medium <?= ($vista_actual == 'atrasados') ? 'bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-white' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-white' ?>">Atrasados</a>
            <a href="index.php?vista=caja"
                class="block px-4 py-2 rounded-xl text-base font-medium <?= ($vista_actual == 'caja') ? 'bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-white' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-white' ?>">Caja</a>

            <a href="index.php?vista=historial"
                class="block px-4 py-2 rounded-xl text-base font-medium <?= ($vista_actual == 'historial' || $vista_actual == 'detalle_historial') ? 'bg-slate-100 text-slate-900 dark:bg-slate-800 dark:text-white' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-white' ?>">Historial</a>
            <a href="index.php?vista=logout"
                class="block px-4 py-2 rounded-xl text-base font-medium text-slate-600 hover:bg-red-50 hover:text-red-700 dark:text-slate-400 dark:hover:bg-red-900/30 dark:hover:text-red-400">Salir</a>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto p-4 md:p-6 lg:p-8">
        <!-- El contenido de cada página irá aquí -->