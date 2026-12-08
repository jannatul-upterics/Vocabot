<?php

use Composer\Autoload\ClassLoader;

$autoloadPath = file_exists(__DIR__.'/../vendor/autoload.php')
    ? __DIR__.'/../vendor/autoload.php'
    : __DIR__.'/../../vendor/autoload.php';

$loader = require $autoloadPath;

if ($loader instanceof ClassLoader) {
    $appDir = dirname(__DIR__).'/app';
    if (is_dir($appDir)) {
        $classMap = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appDir));
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $subPath = substr($file->getPathname(), strlen($appDir) + 1);
                $className = 'App\\'.str_replace(['/', '\\', '.php'], ['\\', '\\', ''], $subPath);
                $classMap[$className] = $file->getPathname();
            }
        }
        $loader->addClassMap($classMap);
        $loader->setPsr4('App\\', [$appDir]);
        $loader->setPsr4('Tests\\', [dirname(__DIR__).'/tests']);
        $loader->addClassMap([
            'Tests\\TestCase' => dirname(__DIR__).'/tests/TestCase.php',
        ]);
    }
}
