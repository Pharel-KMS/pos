<?php
$path = 'D:\pos';
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
foreach ($iterator as $file) {
    if ($file->isFile() && pathinfo($file->getFilename(), PATHINFO_EXTENSION) === 'php') {
        $content = file_get_contents($file->getPathname());
        if (strpos($content, '<footer') !== false) {
            echo "Found footer in: " . $file->getPathname() . "\n";
            $idx = strpos($content, '<footer');
            echo substr($content, max(0, $idx - 50), 500) . "\n---\n";
        }
    }
}
