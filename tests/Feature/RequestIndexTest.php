<?php

use App\Enums\RequestStatus;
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

test('an unauthenticated user cannot access the request index', function () {
    $response = $this->getJson(route('requests.index'));

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Unauthenticated.',
    ]);
});

test('an unauthorized user cannot access the request index', function () {
    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('requests.index'));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
});

test('an inactive user cannot access the request index', function () {
    $this->user->update(['status' => UserStatus::INACTIVE]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('requests.index'));

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Your account is inactive. Please contact support.',
    ]);
});

test('an authorized user can access the request index', function () {
    $this->user->assignRole('department.editor');

    Request::factory()->count(5)->create([
        'requester_id' => $this->user->id,
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('requests.index'));

    $response->assertOk();
    $this->assertCount(5, $response->json());
});

test('an authorized user can filter requests by status', function () {
    $this->user->assignRole('department.editor');

    Request::factory()->count(3)->create([
        'requester_id' => $this->user->id,
        'status' => RequestStatus::APPROVED,
    ]);

    Request::factory()->count(2)->create([
        'requester_id' => $this->user->id,
        'status' => RequestStatus::PENDING,
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('requests.index', ['status' => RequestStatus::APPROVED->value]));

    $response->assertOk();
    $this->assertCount(3, $response->json());
});

test('an authorized user can filter requests by title', function () {
    $this->user->assignRole('department.editor');

    Request::factory()->create([
        'requester_id' => $this->user->id,
        'title' => 'Unique Title',
    ]);

    Request::factory()->count(2)->create([
        'requester_id' => $this->user->id,
        'title' => 'Another Title',
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('requests.index', ['title' => 'Unique Title']));

    $response->assertOk();
    $this->assertCount(1, $response->json());
});

test('an authorized user can filter requests by priority', function () {
    $this->user->assignRole('department.editor');

    Request::factory()->create([
        'requester_id' => $this->user->id,
        'priority' => 'high',
    ]);

    Request::factory()->count(2)->create([
        'requester_id' => $this->user->id,
        'priority' => 'low',
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('requests.index', ['priority' => 'high']));

    $response->assertOk();
    $this->assertCount(1, $response->json());
});

test('an authorized user can filter requests by status and title', function () {
    $this->user->assignRole('department.editor');

    Request::factory()->create([
        'requester_id' => $this->user->id,
        'title' => 'Unique Title',
        'status' => RequestStatus::APPROVED,
    ]);

    Request::factory()->count(2)->create([
        'requester_id' => $this->user->id,
        'title' => 'Another Title',
        'status' => RequestStatus::APPROVED,
    ]);

    Request::factory()->count(2)->create([
        'requester_id' => $this->user->id,
        'title' => 'Unique Title',
        'status' => RequestStatus::PENDING,
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('requests.index', [
        'status' => RequestStatus::APPROVED->value,
        'title' => 'Unique Title',
    ]));

    $response->assertOk();
    $this->assertCount(1, $response->json());
});

test('an SQL-like injection attempt in the title filter does not break the request index', function () {
    $this->user->assignRole('department.editor');

    Request::factory()->create([
        'requester_id' => $this->user->id,
        'title' => 'Normal Title',
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('requests.index', ['title' => "' OR 1=1 --"]));

    $response->assertOk();
    $this->assertCount(0, $response->json());
});

test('an expired token cannot access the request index', function () {
    $this->user->assignRole('department.editor');

    $token = $this->user->createToken('test-token', [], now()->subMinutes(10))->plainTextToken;
    $response = $this->withToken($token)->getJson(route('requests.index'));

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Unauthenticated.',
    ]);
});

test('a user cannot retrieve the requests of another users', function () {
    $this->user->assignRole('department.editor');

    $otherUser = User::create([
        'department_id' => $this->department->id,
        'name' => 'Other User',
        'email' => 'other.user@example.com',
        'password' => bcrypt('password'),
    ]);

    Request::factory()->create([
        'requester_id' => $otherUser->id,
        'title' => 'Other User Request',
    ]);

    Request::factory()->create([
        'requester_id' => $this->user->id,
        'title' => 'Current User Request',
    ]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->getJson(route('requests.index'));

    $response->assertOk();
    $this->assertCount(1, $response->json());
});
