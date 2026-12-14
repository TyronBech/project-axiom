<?php

use App\Enums\UserStatus;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

pest()->uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->department = Department::create([
        'code' => 'TEST',
        'name' => 'Test Department',
    ]);


    $this->user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => bcrypt('password'),
    ]);

    $this->user->refresh();
});

test('an unauthenticated user cannot destroy a role', function () {
    $role = Role::create(['name' => 'Test Role']);

    $response = $this->deleteJson(route('roles.destroy', $role));

    $response->assertUnauthorized();
    $this->assertDatabaseHas('roles', [
        'name' => 'Test Role',
    ]);
});

test('an unauthorized user cannot destroy a role', function () {
    $role = Role::create(['name' => 'Test Role']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('roles.destroy', $role));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
    $this->assertDatabaseHas('roles', [
        'name' => 'Test Role',
    ]);
});

test('an inactive user cannot destroy a role', function () {
    $role = Role::create(['name' => 'Test Role']);

    $this->user->update(['status' => UserStatus::INACTIVE]);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('roles.destroy', $role));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Your account is inactive. Please contact support.',
    ]);
    $this->assertDatabaseHas('roles', [
        'name' => 'Test Role',
    ]);
});

test('a user without a permission cannot destroy a role', function () {
    $role = Role::create(['name' => 'Test Role']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('roles.destroy', $role));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
    $this->assertDatabaseHas('roles', [
        'name' => 'Test Role',
    ]);
});

test('an authorized user can destroy a role', function () {
    $role = Role::create(['name' => 'Test Role']);

    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('roles.destroy', $role));

    $response->assertNoContent();
    $this->assertDatabaseMissing('roles', [
        'name' => 'Test Role',
    ]);
});

test('an authorized user cannot destroy a non-existent role', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('roles.destroy', 999));

    $response->assertNotFound();
});

test('an expired token cannot be used to destroy a role', function () {
    $role = Role::create(['name' => 'Test Role']);

    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token', [], now()->subMinutes(10))->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('roles.destroy', $role));

    $response->assertUnauthorized();
    $this->assertDatabaseHas('roles', [
        'name' => 'Test Role',
    ]);
});
