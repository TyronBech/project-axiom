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

    $this->approvedUser = User::create([
        'department_id' => $this->department->id,
        'name' => 'Approved User',
        'email' => 'approveduser@example.com',
        'password' => bcrypt('password'),
    ]);

    $this->request = Request::create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'requester_id' => $this->approvedUser->id,
        'department_id' => $this->department->id,
    ]);

    $this->user->refresh();
});

test('an unauthenticated user cannot approve a request', function () {
    $response = $this->postJson(route('request.approval.approve', $this->request));

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Unauthenticated.',
    ]);
});

test('an unauthenticated user cannot reject a request', function () {
    $response = $this->postJson(route('request.approval.reject', $this->request));

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Unauthenticated.',
    ]);
});

test('an unauthorized user cannot approve a request', function () {
    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('request.approval.approve', $this->request));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
});

test('an unauthorized user cannot reject a request', function () {
    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('request.approval.reject', $this->request));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
});

test('an inactive user cannot approve a request', function () {
    $this->user->update(['status' => UserStatus::INACTIVE->value]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('request.approval.approve', $this->request));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Your account is inactive. Please contact support.',
    ]);
});

test('an inactive user cannot reject a request', function () {
    $this->user->update(['status' => UserStatus::INACTIVE->value]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('request.approval.reject', $this->request));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Your account is inactive. Please contact support.',
    ]);
});

test('an authorized user can approve a request', function () {
    $this->user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('request.approval.approve', $this->request), [
        'remarks' => 'Approved for processing.',
    ]);

    $response->assertOk();
    $response->assertJson([
        'message' => 'Request approved successfully.',
    ]);
});

test('an authorized user can reject a request', function () {
    $this->user->assignRole('user.admin');

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('request.approval.reject', $this->request), [
        'remarks' => 'Request does not meet the requirements.',
    ]);

    $response->assertOk();
    $response->assertJson([
        'message' => 'Request rejected successfully.',
    ]);
});

test('a user cannot approve an already rejected request', function () {
    $this->user->assignRole('user.admin');
    $this->request->update(['status' => 'rejected']);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('request.approval.approve', $this->request), [
        'remarks' => 'Approved for processing.',
    ]);

    $response->assertForbidden()
        ->assertJsonPath('message', 'This action is unauthorized.');
    $this->assertDatabaseHas('requests', [
        'id' => $this->request->id,
        'status' => 'rejected',
    ]);
});

test('a user cannot reject an already approved request', function () {
    $this->user->assignRole('user.admin');
    $this->request->update(['status' => 'approved']);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('request.approval.reject', $this->request), [
        'remarks' => 'Request does not meet the requirements.',
    ]);

    $response->assertForbidden()
        ->assertJsonPath('message', 'This action is unauthorized.');

    $this->assertDatabaseHas('requests', [
        'id' => $this->request->id,
        'status' => 'approved',
    ]);
});
