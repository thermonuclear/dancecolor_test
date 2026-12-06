<?php

declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    ->in(__DIR__)
    ->exclude(['vendor', 'node_modules', 'runtime', 'build', 'web/assets', 'web/app', 'tests/_output', 'tests/_support/_generated', 'config/local'])
    ->name('*.php')
    ->notName('.php-cs-fixer.dist.php');

/**
 * Правила форматирования: PSR-12.
 */
return (new PhpCsFixer\Config())
    ->setRules([
        '@PSR12' => true,
        'array_syntax' => ['syntax' => 'short'],
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
        'single_quote' => true,
        'trailing_comma_in_multiline' => true,
    ])
    ->setFinder($finder);
