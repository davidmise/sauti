<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\AdminUser;
use App\Models\Role;
use App\Models\Permission;

class AdminAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_admin_can_login_with_email()
    {
        // Create a test admin with known password
        $testAdmin = AdminUser::create([
            'username' => 'testadmin',
            'email' => 'test@example.com',
            'password_hash' => bcrypt('testpassword'),
            'first_name' => 'Test',
            'last_name' => 'Admin',
            'status' => 'active'
        ]);

        $response = $this->post('/api/admin/login', [
            'email' => 'test@example.com',
            'password' => 'testpassword'
        ]);

        $response->assertStatus(200)
                 ->assertJson(['status' => 'success']);

        // Clean up
        $testAdmin->delete();
    }

    public function test_admin_can_login_with_username()
    {
        // Create a test admin with known password
        $testAdmin = AdminUser::create([
            'username' => 'testadmin2',
            'email' => 'test2@example.com',
            'password_hash' => bcrypt('testpassword'),
            'first_name' => 'Test',
            'last_name' => 'Admin',
            'status' => 'active'
        ]);

        $response = $this->post('/api/admin/login', [
            'email' => 'testadmin2', // Using username in email field
            'password' => 'testpassword'
        ]);

        $response->assertStatus(200)
                 ->assertJson(['status' => 'success']);

        // Clean up
        $testAdmin->delete();
    }

    public function test_admin_login_fails_with_wrong_password()
    {
        // Use existing admin from database
        $admin = AdminUser::first();

        if (!$admin) {
            $this->markTestSkipped('No admin users found in database');
        }

        $response = $this->post('/api/admin/login', [
            'email' => $admin->email,
            'password' => 'wrongpassword'
        ]);

        $response->assertStatus(422);
    }

    public function test_inactive_admin_cannot_login()
    {
        // Create an inactive test admin
        $testAdmin = AdminUser::create([
            'username' => 'inactiveadmin',
            'email' => 'inactive@example.com',
            'password_hash' => bcrypt('testpassword'),
            'first_name' => 'Inactive',
            'last_name' => 'Admin',
            'status' => 'inactive'
        ]);

        $response = $this->post('/api/admin/login', [
            'email' => 'inactive@example.com',
            'password' => 'testpassword'
        ]);

        $response->assertStatus(422);

        // Clean up
        $testAdmin->delete();
    }

    public function test_authenticated_admin_can_access_me_endpoint()
    {
        // Create a test admin with known password
        $testAdmin = AdminUser::create([
            'username' => 'testadmin3',
            'email' => 'test3@example.com',
            'password_hash' => bcrypt('testpassword'),
            'first_name' => 'Test',
            'last_name' => 'Admin',
            'status' => 'active'
        ]);

        // Login first to establish session
        $this->post('/api/admin/login', [
            'email' => 'test3@example.com',
            'password' => 'testpassword'
        ]);

        // Then access the me endpoint
        $response = $this->get('/api/admin/me');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'id',
                     'username',
                     'email',
                     'first_name',
                     'last_name'
                 ]);

        // Clean up
        $testAdmin->delete();
    }

    public function test_unauthenticated_request_to_me_returns_401()
    {
        $response = $this->get('/api/admin/me');

        $response->assertStatus(401);
    }
}
