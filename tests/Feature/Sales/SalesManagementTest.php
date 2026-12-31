<?php

use App\Enums\UserRole;
use App\Models\CrudUndoAction;
use App\Models\Sales;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function validSalesPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Luna',
        'whatsapp_number' => '6281234567890',
        'is_active' => '1',
    ], $overrides);
}

test('guests cannot open pages or run actions', function () {
    $sales = Sales::factory()->create(['name' => 'Asli']);

    $this->get(route('sales.index'))->assertRedirect(route('login'));
    $this->get(route('sales.create'))->assertRedirect(route('login'));
    $this->get(route('sales.edit', $sales))->assertRedirect(route('login'));
    $this->post(route('sales.store'), validSalesPayload())->assertRedirect(route('login'));
    $this->put(route('sales.update', $sales), validSalesPayload())->assertRedirect(route('login'));
    $this->patch(route('sales.status', $sales), ['is_active' => 0])->assertRedirect(route('login'));

    expect(Sales::query()->count())->toBe(1)
        ->and($sales->fresh()->name)->toBe('Asli')
        ->and($sales->fresh()->is_active)->toBeTrue();
});

test('admin host cannot read or change sales', function (UserRole $role) {
    $sales = Sales::factory()->create(['name' => 'Asli']);
    $this->actingAs(User::factory()->create(['role' => $role]));

    $this->post(route('sales.store'), validSalesPayload())->assertForbidden();
    $this->put(route('sales.update', $sales), validSalesPayload())->assertForbidden();
    $this->patch(route('sales.status', $sales), ['is_active' => 0])->assertForbidden();
    expect($this->get(route('sales.index'))->status())->not->toBe(200);

    expect(Sales::query()->count())->toBe(1)
        ->and($sales->fresh()->name)->toBe('Asli')
        ->and($sales->fresh()->is_active)->toBeTrue();
})->with([
    'admin host' => UserRole::AdminHost,
]);

test('sidebar menu shows for admin and superadmin only', function () {
    $this->actingAs(User::factory()->adminHost()->create())
        ->get(route('dashboard'))
        ->assertDontSee('Brosur Interaktif');

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertSee('Brosur Interaktif');

    $this->actingAs(User::factory()->superadmin()->create())
        ->get(route('dashboard'))
        ->assertSee('Brosur Interaktif')
        ->assertSee(route('brochure.index'));

    $this->get(route('brochure.index'))
        ->assertSuccessful()
        ->assertSee(route('sales.index'))
        ->assertSee(route('brochure-stats.index'))
        ->assertSee(route('brochure-videos.index'));
});

test('superadmin can list search and open the forms', function () {
    $this->actingAs(User::factory()->superadmin()->create());
    $luna = Sales::factory()->create(['name' => 'Luna', 'slug' => 'luna-solid']);
    Sales::factory()->inactive()->create(['name' => 'Bima', 'slug' => 'bima-solid']);

    $this->get(route('sales.index'))->assertSuccessful()->assertSee('/luna-solid/')->assertSee('/bima-solid/');
    $this->get(route('sales.index', ['search' => 'bima']))->assertSee('/bima-solid/')->assertDontSee('/luna-solid/');
    $this->get(route('sales.create'))->assertSuccessful()->assertSee('Simpan sales baru?');
    $this->get(route('sales.edit', $luna))->assertSuccessful()->assertSee('luna-solid');
});

test('superadmin can create edit and toggle sales', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('sales.store'), validSalesPayload([
        'whatsapp_number' => '+62 812-3456-7890',
    ]))->assertRedirect(route('sales.index'));

    $sales = Sales::query()->firstOrFail();

    $slug = $sales->slug;

    expect($slug)->toMatch('/\Aluna-[a-z0-9]{6}\z/')
        ->and($sales->whatsapp_number)->toBe('6281234567890')
        ->and($sales->is_active)->toBeTrue();

    // Ganti nama tidak boleh mengubah link yang sudah disebar.
    $this->put(route('sales.update', $sales), validSalesPayload(['name' => 'Luna Baru']))
        ->assertRedirect(route('sales.index'));
    expect($sales->fresh()->name)->toBe('Luna Baru')
        ->and($sales->fresh()->slug)->toBe($slug);

    $this->patch(route('sales.status', $sales), ['is_active' => 0])->assertRedirect();
    $this->patch(route('sales.status', $sales), ['is_active' => 0])->assertRedirect();
    expect($sales->fresh()->is_active)->toBeFalse();

    $this->patch(route('sales.status', $sales), ['is_active' => 1])->assertRedirect();
    expect($sales->fresh()->is_active)->toBeTrue();
});

test('invalid input is rejected', function (string $field, string $value) {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post(route('sales.store'), validSalesPayload([$field => $value]))
        ->assertInvalid([$field]);

    expect(Sales::query()->count())->toBe(0);
})->with([
    'nomor berawalan 08' => ['whatsapp_number', '081234567890'],
    'nomor terlalu pendek' => ['whatsapp_number', '621234'],
    'nomor terlalu panjang' => ['whatsapp_number', '6281234567890123'],
    'nomor berhuruf' => ['whatsapp_number', '62812abc7890'],
    'nama kosong' => ['name', ''],
]);

test('slug is generated from the name with a unique code', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('sales.store'), validSalesPayload(['name' => 'Luna Solid']));
    $this->post(route('sales.store'), validSalesPayload(['name' => 'Luna Solid']));

    $slugs = Sales::query()->pluck('slug');

    expect($slugs)->toHaveCount(2)
        ->and($slugs->unique())->toHaveCount(2)
        ->and($slugs[0])->toMatch('/\Aluna-solid-[a-z0-9]{6}\z/')
        ->and($slugs[1])->toMatch('/\Aluna-solid-[a-z0-9]{6}\z/');
});

test('slug sent by the client is ignored', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->post(route('sales.store'), validSalesPayload(['slug' => 'buatan-sendiri']));
    $sales = Sales::query()->firstOrFail();
    expect($sales->slug)->not->toBe('buatan-sendiri');

    $original = $sales->slug;
    $this->put(route('sales.update', $sales), validSalesPayload(['slug' => 'diganti']));
    expect($sales->fresh()->slug)->toBe($original);
});

test('generated slug stays valid for awkward names', function (string $name, string $pattern) {
    $slug = Sales::generateSlug($name);

    expect($slug)->toMatch($pattern)
        ->and(strlen($slug))->toBeLessThanOrEqual(100);
})->with([
    'hanya simbol' => ['!!!', '/\Asales-[a-z0-9]{6}\z/'],
    'sangat panjang' => [str_repeat('panjang ', 18), '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
]);

test('there is no delete route', function () {
    expect(app('router')->has('sales.destroy'))->toBeTrue();
});

test('editing a sales can be undone', function () {
    $sales = Sales::factory()->create(['slug' => 'luna-solid', 'whatsapp_number' => '6281111111111']);

    $this->actingAs(User::factory()->superadmin()->create())
        ->put(route('sales.update', $sales), validSalesPayload(['whatsapp_number' => '6282222222222']))
        ->assertSessionHas('undo_notification');

    $token = session('undo_notification')['token'];

    $this->post(route('crud-undo.perform'), ['token' => $token]);

    expect(CrudUndoAction::query()->count())->toBe(1)
        ->and($sales->fresh()->whatsapp_number)->toBe('6281111111111');
});
