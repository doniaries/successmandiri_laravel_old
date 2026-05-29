<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$role = \Spatie\Permission\Models\Role::where('name', 'Kasir')->first();
if ($role) {
    echo "Permissions for Kasir (" . $role->permissions->count() . "): " . implode(', ', $role->permissions->pluck('name')->toArray()) . "\n";
} else {
    echo "Role 'Kasir' not found.\n";
}
