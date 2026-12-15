<?php

use App\Enums\DistributionStatus;
use App\Enums\Role;
use App\Models\Distribution;
use App\Models\Distributor;
use App\Models\Market;
use App\Models\RecipientStore;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Buat distributor, akun login, pasar, dan toko milik distributor.
 *
 * @return array{0: Distributor, 1: User, 2: Market, 3: RecipientStore}
 */
function reportDistributorAccount(
    string $name = 'PT Distributor Laporan',
    string $nib = '1234567890123',
    string $storeName = 'Toko Contoh',
): array {
    $distributor = Distributor::factory()->create(['name' => $name]);
    $user = User::factory()->create([
        'role' => Role::Distributor,
        'distributor_id' => $distributor->id,
    ]);
    $market = Market::firstOrCreate(
        ['name' => 'Pasar Raya Padang'],
        ['lokasi' => 'Jln. Merdeka'],
    );
    $store = RecipientStore::factory()->create([
        'distributor_id' => $distributor->id,
        'market_id' => $market->id,
        'name' => $storeName,
        'alamat' => 'Jln. Merdeka No. 1',
        'nib' => $nib,
    ]);

    return [$distributor, $user, $market, $store];
}

it('menampilkan formulir laporan penyaluran', function () {
    [, $user, , $store] = reportDistributorAccount();

    $this->actingAs($user)
        ->get(route('distributor.distribution-reports.create'))
        ->assertOk()
        ->assertSee('Laporan')
        ->assertSee('Laporan Penyaluran')
        ->assertSee('Tanggal Penyaluran')
        ->assertSee('Nama Toko')
        ->assertSee('Jumlah Penyaluran (karton)')
        ->assertSee('Ukuran Kemasan')
        ->assertSee('12 pouch per karton')
        ->assertSee('6 pouch per karton')
        ->assertSee('aria-live="polite"', false)
        ->assertSee('sm:grid-cols-2', false)
        ->assertDontSee('Keterangan')
        ->assertDontSee('store-market', false)
        ->assertDontSee('Simpan Draft')
        ->assertDontSee('Draf Tersimpan')
        ->assertSee('Kirim Laporan')
        ->assertSee('name="submission_token"', false)
        ->assertSee('Panduan pengisian')
        ->assertSee($store->name)
        ->assertDontSee('Catat penyaluran Minyakita kepada toko penerima')
        ->assertSee('data-alamat="Pasar Raya Padang, Jln. Merdeka No. 1"', false)
        ->assertSee('data-nib="1234567890123"', false)
        ->assertSee('action="'.route('distributor.distribution-reports.store').'"', false)
        ->assertSee('type="date"', false)
        ->assertSee('name="distribution_date"', false)
        ->assertSee('value="'.now()->toDateString().'"', false)
        ->assertSee('max="'.now()->toDateString().'"', false)
        ->assertDontSee('MIPTA / MANAJEMEN LAPORAN PENYALURAN');
});

it('menampilkan arahan menambah toko saat distributor belum punya toko', function () {
    $distributor = Distributor::factory()->create();
    $user = User::factory()->create([
        'role' => Role::Distributor,
        'distributor_id' => $distributor->id,
    ]);

    $this->actingAs($user)
        ->get(route('distributor.distribution-reports.create'))
        ->assertOk()
        ->assertSee('Anda belum memiliki data toko.')
        ->assertSee(route('distributor.stores.create'), false);
});

it('mengirim laporan penyaluran sesuai tanggal yang dipilih', function () {
    [$distributor, $user, $market, $store] = reportDistributorAccount();
    $selectedDate = now()->subDays(3)->toDateString();

    $this->actingAs($user)
        ->post(route('distributor.distribution-reports.store'), [
            'submission_token' => '11111111-1111-4111-8111-111111111111',
            'distribution_date' => $selectedDate,
            'recipient_store_id' => $store->id,
            'cartons' => 90,
            'package_size' => '1L',
        ])
        ->assertRedirect(route('distributor.dashboard'));

    $this->assertDatabaseHas('distributions', [
        'distributor_id' => $distributor->id,
        'market_id' => $market->id,
        'recipient_store_id' => $store->id,
        'cartons' => 90,
        'package_size' => '1L',
        'status' => DistributionStatus::Submitted->value,
    ]);

    expect(Distribution::query()->firstOrFail()->distribution_date->toDateString())
        ->toBe($selectedDate);
});

