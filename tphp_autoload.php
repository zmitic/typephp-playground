<?php

declare(strict_types=1);

// Bridge autoloader for TypePHP (.tphp) projects. Commit this file and register it in
// composer.json under "autoload.files" (e.g. "files": ["tphp_autoload.php"]).
// Safe in dev, static analysis, parallel tests, and production without `typephp/lang`.

$__tphpJitActive = class_exists(\TypePHP\Lang\Internal\Autoload\TphpAutoloader::class, false)
    && \TypePHP\Lang\Internal\Autoload\TphpAutoloader::isRegistered();
$__tphpDistAutoload = __DIR__ . '/dist/autoload.php';

if ((! $__tphpJitActive || getenv('TPHP_USE_DIST') === '1') && is_file($__tphpDistAutoload)) {
    $__tphpLoadTarget = $__tphpDistAutoload;
    unset($__tphpJitActive, $__tphpDistAutoload);
    require_once $__tphpLoadTarget;
    unset($__tphpLoadTarget);

    return;
}

if (! $__tphpJitActive) {
    if (! class_exists(\TypePHP\Lang\Lang::class, false)) {
        throw new \RuntimeException('Missing compiled autoloader \'dist/autoload.php\'. Run `vendor/bin/tphp build` before uninstalling `typephp/lang`.');
    }
    unset($__tphpJitActive, $__tphpDistAutoload);

    return;
}

unset($__tphpJitActive, $__tphpDistAutoload);
