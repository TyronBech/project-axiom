<?php

use App\Enums\UserStatus;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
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

test('an unauthenticated user cannot update a role', function () {
    $role = Role::create(['name' => 'Test Role']);

    $response = $this->putJson(route('roles.update', $role), [
        'name' => 'Updated Role',
    ]);

    $response->assertUnauthorized();
    $this->assertDatabaseMissing('roles', [
        'name' => 'Updated Role',
    ]);
});

test('an unauthorized user cannot update a role', function () {
    $role = Role::create(['name' => 'Test Role']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->putJson(route('roles.update', $role), [
        'name' => 'Updated Role',
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
    $this->assertDatabaseMissing('roles', [
        'name' => 'Updated Role',
    ]);
});

test('an inactive user cannot update a role', function () {
    $this->user->update(['status' => UserStatus::INACTIVE]);

    $role = Role::create(['name' => 'Test Role']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->putJson(route('roles.update', $role), [
        'name' => 'Updated Role',
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Your account is inactive. Please contact support.',
    ]);
    $this->assertDatabaseMissing('roles', [
        'name' => 'Updated Role',
    ]);
});

test('an authenticated and authorized user can update a role', function () {
    $this->user->assignRole('role.manager');

    $role = Role::create(['name' => 'Test Role']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->putJson(route('roles.update', $role), [
        'name' => 'Updated Role',
    ]);

    $response->assertOk();
    $response->assertJson([
        'message' => 'Role updated successfully',
    ]);
    $this->assertDatabaseHas('roles', [
        'name' => 'Updated Role',
    ]);
});

test('updating a role with invalid data returns validation errors', function () {
    $this->user->assignRole('role.manager');

    $role = Role::create(['name' => 'Test Role']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->putJson(route('roles.update', $role), [
        'name' => '', // Invalid name
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['name']);
});

test('updating a role with non-existent permissions returns validation errors', function () {
    $this->user->assignRole('role.manager');

    $role = Role::create(['name' => 'Test Role']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->putJson(route('roles.update', $role), [
        'name' => 'Updated Role',
        'permissions' => ['non-existent-permission'],
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['permissions.0']);
});

test('updating a role with valid permissions updates the role successfully', function () {
    $this->user->assignRole('role.manager');

    $role = Role::create(['name' => 'Test Role']);
    $permission = Permission::create(['name' => 'test.permission']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->putJson(route('roles.update', $role), [
        'name' => 'Updated Role',
        'permissions' => [$permission->name],
    ]);

    $response->assertOk();
    $response->assertJson([
        'message' => 'Role updated successfully',
    ]);
    $this->assertDatabaseHas('roles', [
        'name' => 'Updated Role',
    ]);
    $this->assertTrue($role->fresh()->hasPermissionTo($permission));
});
test('an SQL-like injection attempt in the role name is handled safely', function () {
    $this->user->assignRole('role.manager');

    $role = Role::create(['name' => 'Test Role']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $maliciousInput = "Updated Role'; DROP TABLE roles; --";

    $response = $this->withToken($token)->putJson(route('roles.update', $role), [
        'name' => $maliciousInput,
    ]);

    $response->assertOk();
    $response->assertJson([
        'message' => 'Role updated successfully',
    ]);
    $this->assertDatabaseHas('roles', [
        'name' => $maliciousInput,
    ]);
    // Ensure the roles table still exists
    $this->assertTrue(Schema::hasTable('roles'));
});

test('updating a role with an already existing role name returns a validation error', function () {
    $this->user->assignRole('role.manager');

    $existingRole = Role::create(['name' => 'Existing Role']);
    $roleToUpdate = Role::create(['name' => 'Test Role']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->putJson(route('roles.update', $roleToUpdate), [
        'name' => $existingRole->name, // Attempt to update to an existing role name
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['name']);
});

test('updating a role with an empty permissions array removes all permissions from the role', function () {
    $this->user->assignRole('role.manager');

    $role = Role::create(['name' => 'Test Role']);
    $permission = Permission::create(['name' => 'test.permission']);
    $role->givePermissionTo($permission);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->putJson(route('roles.update', $role), [
        'name' => 'Updated Role',
        'permissions' => [], // Empty permissions array
    ]);

    $response->assertOk();
    $response->assertJson([
        'message' => 'Role updated successfully',
    ]);
    $this->assertDatabaseHas('roles', [
        'name' => 'Updated Role',
    ]);
    $this->assertFalse($role->fresh()->hasPermissionTo($permission));
});

test('updating a soft-deleted role returns a 404 error', function () {
    $this->user->assignRole('role.manager');

    $role = Role::create(['name' => 'Test Role']);
    $role->delete(); // Soft delete the role

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->putJson(route('roles.update', $role), [
        'name' => 'Updated Role',
    ]);

    $response->assertNotFound();
});

test('updating a role with soft-deleted permissions returns a validation error', function () {
    $this->user->assignRole('role.manager');

    $role = Role::create(['name' => 'Test Role']);
    $permission = Permission::create(['name' => 'test.permission']);
    $permission->delete(); // Soft delete the permission

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->putJson(route('roles.update', $role), [
        'name' => 'Updated Role',
        'permissions' => [$permission->name],
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['permissions.0']);
});