it('hanya menyimpan satu laporan penyaluran untuk pengiriman berulang dari form yang sama', function () {
    [$distributor, $user, $market, $store] = reportDistributorAccount();
    User::factory()->create(['role' => Role::Admin]);
    User::factory()->create(['role' => Role::KepalaDinas]);
    $payload = [
        'submission_token' => '66666666-6666-4666-8666-666666666666',
        'distribution_date' => now()->toDateString(),
        'recipient_store_id' => $store->id,
        'cartons' => 90,
        'package_size' => '2L',
    ];

    $this->actingAs($user)
        ->post(route('distributor.distribution-reports.store'), $payload)
        ->assertRedirect(route('distributor.dashboard'));

    $this->post(route('distributor.distribution-reports.store'), $payload)
        ->assertRedirect(route('distributor.dashboard'));

    $this->assertDatabaseCount('distributions', 1);
    $this->assertDatabaseCount('notifications', 2);
    $this->assertDatabaseHas('distributions', [
        'distributor_id' => $distributor->id,
        'market_id' => $market->id,
        'recipient_store_id' => $store->id,
        'submission_token' => $payload['submission_token'],
    ]);
});

it('menolak tanggal penyaluran di masa depan', function () {
    [, $user, , $store] = reportDistributorAccount();

    $this->actingAs($user)
        ->post(route('distributor.distribution-reports.store'), [
            'submission_token' => '22222222-2222-4222-8222-222222222222',
            'distribution_date' => now()->addDay()->toDateString(),
            'recipient_store_id' => $store->id,
            'cartons' => 10,
            'package_size' => '1L',
        ])
        ->assertSessionHasErrors('distribution_date');

    $this->assertDatabaseCount('distributions', 0);
});

it('mengirim notifikasi laporan penyaluran baru ke admin dan kepala dinas', function () {
    [, $user, , $store] = reportDistributorAccount('PT Rajawali Nusantara');

    $admin = User::factory()->create(['role' => Role::Admin]);
    $kepalaDinas = User::factory()->create(['role' => Role::KepalaDinas]);
    $inactiveAdmin = User::factory()->inactive()->create(['role' => Role::Admin]);
    $uptd = User::factory()->create(['role' => Role::UptdPasar]);
    $otherDistributor = User::factory()->distributor()->create();

    $distributionDate = now()->toDateString();

    $this->actingAs($user)
        ->post(route('distributor.distribution-reports.store'), [
            'submission_token' => '33333333-3333-4333-8333-333333333333',
            'distribution_date' => $distributionDate,
            'recipient_store_id' => $store->id,
            'cartons' => 90,
            'package_size' => '1L',
        ])
        ->assertRedirect(route('distributor.dashboard'));

    $expectedMessage = 'Ada laporan baru dari PT Rajawali Nusantara.';

    $this->assertDatabaseCount('notifications', 2);

    expect($admin->notifications()->first()?->data['title'])->toBe('Laporan penyaluran baru')
        ->and($admin->notifications()->first()?->data['message'])->toBe($expectedMessage)
        ->and($kepalaDinas->notifications()->first()?->data['message'])->toBe($expectedMessage)
        ->and($inactiveAdmin->notifications()->count())->toBe(0)
        ->and($uptd->notifications()->count())->toBe(0)
        ->and($otherDistributor->notifications()->count())->toBe(0);
});

it('memvalidasi input laporan penyaluran', function () {
    [, $user] = reportDistributorAccount();

    $this->actingAs($user)
        ->post(route('distributor.distribution-reports.store'), [
            'submission_token' => '44444444-4444-4444-8444-444444444444',
            'distribution_date' => '',
            'recipient_store_id' => '',
            'cartons' => 0,
            'package_size' => '',
        ])
        ->assertSessionHasErrors(['distribution_date', 'recipient_store_id', 'cartons', 'package_size']);

    $this->assertDatabaseCount('distributions', 0);
});

it('menolak toko milik distributor lain', function () {
    [, $user] = reportDistributorAccount();
    [, , , $otherStore] = reportDistributorAccount('PT Distributor Lain', '1234567890124', 'Toko Distributor Lain');

    $this->actingAs($user)
        ->post(route('distributor.distribution-reports.store'), [
            'submission_token' => '55555555-5555-4555-8555-555555555555',
            'distribution_date' => now()->toDateString(),
            'recipient_store_id' => $otherStore->id,
            'cartons' => 100,
            'package_size' => '1L',
        ])
        ->assertSessionHasErrors('recipient_store_id');

    $this->assertDatabaseCount('distributions', 0);
});

