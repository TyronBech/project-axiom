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

test('an unauthenticated user cannot assign roles', function () {
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);
    $role = Role::create(['name' => 'admin']);

    $response = $this->postJson(route('roles-assignment.assign', ['user' => $user->id]), [
        'role' => $role->name,
    ]);

    $response->assertUnauthorized();
    $this->assertDatabaseMissing('model_has_roles', [
        'model_id' => $user->id,
        'role_id' => $role->id,
    ]);
});

test('an inactive user cannot assign roles', function () {
    $this->user->update(['status' => UserStatus::INACTIVE]);

    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);
    $role = Role::create(['name' => 'admin']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles-assignment.assign', ['user' => $user->id]), [
        'role' => $role->name,
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Your account is inactive. Please contact support.',
    ]);
    $this->assertDatabaseMissing('model_has_roles', [
        'model_id' => $user->id,
        'role_id' => $role->id,
    ]);
});

test('an unauthorized user cannot assign roles', function () {
    $this->user->assignRole('department.viewer');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);
    $role = Role::create(['name' => 'admin']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles-assignment.assign', ['user' => $user->id]), [
        'role' => $role->name,
    ]);

    $response->assertForbidden();
    $this->assertDatabaseMissing('model_has_roles', [
        'model_id' => $user->id,
        'role_id' => $role->id,
    ]);
});

test('an authorized user can assign roles', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);
    $role = Role::create(['name' => 'admin']);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles-assignment.assign', ['user' => $user->id]), [
        'roles' => [$role->name],
    ]);

    $response->assertOk();
    $response->assertJson([
        'message' => 'Roles assigned successfully.',
    ]);
    $this->assertDatabaseHas('model_has_roles', [
        'model_id' => $user->id,
        'role_id' => $role->id,
    ]);
});

test('assigning roles with invalid data returns validation errors', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles-assignment.assign', ['user' => $user->id]), [
        'roles' => ['nonexistent_role'],
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['roles.0']);
});

test('assigning roles without required data returns validation errors', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles-assignment.assign', ['user' => $user->id]), []);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['roles']);
});

test('assigning roles with non-array data returns validation errors', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles-assignment.assign', ['user' => $user->id]), [
        'roles' => 'not_an_array',
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['roles']);
});

test('assigning roles with empty array returns validation errors', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles-assignment.assign', ['user' => $user->id]), [
        'roles' => [],
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['roles']);
});

test('assigning roles with mixed valid and invalid roles returns validation errors', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles-assignment.assign', ['user' => $user->id]), [
        'roles' => ['role.admin', 'nonexistent_role'],
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['roles.1']);
});

test('assigning multiple roles to a user works correctly', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles-assignment.assign', ['user' => $user->id]), [
        'roles' => ['role.manager', 'user.admin'],
    ]);

    $response->assertOk();
    $response->assertJson(['message' => 'Roles assigned successfully.']);
});

test('a user can update roles of another user if authorized', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);

    $user->assignRole('department.viewer');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('roles-assignment.update', ['user' => $user->id]), [
        'roles' => ['role.manager', 'user.admin'],
    ]);

    $response->assertOk();
    $this->assertDatabaseHas('model_has_roles', [
        'model_id' => $user->id,
        'role_id' => Role::where('name', 'role.manager')->first()->id,
    ]);
    $this->assertDatabaseHas('model_has_roles', [
        'model_id' => $user->id,
        'role_id' => Role::where('name', 'user.admin')->first()->id,
    ]);
    $this->assertDatabaseMissing('model_has_roles', [
        'model_id' => $user->id,
        'role_id' => Role::where('name', 'department.viewer')->first()->id,
    ]);
    $response->assertJson(['message' => 'Roles updated successfully.']);
});

test('an SQL-like injection attempt in role names is handled safely', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles-assignment.assign', ['user' => $user->id]), [
        'roles' => ["role.manager'; DROP TABLE users; --", 'user.admin'],
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['roles.0']);
});

test('removing roles from a user works correctly', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);

    $user->assignRole('role.manager');
    $user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('roles-assignment.remove', ['user' => $user->id]), [
        'roles' => ['role.manager'],
    ]);

    $response->assertOk();
    $this->assertDatabaseMissing('model_has_roles', [
        'model_id' => $user->id,
        'role_id' => Role::where('name', 'role.manager')->first()->id,
    ]);
    $this->assertDatabaseHas('model_has_roles', [
        'model_id' => $user->id,
        'role_id' => Role::where('name', 'user.admin')->first()->id,
    ]);
    $response->assertJson(['message' => 'Roles removed successfully.']);
});

test('removing roles with invalid data returns validation errors', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);

    $user->assignRole('role.manager');
    $user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('roles-assignment.remove', ['user' => $user->id]), [
        'roles' => ['invalid.role'],
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['roles.0']);
});

test('removing all roles from a user works correctly', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);

    $user->assignRole('role.manager');
    $user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('roles-assignment.remove', ['user' => $user->id]), [
        'roles' => ['role.manager', 'user.admin'],
    ]);

    $response->assertOk();
    $this->assertDatabaseMissing('model_has_roles', [
        'model_id' => $user->id,
        'role_id' => Role::where('name', 'role.manager')->first()->id,
    ]);
    $this->assertDatabaseMissing('model_has_roles', [
        'model_id' => $user->id,
        'role_id' => Role::where('name', 'user.admin')->first()->id,
    ]);
    $response->assertJson(['message' => 'Roles removed successfully.']);
});

test('removing roles with expired token returns unauthorized', function () {
    $this->user->assignRole('role.manager');
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Test User 2',
        'email' => 'test2@example.com',
        'password' => bcrypt('password'),
    ]);

    $user->assignRole('role.manager');
    $user->assignRole('user.admin');

    $token = $this->user->createToken('test-token', [], now()->subMinutes(10))->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('roles-assignment.remove', ['user' => $user->id]), [
        'roles' => ['role.manager', 'user.admin'],
    ]);

    $response->assertUnauthorized();
});
