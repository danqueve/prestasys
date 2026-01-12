<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Préstamos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
    // Opcional: Configuración de colores de acento (ej. un azul)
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
</head>
<body class="bg-slate-100 text-slate-800">
    
    <main class="container mx-auto p-4">
        ```

#### Archivo Footer

**Ubicación:** `templates/footer.php`

```php
        </main>

    <footer class="text-center p-4 text-xs text-slate-500">
        Sistema de Préstamos © <?php echo date('Y'); ?>
    </footer>

    </body>
</html>