<?php

use App\Models\Department;
use App\Models\User;
use App\Services\DepartmentService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->department = Department::create([
        'code' => 'HR',
        'name' => 'Human Resources',
    ]);
    Department::create([
        'code' => 'FIN',
        'name' => 'Finance',
    ]);

    $this->user = User::factory()->create([
        'department_id' => $this->department->id,
    ]);

    $this->user->refresh();

    $this->user->assignRole('department.editor');

    $this->actingAs($this->user);
});

test('test list of departments', function () {
    $response = $this->getJson(route('departments.index'));
    $response->assertOk();

    $response->assertJsonFragment([
        'code' => 'HR',
        'name' => 'Human Resources',
    ]);
    $response->assertJsonFragment([
        'code' => 'FIN',
        'name' => 'Finance',
    ]);

    $response->assertJsonCount(2);
});

test('test list of filtered departments with SQL-like syntax', function () {
    $response = $this->getJson(route('departments.index', ['code' => "HR' OR '1'='1"]));
    $response->assertOk();
    $response->assertJsonCount(0);

});

test('test list of filtered departments with valid code', function () {
    $response = $this->getJson(route('departments.index', ['code' => 'HR']));
    $response->assertOk();
    $response->assertJsonCount(1);
    $response->assertJsonFragment([
        'code' => 'HR',
        'name' => 'Human Resources',
    ]);
});

test('test list of SQL-like literal value department', function () {
    Department::create([
        'code' => "HR' OR 1=1; --",
        'name' => 'Human Resources',
    ]);

    $response = $this->getJson(route('departments.index', ['code' => "HR' OR 1=1; --"]));
    $response->assertOk();
    $response->assertJsonCount(1);
    $response->assertJsonFragment([
        'code' => "HR' OR 1=1; --",
        'name' => 'Human Resources',
    ]);
});

test('test list of department for user without view permission', function () {
    $this->user->syncRoles([]);
    $response = $this->getJson(route('departments.index'));

    $response->assertForbidden();
});

test('user cannot access departments if inactive', function () {
    $this->user->update(['status' => 'inactive']);

    $response = $this->getJson(route('departments.index'));

    $response->assertStatus(403);
    $response->assertJson([
        'message' => 'Your account is inactive. Please contact support.',
    ]);
});

test('two departments reads only have one query execution', function () {
    $service = new DepartmentService();
    $this->expectsDatabaseQueryCount(1);

    $first = $service->list([]);
    $second = $service->list([]);

    expect($first)->toHaveCount(2);
    expect($second)->toBe($first);
});

test('editing a department refreshes the cached list', function () {
    $index = route('departments.index');
    $this->getJson($index)->assertOk()->assertJsonFragment([
        'name' => 'Human Resources',
    ]);

    $this->patchJson(route('departments.update', $this->department), [
        'name' => 'HR Department',
    ])->assertOk();

    $this->getJson($index)->assertOk()
        ->assertJsonFragment(['name' => 'HR Department',])
        ->assertJsonMissing(['name' => 'Human Resources']);
});
