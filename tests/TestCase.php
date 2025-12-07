<?php

namespace Tests;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        // Run role and permission seeder
        $this->artisan('db:seed', ['--class' => 'RolePermissionSeeder']);

        // Create location and user for testing
        $this->location = Location::factory()->create();
        $this->user = User::factory()->create();

        // Give user super_admin role
        $this->user->assignRole('super_admin');

        // Attach user to location
        $this->user->locations()->attach($this->location->id, ['is_primary' => true]);

        // Set location header for API requests
        $this->withHeaders([
            'X-Location-ID' => $this->location->id,
            'current_location_id' => $this->location->id,
        ]);

        // Authenticate user
        $this->actingAs($this->user);
    }
}
