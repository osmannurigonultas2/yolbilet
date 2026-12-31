<?php

$finder = PhpCsFixer\Finder::create()
    ->in(['public', 'src', 'tests', 'views'])
    ->name('*.php');

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(false)
    ->setRules(['@PSR12' => true])
    ->setFinder($finder);
