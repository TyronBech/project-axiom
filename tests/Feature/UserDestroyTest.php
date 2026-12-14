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

    // User to be deleted in the destroy tests
    User::create([
        'department_id' => $this->department->id,
        'name' => 'User to Delete',
        'email' => 'delete@example.com',
        'password' => 'password',
    ]);

    $this->user->refresh();
});

test('an unauthenticated user cannot destroy a user', function () {
    $response = $this->deleteJson(route('users.destroy', ['user' => 2]));
    $response->assertStatus(401);
    $this->assertDatabaseHas('users', [
        'id' => 2,
        'name' => 'User to Delete',
    ]);
});

test('a user without permission cannot destroy a user', function () {
    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('users.destroy', ['user' => 2]));
    $response->assertStatus(403);
    $this->assertDatabaseHas('users', [
        'id' => 2,
        'name' => 'User to Delete',
    ]);
});

test('an inactive user cannot destroy a user', function () {
    $token = $this->user->createToken('test-token')->plainTextToken;

    $this->user->update(['status' => UserStatus::INACTIVE]);

    $response = $this->withToken($token)->deleteJson(route('users.destroy', ['user' => 2]));
    $response->assertStatus(403);
    $this->assertDatabaseHas('users', [
        'id' => 2,
        'name' => 'User to Delete',
    ]);
});

test('a user with permission can destroy a user', function () {
    $this->user->assignRole('user.admin');
    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('users.destroy', ['user' => 2]));
    $response->assertStatus(204);
    $this->assertSoftDeleted('users', [
        'id' => 2,
        'name' => 'User to Delete',
    ]);
});

test('an already deleted user cannot be deleted again', function () {
    $this->user->assignRole('user.admin');
    $token = $this->user->createToken('test-token')->plainTextToken;

    // First deletion
    $response = $this->withToken($token)->deleteJson(route('users.destroy', ['user' => 2]));
    $response->assertStatus(204);
    $this->assertSoftDeleted('users', [
        'id' => 2,
        'name' => 'User to Delete',
    ]);

    // Second deletion
    $response = $this->withToken($token)->deleteJson(route('users.destroy', ['user' => 2]));
    $response->assertStatus(404);
    $this->assertSoftDeleted('users', [
        'id' => 2,
        'name' => 'User to Delete',
    ]);
});

test('a sudden revoke of permission prevents user deletion', function () {
    $this->user->assignRole('user.admin');
    $token = $this->user->createToken('test-token')->plainTextToken;

    // Revoke the role before making the request
    $this->user->removeRole('user.admin');

    $response = $this->withToken($token)->deleteJson(route('users.destroy', ['user' => 2]));
    $response->assertStatus(403);
    $this->assertDatabaseHas('users', [
        'id' => 2,
        'name' => 'User to Delete',
    ]);
});

test('a user cannot delete themselves', function () {
    $this->user->assignRole('user.admin');
    $token = $this->user->createToken('test-token')->plainTextToken;

    $response = $this->withToken($token)->deleteJson(route('users.destroy', ['user' => $this->user->id]));
    $response->assertForbidden();
    $this->assertDatabaseHas('users', [
        'id' => $this->user->id,
        'name' => 'Test User',
    ]);
});
