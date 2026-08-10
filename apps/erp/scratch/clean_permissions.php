<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$routes = \Route::getRoutes()->getRoutesByMethod()['GET'] ?? [];
$activeKeys = [];

foreach ($routes as $route) {
    $uri = trim($route->uri(), '/');
    $isTargetRoute = str_starts_with($uri, 'owner/') || 
                     str_starts_with($uri, 'manager/') || 
                     str_starts_with($uri, 'employee/') || 
                     str_starts_with($uri, 'cs/') || 
                     $uri === 'assets' ||
                     $uri === 'dashboard' ||
                     $uri === 'profile';

    if (!$isTargetRoute) continue;
    if (str_contains($uri, '{')) continue;

    $menuKey = \App\Http\Middleware\SystemAccessMiddleware::getMenuKeyFromPath($uri);
    if (!$menuKey) {
        $menuKey = str_replace(['/', '-'], '_', $uri);
    }
    $activeKeys[] = $menuKey;
}

// Pemicu sync dynamic permissions
(new \App\Livewire\Owner\SystemAccess())->mount();

$activeKeys = array_unique($activeKeys);
echo "Active Route Permission Keys (" . count($activeKeys) . "):\n";
print_r($activeKeys);

echo "\nPermissions currently in DB:\n";
$dbPermissions = \App\Models\Permission::all();
foreach ($dbPermissions as $p) {
    $status = in_array($p->menu_key, $activeKeys) ? 'ACTIVE' : 'ORPHAN/TRASH';
    echo "Key: " . str_pad($p->menu_key, 35) . " | Name: " . str_pad($p->menu_name ?: 'none', 30) . " | Status: " . $status . "\n";
}
