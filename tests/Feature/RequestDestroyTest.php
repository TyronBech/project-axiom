<?php

use App\Enums\RequestPriority;
use App\Enums\UserStatus;
use App\Models\Department;
use App\Models\Request;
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
        'password' => bcrypt('password'),
    ]);

    $this->user->refresh();
});

test('an unauthenticated user cannot destroy a request', function () {
    $request = Request::create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'requester_id' => $this->user->id,
        'department_id' => $this->department->id,
    ]);

    $response = $this->deleteJson(route('requests.destroy', $request));

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Unauthenticated.',
    ]);
});

test('an unauthorized user cannot destroy a request', function () {
    $request = Request::create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'requester_id' => $this->user->id,
        'department_id' => $this->department->id,
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->deleteJson(route('requests.destroy', $request));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
    $this->assertDatabaseHas('requests', [
        'id' => $request->id,
        'title' => 'Test Request',
        'description' => 'This is a test request.',
    ]);
});

test('an inactive user cannot delete a request', function () {
    $this->user->update(['status' => UserStatus::INACTIVE->value]);

    $request = Request::create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'requester_id' => $this->user->id,
        'department_id' => $this->department->id,
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->deleteJson(route('requests.destroy', $request));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Your account is inactive. Please contact support.',
    ]);
    $this->assertDatabaseHas('requests', [
        'id' => $request->id,
        'title' => 'Test Request',
        'description' => 'This is a test request.',
    ]);
});

test('an authorized user can destroy a request', function () {
    $this->user->assignRole('department.editor');

    $request = Request::create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'requester_id' => $this->user->id,
        'department_id' => $this->department->id,
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->deleteJson(route('requests.destroy', $request));

    $response->assertNoContent();
    $this->assertSoftDeleted('requests', [
        'id' => $request->id,
        'title' => 'Test Request',
        'description' => 'This is a test request.',
    ]);
});

test('a user cannot delete other\'s request', function () {
    $otherUser = User::factory()->create([
        'department_id' => $this->department->id,
    ]);

    $request = Request::create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'requester_id' => $otherUser->id,
        'department_id' => $this->department->id,
    ]);

    $this->user->assignRole('department.editor');

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->deleteJson(route('requests.destroy', $request));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
    $this->assertDatabaseHas('requests', [
        'id' => $request->id,
        'title' => 'Test Request',
        'description' => 'This is a test request.',
    ]);
});

test('a user cannot delete an approved request', function () {
    $this->user->assignRole('department.editor');

    $request = Request::factory()->create([
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'status' => 'approved',
        'requester_id' => $this->user->id,
        'department_id' => $this->department->id,
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->deleteJson(route('requests.destroy', ['request' => $request->id]));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Approved requests cannot be deleted.',
    ]);
    $this->assertDatabaseHas('requests', [
        'id' => $request->id,
        'title' => 'Test Request',
        'description' => 'This is a test request.',
    ]);
});

test('a non-existing request returns a 404 error when attempting to delete', function () {
    $this->user->assignRole('department.editor');

    $nonExistingRequestId = 9999;

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->deleteJson(route('requests.destroy', ['request' => $nonExistingRequestId]));

    $response->assertNotFound();
});
