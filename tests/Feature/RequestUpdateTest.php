<?php

use App\Enums\RequestPriority;
use App\Enums\UserStatus;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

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

test('an unauthenticated user cannot update a request', function () {
    $request = $this->user->requests()->create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'department_id' => $this->department->id,
    ]);

    $response = $this->patchJson(route('requests.update', $request), [
        'title' => 'Updated Request',
        'description' => 'This is an updated request.',
        'priority' => RequestPriority::HIGH->value,
    ]);

    $response->assertUnauthorized();
    $response->assertJson([
        'message' => 'Unauthenticated.',
    ]);
});

test('an unauthorized user cannot update a request', function () {
    $request = $this->user->requests()->create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'department_id' => $this->department->id,
    ]);

    $token = $this->user->createToken('Test Token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('requests.update', $request), [
        'title' => 'Updated Request',
        'description' => 'This is an updated request.',
        'priority' => RequestPriority::HIGH->value,
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
});

test('an inactive user cannot update a request', function () {
    $this->user->update(['status' => UserStatus::INACTIVE->value]);

    $request = $this->user->requests()->create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'department_id' => $this->department->id,
    ]);

    $token = $this->user->createToken('Test Token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('requests.update', $request), [
        'title' => 'Updated Request',
        'description' => 'This is an updated request.',
        'priority' => RequestPriority::HIGH->value,
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Your account is inactive. Please contact support.',
    ]);
});

test('an authorized user can update their own request', function () {
    $this->user->assignRole('department.editor');

    $this->user->requests()->create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request 1',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'department_id' => $this->user->department_id,
    ]);

    $request = $this->user->requests()->first();

    $request->items()->createMany([
        [
            'item_description' => 'Item 1',
            'quantity' => 2,
            'unit_price' => 10.00,
        ],
        [
            'item_description' => 'Item 2',
            'quantity' => 1,
            'unit_price' => 20.00,
        ],
    ]);

    $token = $this->user->createToken('Test Token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('requests.update', $request), [
        'title' => 'Updated Request',
        'description' => 'This is an updated request.',
        'requester_id' => $this->user->id,
        'department_id' => $this->user->department_id,
        'priority' => RequestPriority::HIGH->value,
        'items' => [
            [
                'id' => $request->items()->first()->id,
                'item_description' => 'Updated Item 1',
                'quantity' => 3,
                'unit_price' => 15.00,
            ],
            [
                'id' => $request->items()->skip(1)->first()->id,
                'item_description' => 'Updated Item 2',
                'quantity' => 2,
                'unit_price' => 25.00,
            ],
        ],
    ]);

    $response->assertOk();
    $response->assertJson([
        'title' => 'Updated Request',
        'description' => 'This is an updated request.',
        'priority' => RequestPriority::HIGH->value,
    ]);
});

test('an authorized user cannot update another user\'s request', function () {
    $this->user->assignRole('department.editor');

    $otherUser = User::create([
        'department_id' => $this->department->id,
        'name' => 'Other User',
        'email' => 'otheruser@example.com',
        'password' => bcrypt('password'),
    ]);

    $otherUser->requests()->create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request 2',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'department_id' => $otherUser->department_id,
    ]);

    $request = $otherUser->requests()->first();

    $request->items()->createMany([
        [
            'item_description' => 'Item 3',
            'quantity' => 2,
            'unit_price' => 10.00,
        ],
        [
            'item_description' => 'Item 4',
            'quantity' => 1,
            'unit_price' => 20.00,
        ],
    ]);

    $token = $this->user->createToken('Test Token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('requests.update', $request), [
        'title' => 'Updated Request',
        'description' => 'This is an updated request.',
        'requester_id' => $this->user->id,
        'department_id' => $this->user->department_id,
        'priority' => RequestPriority::HIGH->value,
        'items' => [
            [
                'id' => $request->items()->first()->id,
                'item_description' => 'Updated Item 3',
                'quantity' => 3,
                'unit_price' => 15.00,
            ],
            [
                'id' => $request->items()->skip(1)->first()->id,
                'item_description' => 'Updated Item 4',
                'quantity' => 2,
                'unit_price' => 25.00,
            ],
        ],
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'This action is unauthorized.',
    ]);
    $this->assertDatabaseHas('requests', [
        'id' => $request->id,
        'title' => 'Test Request 2',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
    ]);
    $this->assertDatabaseHas('request_items', [
        'request_id' => $request->id,
        'item_description' => 'Item 3',
        'quantity' => 2,
        'unit_price' => 10.00,
    ]);
    $this->assertDatabaseHas('request_items', [
        'request_id' => $request->id,
        'item_description' => 'Item 4',
        'quantity' => 1,
        'unit_price' => 20.00,
    ]);
});

test('an authorized user cannot update a request with invalid data', function () {
    $this->user->assignRole('department.editor');

    $request = $this->user->requests()->create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'department_id' => $this->user->department_id,
    ]);

    $token = $this->user->createToken('Test Token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('requests.update', $request), [
        'title' => '',
        'description' => '',
        'priority' => '',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['title', 'priority']);
});

