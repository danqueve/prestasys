<?php
$dir = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/src'));
foreach ($dir as $file) {
    if ($file->isFile() && $file->getExtension() == 'php') {
        $path = $file->getPathname();
        $content = file_get_contents($path);

        $marker1 = 'error_log($e->getMessage()); <?php';
        $pos1 = strpos($content, $marker1);
        if ($pos1 !== false) {
            $inner_start = $pos1 + strlen('error_log($e->getMessage()); ');
            $pos2 = strpos($content, "SESSION['mensaje'] =", $inner_start);

            if ($pos2 !== false) {
                $end_content = $pos2;
                while ($end_content > $inner_start && !in_array($content[$end_content - 1], ['>', '}'])) {
                    $end_content--;
                }

                $original = substr($content, $inner_start, $end_content - $inner_start);

                $fixed = preg_replace('/(\$_SESSION\[\s*\'mensaje\'\s*\]\s*=\s*(?:\"|\').*?)(?:\"|\')\s*\.\s*\$e->getMessage\(\);/', 'error_log($e->getMessage()); $1 Intente nuevamente.";', $original);
                $fixed = str_replace("require_once '../../config/database.php';", "require_once __DIR__ . '/../../config/database.php';", $fixed);

                file_put_contents($path, $fixed);
                echo "Restored and fixed $path \n";
            }
        } else {
            $pos_bad = strpos($content, "SESSION['mensaje'] =");
            if ($pos_bad !== false && strpos($content, "<?php") === 0) {
                $last_php = strrpos($content, '?>');
                if ($last_php !== false && $pos_bad > $last_php) {
                    $fixed = substr($content, 0, $last_php + 2);
                    $fixed = str_replace("require_once '../../config/database.php';", "require_once __DIR__ . '/../../config/database.php';", $fixed);
                    file_put_contents($path, $fixed);
                    echo "Trimmed $path \n";
                }
            }
        }
    }
}