it('menampilkan form edit dan memperbarui laporan tanpa mengubah tanggal', function () {
    [$distributor, $user, $market, $store] = reportDistributorAccount();
    $originalDate = now()->subWeek()->toDateString();

    $report = Distribution::factory()->create([
        'distributor_id' => $distributor->id,
        'market_id' => $market->id,
        'recipient_store_id' => $store->id,
        'distribution_date' => $originalDate,
        'cartons' => 50,
        'package_size' => '1L',
    ]);

    $this->actingAs($user)
        ->get(route('distributor.distribution-reports.edit', $report))
        ->assertOk()
        ->assertSee('Laporan Penyaluran')
        ->assertSee($store->name)
        ->assertSee('value="50"', false)
        ->assertSee('value="1L" selected', false)
        ->assertSee('value="'.$report->distribution_date->format('d/m/Y').'"', false);

    $payload = [
        'distribution_date' => now()->toDateString(),
        'recipient_store_id' => $store->id,
        'cartons' => 75,
        'package_size' => '2L',
    ];

    $this->put(route('distributor.distribution-reports.update', $report), $payload)
        ->assertRedirect(route('distributor.report-history.index'))
        ->assertSessionHas('success', 'Laporan penyaluran berhasil diperbarui.');

    $this->put(route('distributor.distribution-reports.update', $report), $payload)
        ->assertRedirect(route('distributor.report-history.index'));

    expect($report->fresh()->cartons)->toBe(75)
        ->and($report->fresh()->package_size->value)->toBe('2L')
        ->and($report->fresh()->total_liters)->toBe(900)
        ->and($report->fresh()->distribution_date->toDateString())->toBe($originalDate)
        ->and($report->fresh()->status)->toBe(DistributionStatus::Submitted);
});

it('memperbarui laporan terkirim dan statusnya tetap terkirim', function () {
    [$distributor, $user, $market, $store] = reportDistributorAccount();

    $report = Distribution::factory()->create([
        'distributor_id' => $distributor->id,
        'market_id' => $market->id,
        'recipient_store_id' => $store->id,
        'distribution_date' => now()->toDateString(),
        'cartons' => 40,
    ]);

    $this->actingAs($user)
        ->put(route('distributor.distribution-reports.update', $report), [
            'distribution_date' => now()->toDateString(),
            'recipient_store_id' => $store->id,
            'cartons' => 90,
            'package_size' => '2L',
        ])
        ->assertRedirect(route('distributor.report-history.index'))
        ->assertSessionHas('success', 'Laporan penyaluran berhasil diperbarui.');

    expect($report->fresh()->cartons)->toBe(90)
        ->and($report->fresh()->package_size->value)->toBe('2L')
        ->and($report->fresh()->status)->toBe(DistributionStatus::Submitted);
});

it('tidak mengizinkan edit laporan milik distributor lain', function () {
    [, $user, $market] = reportDistributorAccount();

    [, $otherUser] = reportDistributorAccount('PT Distributor Lain', '1234567890124', 'Toko Distributor Lain');
    $otherReport = Distribution::factory()->create([
        'distributor_id' => $otherUser->distributor_id,
        'market_id' => $market->id,
        'distribution_date' => now()->toDateString(),
        'cartons' => 20,
    ]);

    $this->actingAs($user)
        ->get(route('distributor.distribution-reports.edit', $otherReport))
        ->assertNotFound();

    $this->put(route('distributor.distribution-reports.update', $otherReport), [
        'distribution_date' => now()->toDateString(),
        'recipient_store_id' => $otherReport->recipient_store_id,
        'cartons' => 10,
        'package_size' => '1L',
    ])->assertNotFound();
});

it('menghitung total volume sama untuk ukuran kemasan 1L dan 2L', function () {
    $oneLiterCarton = Distribution::factory()->create([
        'cartons' => 2,
        'package_size' => '1L',
    ]);
    $twoLiterCarton = Distribution::factory()->create([
        'cartons' => 3,
        'package_size' => '2L',
    ]);

    expect($oneLiterCarton->total_liters)->toBe(24)
        ->and($twoLiterCarton->total_liters)->toBe(36)
        ->and($oneLiterCarton->package_size->pouchesPerCarton())->toBe(12)
        ->and($twoLiterCarton->package_size->pouchesPerCarton())->toBe(6);
});

it('menolak ukuran kemasan selain 1L atau 2L', function () {
    [, $user, , $store] = reportDistributorAccount();

    $this->actingAs($user)
        ->post(route('distributor.distribution-reports.store'), [
            'submission_token' => '77777777-7777-4777-8777-777777777777',
            'distribution_date' => now()->toDateString(),
            'recipient_store_id' => $store->id,
            'cartons' => 2,
            'package_size' => '5L',
        ])
        ->assertSessionHasErrors('package_size');

    $this->assertDatabaseCount('distributions', 0);
});
