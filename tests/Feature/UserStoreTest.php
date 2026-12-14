<?php

use App\Enums\UserStatus;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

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
        'password' => 'password',
    ]);

    $this->user->refresh();
});

test('an authenticated user can create a new user', function () {
    $this->user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $newUserData = [
        'department_id' => $this->department->id,
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'password',
    ];

    $response = $this->withToken($token)->postJson(route('users.store'), $newUserData);

    $response->assertCreated();
    $this->assertDatabaseHas('users', [
        'name' => 'New User',
        'email' => 'newuser@example.com',
    ]);
});

test('an unauthenticated user cannot create a new user', function () {
    $newUserData = [
        'department_id' => $this->department->id,
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'password',
    ];

    $response = $this->postJson(route('users.store'), $newUserData);

    $response->assertUnauthorized();
    $this->assertDatabaseCount('users', 1);
});

test('an authenticated user without permission cannot create a new user', function () {
    $token = $this->user->createToken('test-token')->plainTextToken;

    $newUserData = [
        'department_id' => $this->department->id,
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'password',
    ];

    $response = $this->withToken($token)->postJson(route('users.store'), $newUserData);

    $response->assertForbidden();
    $this->assertDatabaseCount('users', 1);
});

test('an inactive user cannot create a new user', function () {
    $this->user->update(['status' => UserStatus::INACTIVE]);
    $this->user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $newUserData = [
        'department_id' => $this->department->id,
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'password',
    ];

    $response = $this->withToken($token)->postJson(route('users.store'), $newUserData);

    $response->assertForbidden();
    $this->assertDatabaseCount('users', 1);
});

test('an empty request cannot create a new user', function () {
    $this->user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->postJson(route('users.store'), []);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['department_id', 'name', 'email', 'password']);
    $this->assertDatabaseCount('users', 1);
});

test('a request with invalid data cannot create a new user', function () {
    $this->user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $invalidUserData = [
        'department_id' => 999, // Non-existent department
        'name' => '', // Empty name
        'email' => 'invalid-email', // Invalid email format
        'password' => 'short', // Password too short
    ];

    $response = $this->withToken($token)->postJson(route('users.store'), $invalidUserData);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['department_id', 'name', 'email', 'password']);
    $this->assertDatabaseCount('users', 1);
});

test('a request with a duplicate email cannot create a new user', function () {
    $this->user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $duplicateEmailData = [
        'department_id' => $this->department->id,
        'name' => 'Another User',
        'email' => 'test@example.com', // Duplicate email
        'password' => 'password',
    ];

    $response = $this->withToken($token)->postJson(route('users.store'), $duplicateEmailData);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['email']);
    $this->assertDatabaseCount('users', 1);
});

test('a request with soft-deleted department cannot create a new user', function () {
    $this->user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $softDeletedDepartment = Department::create([
        'code' => 'SOFT',
        'name' => 'Soft Deleted Department',
    ]);
    $softDeletedDepartment->delete();

    $newUserData = [
        'department_id' => $softDeletedDepartment->id,
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'password',
    ];

    $response = $this->withToken($token)->postJson(route('users.store'), $newUserData);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['department_id']);
    $response->assertJsonFragment(['department_id' => ['The selected department does not exist.']]);
    $this->assertDatabaseCount('users', 1);
});

test('an SQL injection attempt in name field is treated as a literal value', function () {
    $this->user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $sqlInjectionData = [
        'department_id' => $this->department->id,
        'name' => "Robert'); DROP TABLE users;--",
        'email' => 'sqlinjection@example.com',
        'password' => 'password',
    ];

    $response = $this->withToken($token)->postJson(route('users.store'), $sqlInjectionData);

    $response->assertCreated();
    $this->assertDatabaseHas('users', [
        'name' => "Robert'); DROP TABLE users;--",
        'email' => 'sqlinjection@example.com',
    ]);
});

test('a non-existing department cannot be used to create users', function () {
    $this->user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $newUserData = [
        'department_id' => 9999, // Non-existing department
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'password',
    ];

    $response = $this->withToken($token)->postJson(route('users.store'), $newUserData);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['department_id']);
    $response->assertJsonFragment(['department_id' => ['The selected department does not exist.']]);
    $this->assertDatabaseCount('users', 1);
});
