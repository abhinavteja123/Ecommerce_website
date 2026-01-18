<?php
$directory = __DIR__;
$excludeDirs = ['vendor', '.git', 'node_modules'];
$count = 0;

function replaceInFile($file) {
    global $count;
    $content = file_get_contents($file);
    $newContent = str_replace('/', '/', $content);
    
    if ($content !== $newContent) {
        file_put_contents($file, $newContent);
        $count++;
        echo "✓ Fixed: " . basename($file) . "\n";
    }
}

function scanDirectory($dir) {
    global $excludeDirs;
    
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        
        if (is_dir($path)) {
            if (!in_array($item, $excludeDirs)) {
                scanDirectory($path);
            }
        } elseif (is_file($path)) {
            $ext = pathinfo($path, PATHINFO_EXTENSION);
            if (in_array($ext, ['php', 'js', 'html', 'css'])) {
                replaceInFile($path);
            }
        }
    }
}

echo "Fixing all / references...\n\n";
scanDirectory($directory);
echo "\n✓ Fixed $count files total\n";
?>
