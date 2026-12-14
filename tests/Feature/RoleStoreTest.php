<?php

use App\Enums\UserStatus;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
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

test('an unauthenticated user cannot create a role', function () {
    $response = $this->postJson(route('roles.store'), [
        'name' => 'Test Role',
    ]);

    $response->assertUnauthorized();
    $this->assertDatabaseMissing('roles', [
        'name' => 'Test Role',
    ]);
});

test('an unauthorized user cannot create a role', function () {
    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles.store'), [
        'name' => 'Test Role',
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
    $this->assertDatabaseMissing('roles', [
        'name' => 'Test Role',
    ]);
});

test('an inactive user cannot create a role', function () {
    $this->user->update(['status' => UserStatus::INACTIVE]);

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles.store'), [
        'name' => 'Test Role',
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Your account is inactive. Please contact support.',
    ]);
    $this->assertDatabaseMissing('roles', [
        'name' => 'Test Role',
    ]);
});

test('an authenticated and authorized user can create a role', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles.store'), [
        'name' => 'Test Role',
    ]);

    $response->assertCreated();
    $this->assertDatabaseHas('roles', [
        'name' => 'Test Role',
    ]);
});

test('an SQL-like injection attempt in the role name is handled safely', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $maliciousInput = "Test Role'; DROP TABLE roles; --";

    $response = $this->withToken($token)->postJson(route('roles.store'), [
        'name' => $maliciousInput,
    ]);

    // The request should be successful, but the malicious input should be treated as a string
    $response->assertCreated();
    $this->assertDatabaseHas('roles', [
        'name' => $maliciousInput,
    ]);

    // Ensure the roles table still exists
    $this->assertTrue(Schema::hasTable('roles'));
});

test('a role name that already exists cannot be created again', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;

    // Create the first role
    $this->withToken($token)->postJson(route('roles.store'), [
        'name' => 'Unique Role',
    ])->assertCreated();

    // Attempt to create the same role again
    $response = $this->withToken($token)->postJson(route('roles.store'), [
        'name' => 'Unique Role',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['name']);
});

test('a NULL name cannot be used to create a role', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles.store'), [
        'name' => null,
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['name']);
});

test('an empty string name cannot be used to create a role', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles.store'), [
        'name' => '',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['name']);
});

test('a user can assign a permission to the created role', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles.store'), [
        'name' => 'Permission Test Role',
        'permissions' => ['role.view', 'department.view']
    ]);

    $response->assertCreated();
    $this->assertDatabaseHas('roles', [
        'name' => 'Permission Test Role',
    ]);

    $role = Role::where('name', 'Permission Test Role')->first();
    $this->assertTrue($role->hasPermissionTo('role.view'));
    $this->assertTrue($role->hasPermissionTo('department.view'));
});

test('a user cannot assign a non-existent permission to the created role', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles.store'), [
        'name' => 'Invalid Permission Role',
        'permissions' => ['non.existent.permission']
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['permissions']);
    $this->assertDatabaseMissing('roles', [
        'name' => 'Invalid Permission Role',
    ]);
});

test('an empty string permission cannot be assigned to the created role', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles.store'), [
        'name' => 'Empty Permission Role',
        'permissions' => ['']
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['permissions']);
    $response->assertJson([
        'message' => 'The selected permissions is invalid.',
        'errors' => [
            'permissions' => ['The selected permissions is invalid.'],
        ],
    ]);
    $this->assertDatabaseMissing('roles', [
        'name' => 'Empty Permission Role',
    ]);
});

test('an SQL-like injection attempt in the permission name is handled safely', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('roles.store'), [
        'name' => 'Injection Test Role',
        'permissions' => ["role.view'; DROP TABLE permissions; --"]
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['permissions']);
    $response->assertJson([
        'message' => 'The selected permissions is invalid.',
        'errors' => [
            'permissions' => ['The selected permissions is invalid.'],
        ],
    ]);
    $this->assertDatabaseMissing('roles', [
        'name' => 'Injection Test Role',
    ]);

    // Ensure the permissions table still exists
    $this->assertTrue(Schema::hasTable('permissions'));
});
