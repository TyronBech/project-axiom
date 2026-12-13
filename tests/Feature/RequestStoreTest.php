<?php

use App\Enums\RequestPriority;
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
        'password' => bcrypt('password'),
    ]);

    $this->user->refresh();
});

test('an unauthenticated user cannot store a request', function () {
    $response = $this->postJson(route('requests.store'), [
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
    ]);

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Unauthenticated.',
    ]);
});

test('an unauthorized user cannot store a request', function () {
    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('requests.store'), [
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'requester_id' => $this->user->id,
        'department_id' => $this->user->department_id,
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
    $this->assertDatabaseMissing('requests', [
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
    ]);
});

test('an inactive user cannot store a request', function () {
    $this->user->update(['status' => UserStatus::INACTIVE]);

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('requests.store'), [
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Your account is inactive. Please contact support.',
    ]);
    $this->assertDatabaseMissing('requests', [
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
    ]);
});

test('a user without permission cannot store a request', function () {
    $this->user->assignRole('department.viewer');

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('requests.store'), [
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
    $this->assertDatabaseMissing('requests', [
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
    ]);
});

test('an authorized user can store a request', function () {
    $this->user->assignRole('department.editor');

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('requests.store'), [
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'items' => [
            [
                'item_description' => 'Item 1',
                'quantity' => 2,
                'unit_price' => 10.00,
            ],
            [
                'item_description' => 'Item 2',
                'quantity' => 5,
                'unit_price' => 20.00,
            ],
        ],
    ]);

    $response->assertCreated();
    $response->assertJson([
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
    ]);
    $this->assertDatabaseHas('requests', [
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
    ]);
    $this->assertDatabaseHas('request_items', [
        'item_description' => 'Item 1',
        'quantity' => 2,
        'unit_price' => 10.00,
    ]);
    $this->assertDatabaseHas('request_items', [
        'item_description' => 'Item 2',
        'quantity' => 5,
        'unit_price' => 20.00,
    ]);
});

test('an authorized user cannot store a request with invalid data', function () {
    $this->user->assignRole('department.editor');

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('requests.store'), [
        'title' => '',
        'description' => 'This is a test request.',
        'priority' => 'invalid-priority',
        'items' => [
            [
                'item_description' => '',
                'quantity' => -1,
                'unit_price' => -10.00,
            ],
        ],
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors([
        'title',
        'priority',
        'items.0.item_description',
        'items.0.quantity',
        'items.0.unit_price',
    ]);
    $this->assertDatabaseMissing('requests', [
        'description' => 'This is a test request.',
    ]);
    $this->assertDatabaseMissing('request_items', [
        'item_description' => 'Item 1',
    ]);
    $this->assertDatabaseMissing('request_items', [
        'item_description' => 'Item 2',
    ]);
});

test('an authorized user can store a request with only required fields', function () {
    $this->user->assignRole('department.editor');

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('requests.store'), [
        'title' => 'Test Request',
        'priority' => RequestPriority::LOW->value,
        'items' => [
            [
                'item_description' => 'Item 1',
                'quantity' => 1,
                'unit_price' => 5.00,
            ],
        ],
    ]);

    $response->assertCreated();
    $response->assertJson([
        'title' => 'Test Request',
        'priority' => RequestPriority::LOW->value,
    ]);
    $this->assertDatabaseHas('requests', [
        'title' => 'Test Request',
        'priority' => RequestPriority::LOW->value,
    ]);
    $this->assertDatabaseHas('request_items', [
        'item_description' => 'Item 1',
        'quantity' => 1,
        'unit_price' => 5.00,
    ]);
});

test('an SQL-like injection attempt in the title does not break the request store', function () {
    $this->user->assignRole('department.editor');

    $token = $this->user->createToken('test-token')->plainTextToken;
    $response = $this->withToken($token)->postJson(route('requests.store'), [
        'title' => "' OR 1=1 --",
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'items' => [
            [
                'item_description' => 'Item 1',
                'quantity' => 2,
                'unit_price' => 10.00,
            ],
        ],
    ]);

    $response->assertCreated();
    $response->assertJson([
        'title' => "' OR 1=1 --",
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
    ]);
    $this->assertDatabaseHas('requests', [
        'title' => "' OR 1=1 --",
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
    ]);
});

test('an expired token cannot store a request', function () {
    $this->user->assignRole('department.editor');

    $token = $this->user->createToken('test-token', [], now()->subMinutes(10))->plainTextToken;
    $response = $this->withToken($token)->postJson(route('requests.store'), [
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'items' => [
            [
                'item_description' => 'Item 1',
                'quantity' => 2,
                'unit_price' => 10.00,
            ],
        ],
    ]);

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Unauthenticated.',
    ]);
    $this->assertDatabaseMissing('requests', [
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
    ]);
});
