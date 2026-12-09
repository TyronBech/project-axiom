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



test('an unauthenticated user cannot view the role index', function () {
    $response = $this->getJson(route('roles.index'));

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Unauthenticated.',
    ]);
});

test('an authenticated user without the role.view permission cannot view the role index', function () {
    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('roles.index'));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
});

test('a user with expired token cannot view the role index', function () {
    $token = $this->user->createToken('test-token', [], now()->subMinutes(10))->plainTextToken;
    $response = $this->withToken($token)->getJson(route('roles.index'));

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Unauthenticated.',
    ]);
});

test('an inactive user cannot view the role index', function () {
    $this->user->update(['status' => UserStatus::INACTIVE]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('roles.index'));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Your account is inactive. Please contact support.',
    ]);
});

test('an authenticated user with the role.view permission can view the role index', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('roles.index'));

    $response->assertOk();
});

test('an authenticated user with the role.view permission can search for roles', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('roles.index', ['name' => 'manager']));

    $response->assertOk();
    $response->assertJsonFragment([
        'name' => 'role.manager',
    ]);
});

test('an SQL injection attempt in the role name filter does not cause an error', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('roles.index', ['name' => "role.manager' OR '1'='1"]));

    $response->assertOk();
    $response->assertJsonCount(0);
    $response->assertJsonMissing([
        'name' => "' OR '1'='1",
    ]);
});

test('an empty search query is unprocessable', function () {
    $this->user->assignRole('role.manager');

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('roles.index', ['name' => '']));

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['name']);
});

test('a soft-deleted role is not returned in the search results', function () {
    $this->user->assignRole('role.manager');

    $role = Role::create(['name' => 'role.to.delete']);
    $role->delete();

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('roles.index', ['name' => 'role.to.delete']));

    $response->assertOk();
    $response->assertJsonCount(0);
    $response->assertJsonMissing([
        'name' => 'role.to.delete',
    ]);
});
