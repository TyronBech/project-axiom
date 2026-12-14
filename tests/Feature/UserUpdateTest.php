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

test('an unauthenticated user cannot update a user', function () {
    $updateData = [
        'name' => 'Updated User',
        'email' => 'test@example.com'
    ];

    $response = $this->patchJson(route('users.update', ['user' => $this->user->id]), $updateData);

    $response->assertUnauthorized();
    $this->assertDatabaseMissing('users', [
        'id' => $this->user->id,
        'name' => 'Updated User',
    ]);
});

test('an unauthorized user cannot update a user', function () {
    $updateData = [
        'name' => 'Updated User',
        'email' => 'updated@example.com'
    ];

    $this->user->assignRole('department.viewer');

    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->putJson(route('users.update', ['user' => $this->user->id]), $updateData);

    $response->assertForbidden();
    $this->assertDatabaseMissing('users', [
        'id' => $this->user->id,
        'name' => 'Updated User',
    ]);
});

test('an authentiacted and authorized user can update a user', function () {
    $updateData = [
        'name' => 'Updated User',
        'email' => 'updated@example.com'
    ];

    $this->user->assignRole('user.admin');
    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('users.update', $this->user), $updateData);

    $response->assertOk();
    $this->assertDatabaseHas('users', [
        'id' => $this->user->id,
        'name' => 'Updated User',
        'email' => 'updated@example.com'
    ]);
});

test('an authenticated and authorized user can update a user with partial data', function () {
    $updateData = [
        'name' => 'Partially Updated User',
    ];

    $this->user->assignRole('user.admin');
    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('users.update', $this->user), $updateData);

    $response->assertOk();
    $this->assertDatabaseHas('users', [
        'id' => $this->user->id,
        'name' => 'Partially Updated User',
        'email' => 'test@example.com'
    ]);
});

test('an empty update email does not change the user', function () {
    $updateData = [
        'name' => 'Updated User',
        'email' => '',
        'password' => '',
    ];

    $this->user->assignRole('user.admin');
    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('users.update', $this->user), $updateData);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['email', 'password']);
    $this->assertDatabaseHas('users', [
        'id' => $this->user->id,
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);
});

test('a user cannot use an email that is already taken by another user', function () {
    $anotherUser = User::create([
        'department_id' => $this->department->id,
        'name' => 'Another User',
        'email' => 'another@example.com',
        'password' => 'password',
    ]);

    $updateData = [
        'email' => 'another@example.com',
    ];

    $this->user->assignRole('user.admin');
    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('users.update', $this->user), $updateData);

    $response->assertUnprocessable();
    $response->assertJson([
        'message' => 'The email has already been taken.',
    ]);
    $response->assertJsonValidationErrors(['email']);
    $this->assertDatabaseHas('users', [
        'id' => $this->user->id,
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);
});

test('a user from another department cannot update a user', function () {
    $anotherDepartment = Department::create([
        'code' => 'ANOTHER',
        'name' => 'Another Department',
    ]);

    $anotherUser = User::create([
        'department_id' => $anotherDepartment->id,
        'name' => 'Another User',
        'email' => 'another@example.com',
        'password' => 'password',
    ]);

    $updateData = [
        'name' => 'Updated User',
    ];

    $this->user->assignRole('user.admin');
    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('users.update', $anotherUser), $updateData);

    $response->assertForbidden();
    $this->assertDatabaseHas('users', [
        'id' => $anotherUser->id,
        'name' => 'Another User',
        'email' => 'another@example.com',
    ]);
});

test('an inactive user cannot update a user', function () {
    $this->user->update(['status' => UserStatus::INACTIVE]);

    $updateData = [
        'name' => 'Updated User',
        'email' => 'updated@example.com',
        'password' => 'newpassword',
    ];

    $this->user->assignRole('user.admin');
    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('users.update', $this->user), $updateData);

    $response->assertForbidden();
    $this->assertDatabaseHas('users', [
        'id' => $this->user->id,
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);
});

test('a soft-deleted user cannot be updated', function () {
    $user = User::create([
        'department_id' => $this->department->id,
        'name' => 'Soft Deleted User',
        'email' => 'softdeleted@example.com',
        'password' => 'password',
    ]);

    $user->delete();

    $updateData = [
        'name' => 'Updated User',
        'email' => 'updated@example.com',
        'password' => 'newpassword',
    ];

    $this->user->assignRole('user.admin');
    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('users.update', $user), $updateData);

    $response->assertNotFound();
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Soft Deleted User',
        'email' => 'softdeleted@example.com',
    ]);
});
