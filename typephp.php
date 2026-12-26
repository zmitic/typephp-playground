<?php

declare(strict_types=1);

return [
    'enabled' => false,
    'eliminate_statically_proven_checks' => true,
    'auto_boot' => true,
    'on_violation' => 'throw',
    'report_file' => null,
    'fail_on_report' => false,
    'fail_on_zero_files' => false,
    'redact_values' => false,
    'params' => true,
    'returns' => true,
    'params_out' => true,
    'self_out' => true,
    'strict_return_generic_invariance' => true,
    'vendor_boundary_only' => true,
    'magic_properties' => [
        'write' => false,
        'read' => false,
    ],
    'magic_methods' => true,
    'respect_ignore_tags' => true,
    'ignore_trace_depth' => 25,
    'array_validation' => 'full',
    'respect_native_nullability' => true,
    'cache' => true,
    'cache_dir' => null,
    'cache_check_mtime' => true,
    'extensions' => [
    ],
    'stubs' => [
        // for runtime checks, a stub for a vendor class only works when that class's file is in 'include' below
        // these are for the editor, which needs no 'include': they tell it that the class is generic
        'stubs/Doctrine/QueryBuilder.stubphp',
        'vendor/psalm/plugin-symfony/src/Stubs/common/Component/Form',
        'stubs/Symfony/Component/Uid/AbstractUid.stubphp',
    ],
    'inline_vars' => [
        'properties' => true,
        'generics' => true,
        'callables' => true,
        'scalars' => true,
        'arrays' => true,
        'objects' => true,
    ],
    'include' => [
        'vendor/symfony/uid/AbstractUid.php',
        'src/**',
        'app/**',
        'tests/**',
    ],
    'exclude' => [
        'vendor/**',
        'storage/**',
        'var/**',
        'cache/**',
    ],
    'lang' => [
        'paths' => [
            'src/**',
        ],
        'out_dir' => 'dist',
        'fmt' => [
            'not_operator_space' => false,
            'sort_imports' => 'length',
        ],
        'hooks' => [
            'after_build' => [
                // App\Build\OptimizeAutoloadHook::class,
            ],
        ],
    ],
];
