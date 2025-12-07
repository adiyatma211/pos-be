<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

$kernel->bootstrap();

echo "Checking database state...\n";
echo "Users: " . App\Models\User::count() . "\n";
echo "Roles: " . Spatie\Permission\Models\Role::count() . "\n";
echo "Permissions: " . Spatie\Permission\Models\Permission::count() . "\n";
echo "Locations: " . App\Models\Location::count() . "\n";

// Check permission tables directly
$tables = ['permissions', 'roles', 'model_has_permissions', 'model_has_roles', 'role_has_permissions'];

echo "\nPermission table counts:\n";
foreach ($tables as $table) {
    try {
        $count = Illuminate\Support\Facades\DB::table($table)->count();
        echo "$table: $count\n";
    } catch (Exception $e) {
        echo "$table: ERROR - " . $e->getMessage() . "\n";
    }
}

// Check first user
$user = App\Models\User::first();
if ($user) {
    echo "\nFirst user details:\n";
    echo "ID: " . $user->id . "\n";
    echo "Name: " . $user->name . "\n";
    echo "Email: " . $user->email . "\n";
    echo "Roles: " . $user->roles->pluck('name')->join(', ') . "\n";
    echo "Permissions: " . $user->getAllPermissions()->pluck('name')->join(', ') . "\n";
}