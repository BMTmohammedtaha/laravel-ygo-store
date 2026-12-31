<?php

namespace Database\Seeders;

use App\Services\Auth\RoleProvisioner;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $provisioner = app(RoleProvisioner::class);
        $provisioner->ensure('admin');
        $provisioner->ensure('customer');
        $provisioner->ensure('product_owner');
    }
}