test('an SQL-like injection attempt in the update request is prevented', function () {
    $this->user->assignRole('department.editor');

    $request = $this->user->requests()->create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'department_id' => $this->user->department_id,
    ]);

    $request->items()->createMany([
        [
            'item_description' => 'Item 1',
            'quantity' => 2,
            'unit_price' => 10.00,
        ],
        [
            'item_description' => 'Item 2',
            'quantity' => 1,
            'unit_price' => 20.00,
        ],
    ]);

    $token = $this->user->createToken('Test Token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('requests.update', $request), [
        'title' => "Updated Request'; DROP TABLE requests; --",
        'description' => "This is an updated request'; DROP TABLE requests; --",
        'priority' => RequestPriority::HIGH->value,
        'requester_id' => $this->user->id,
        'department_id' => $this->user->department_id,
        'items' => [
            [
                'id' => $request->items()->first()->id,
                'item_description' => "Updated Item 1'; DROP TABLE request_items; --",
                'quantity' => 3,
                'unit_price' => 15.00,
            ],
            [
                'id' => $request->items()->skip(1)->first()->id,
                'item_description' => "Updated Item 2'; DROP TABLE request_items; --",
                'quantity' => 2,
                'unit_price' => 25.00,
            ],
        ],
    ]);

    $response->assertOk();
    $response->assertJson([
        'title' => "Updated Request'; DROP TABLE requests; --",
        'description' => "This is an updated request'; DROP TABLE requests; --",
        'priority' => RequestPriority::HIGH->value,
    ]);
    $this->assertDatabaseHas('requests', [
        'id' => $request->id,
        'title' => "Updated Request'; DROP TABLE requests; --",
        'description' => "This is an updated request'; DROP TABLE requests; --",
        'priority' => RequestPriority::HIGH->value,
    ]);
    $this->assertDatabaseHas('request_items', [
        'request_id' => $request->id,
        'item_description' => "Updated Item 1'; DROP TABLE request_items; --",
        'quantity' => 3,
        'unit_price' => 15.00,
    ]);
    $this->assertDatabaseHas('request_items', [
        'request_id' => $request->id,
        'item_description' => "Updated Item 2'; DROP TABLE request_items; --",
        'quantity' => 2,
        'unit_price' => 25.00,
    ]);
    $this->assertTrue(Schema::hasTable('requests'));
    $this->assertTrue(Schema::hasTable('request_items'));
});

test('an approved request cannot be updated', function () {
    $this->user->assignRole('department.editor');

    $request = $this->user->requests()->create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'department_id' => $this->user->department_id,
        'status' => 'approved',
    ]);

    $request->items()->createMany([
        [
            'item_description' => 'Item 1',
            'quantity' => 2,
            'unit_price' => 10.00,
        ],
        [
            'item_description' => 'Item 2',
            'quantity' => 1,
            'unit_price' => 20.00,
        ],
    ]);

    $token = $this->user->createToken('Test Token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('requests.update', $request), [
        'title' => 'Updated Request',
        'description' => 'This is an updated request.',
        'priority' => RequestPriority::HIGH->value,
        'requester_id' => $this->user->id,
        'department_id' => $this->user->department_id,
        'items' => [
            [
                'id' => $request->items()->first()->id,
                'item_description' => 'Updated Item 1',
                'quantity' => 3,
                'unit_price' => 15.00,
            ],
            [
                'id' => $request->items()->skip(1)->first()->id,
                'item_description' => 'Updated Item 2',
                'quantity' => 2,
                'unit_price' => 25.00,
            ],
        ],
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Approved requests cannot be updated.',
    ]);
});

test('a rejected request cannot be updated', function () {
    $this->user->assignRole('department.editor');

    $request = $this->user->requests()->create([
        'request_number' => 'REQ-' . date('Y-m-d') . '-' .  strtoupper(uniqid()),
        'title' => 'Test Request',
        'description' => 'This is a test request.',
        'priority' => RequestPriority::MEDIUM->value,
        'department_id' => $this->user->department_id,
        'status' => 'rejected',
    ]);

    $request->items()->createMany([
        [
            'item_description' => 'Item 1',
            'quantity' => 2,
            'unit_price' => 10.00,
        ],
        [
            'item_description' => 'Item 2',
            'quantity' => 1,
            'unit_price' => 20.00,
        ],
    ]);

    $token = $this->user->createToken('Test Token')->plainTextToken;

    $response = $this->withToken($token)->patchJson(route('requests.update', $request), [
        'title' => 'Updated Request',
        'description' => 'This is an updated request.',
        'priority' => RequestPriority::HIGH->value,
        'requester_id' => $this->user->id,
        'department_id' => $this->user->department_id,
        'items' => [
            [
                'id' => $request->items()->first()->id,
                'item_description' => 'Updated Item 1',
                'quantity' => 3,
                'unit_price' => 15.00,
            ],
            [
                'id' => $request->items()->skip(1)->first()->id,
                'item_description' => 'Updated Item 2',
                'quantity' => 2,
                'unit_price' => 25.00,
            ],
        ],
    ]);

    $response->assertForbidden();
    $response->assertJson([
        'message' => 'Rejected requests cannot be updated.',
    ]);
});
