<?php

use App\Enums\FieldCondition;
use App\Enums\Role;
use App\Models\FieldDistributionReport;
use App\Models\Market;
use App\Models\UptdContributor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Siapkan pasar dan kontributor aktif untuk pengujian riwayat laporan.
 *
 * @return array{0: UptdContributor, 1: Market}
 */
function uptdHistoryAccount(): array
{
    $market = Market::factory()->create(['name' => 'Pasar Raya Padang']);
    $contributor = UptdContributor::factory()->create([
        'name' => 'Kontributor UPTD 01',
        'market_id' => $market->id,
    ]);

    return [$contributor, $market];
}

it('menampilkan riwayat laporan milik kontributor sendiri', function () {
    [$contributor, $market] = uptdHistoryAccount();
    $otherContributor = UptdContributor::factory()->create();

    $report = FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $contributor->id,
        'report_date' => now()->startOfMonth()->toDateString(),
        'description' => 'Kondisi pasar tertib dan penyaluran lancar.',
    ]);

    FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $otherContributor->id,
        'description' => 'Laporan milik kontributor lain.',
    ]);

    $this->actingAs(sharedUptdAccount())
        ->withSession(uptdContributorSession($contributor))
        ->get(route('uptd.reports.index'))
        ->assertOk()
        ->assertSee('Laporan Pengawasan')
        ->assertSee('Tanggal Pengawasan')
        ->assertSee($report->report_date->format('d/m/Y'))
        ->assertSee('Kontributor UPTD 01')
        ->assertSee('Pasar Raya Padang')
        ->assertSee('Keterangan')
        ->assertSee('Kondisi')
        ->assertSee('Aksi')
        ->assertSee('Terapkan Filter')
        ->assertSee('Semua Kondisi')
        ->assertDontSee('Cari deskripsi kondisi...')
        ->assertSee('Kondisi pasar tertib dan penyaluran lancar.')
        ->assertDontSee('Laporan milik kontributor lain.')
        ->assertSee(route('uptd.reports.edit', $report), false)
        ->assertSee(route('uptd.reports.destroy', $report), false);
});

it('memfilter riwayat laporan berdasarkan bulan dan kondisi', function () {
    [$contributor, $market] = uptdHistoryAccount();

    $currentReport = FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $contributor->id,
        'report_date' => now()->toDateString(),
        'condition' => FieldCondition::Normal,
        'description' => 'Pasar bersih dan tertib.',
    ]);

    $previousMonth = now()->subMonthNoOverflow();
    $previousReport = FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $contributor->id,
        'report_date' => $previousMonth->copy()->startOfMonth()->toDateString(),
        'condition' => FieldCondition::PerluPerhatian,
        'description' => 'Pasar kotor dan rusak.',
    ]);

    $this->actingAs(sharedUptdAccount())
        ->withSession(uptdContributorSession($contributor));

    $this->get(route('uptd.reports.index'))
        ->assertOk()
        ->assertSee('Pasar bersih dan tertib.')
        ->assertDontSee('Pasar kotor dan rusak.');

    $this->get(route('uptd.reports.index', ['month' => $previousMonth->format('Y-m')]))
        ->assertOk()
        ->assertSee('Pasar kotor dan rusak.')
        ->assertDontSee('Pasar bersih dan tertib.');

    $this->get(route('uptd.reports.index', [
        'month' => now()->format('Y-m'),
        'condition' => FieldCondition::Normal->value,
    ]))
        ->assertOk()
        ->assertSee('Pasar bersih dan tertib.')
        ->assertDontSee('Pasar kotor dan rusak.');
});

it('menampilkan nilai lama pada formulir edit laporan', function () {
    [$contributor, $market] = uptdHistoryAccount();

    $report = FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $contributor->id,
        'report_date' => '2026-05-20',
        'condition' => FieldCondition::PerluPerhatian,
        'description' => 'Kondisi pasar perlu perbaikan.',
    ]);

    $this->actingAs(sharedUptdAccount())
        ->withSession(uptdContributorSession($contributor))
        ->get(route('uptd.reports.edit', $report))
        ->assertOk()
        ->assertSee('value="20/05/2026"', false)
        ->assertSee('Kondisi pasar perlu perbaikan.')
        ->assertSee('Perbarui Laporan')
        ->assertSee('Batal');
});

it('memperbarui laporan pengawasan milik kontributor', function () {
    [$contributor, $market] = uptdHistoryAccount();

    $report = FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $contributor->id,
        'report_date' => '2026-05-20',
        'condition' => FieldCondition::Normal,
        'description' => 'Kondisi lama.',
    ]);

    $this->actingAs(sharedUptdAccount())
        ->withSession(uptdContributorSession($contributor))
        ->put(route('uptd.reports.update', $report), [
            'report_date' => now()->toDateString(),
            'condition' => FieldCondition::PerluPerhatian->value,
            'description' => 'Kondisi diperbarui.',
        ])
        ->assertRedirect(route('uptd.reports.index'))
        ->assertSessionHas('success', 'Laporan pengawasan berhasil diperbarui.');

    $report->refresh();

    expect($report->condition)->toBe(FieldCondition::PerluPerhatian)
        ->and($report->description)->toBe('Kondisi diperbarui.')
        ->and($report->report_date->toDateString())->toBe('2026-05-20')
        ->and($report->market_id)->toBe($market->id)
        ->and($report->uptd_contributor_id)->toBe($contributor->id);
});

it('mengirim notifikasi perubahan laporan pengawasan ke admin dan kepala dinas', function () {
    [$contributor, $market] = uptdHistoryAccount();
    $shared = sharedUptdAccount();

    $admin = User::factory()->create(['role' => Role::Admin]);
    $kepalaDinas = User::factory()->create(['role' => Role::KepalaDinas]);
    $inactiveAdmin = User::factory()->inactive()->create(['role' => Role::Admin]);
    $distributor = User::factory()->distributor()->create();

    $report = FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $contributor->id,
        'condition' => FieldCondition::Normal,
        'description' => 'Kondisi lama.',
    ]);

    $this->actingAs($shared)
        ->withSession(uptdContributorSession($contributor))
        ->put(route('uptd.reports.update', $report), [
            'report_date' => now()->toDateString(),
            'condition' => FieldCondition::PerluPerhatian->value,
            'description' => 'Kondisi diperbarui.',
        ])
        ->assertRedirect(route('uptd.reports.index'))
        ->assertSessionHas('success', 'Laporan pengawasan berhasil diperbarui.');

    $this->put(route('uptd.reports.update', $report), [
        'report_date' => now()->toDateString(),
        'condition' => FieldCondition::PerluPerhatian->value,
        'description' => 'Kondisi diperbarui.',
    ])->assertRedirect(route('uptd.reports.index'));

    $expectedMessage = sprintf(
        'Laporan pengawasan tanggal %s telah diperbarui oleh Kontributor UPTD 01.',
        now()->format('d/m/Y'),
    );

    $this->assertDatabaseCount('notifications', 2);

    expect($admin->notifications()->first()?->data['title'])->toBe('Laporan pengawasan diperbarui')
        ->and($admin->notifications()->first()?->data['message'])->toBe($expectedMessage)
        ->and($kepalaDinas->notifications()->first()?->data['message'])->toBe($expectedMessage)
        ->and($inactiveAdmin->notifications()->count())->toBe(0)
        ->and($distributor->notifications()->count())->toBe(0)
        ->and($shared->notifications()->count())->toBe(0);
});

it('tidak mengirim notifikasi saat laporan pengawasan diedit tanpa perubahan', function () {
    [$contributor, $market] = uptdHistoryAccount();

    User::factory()->create(['role' => Role::Admin]);

    $report = FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $contributor->id,
        'report_date' => '2026-05-20',
        'condition' => FieldCondition::Normal,
        'description' => 'Tidak berubah.',
    ]);

    $this->actingAs(sharedUptdAccount())
        ->withSession(uptdContributorSession($contributor))
        ->put(route('uptd.reports.update', $report), [
            'report_date' => '2026-05-20',
            'condition' => FieldCondition::Normal->value,
            'description' => 'Tidak berubah.',
        ])
        ->assertRedirect(route('uptd.reports.index'));

    $this->assertDatabaseCount('notifications', 0);
});

it('menolak pembaruan laporan pengawasan yang tidak valid', function (array $overrides, string $field) {
    [$contributor, $market] = uptdHistoryAccount();

    $report = FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $contributor->id,
        'description' => 'Kondisi awal.',
    ]);

    $payload = array_merge([
        'condition' => FieldCondition::Normal->value,
        'description' => 'Kondisi aman.',
    ], $overrides);

    $this->actingAs(sharedUptdAccount())
        ->withSession(uptdContributorSession($contributor))
        ->put(route('uptd.reports.update', $report), $payload)
        ->assertSessionHasErrors($field);

    expect($report->fresh()->description)->toBe('Kondisi awal.');
})->with([
    'kondisi tidak valid' => [['condition' => 'rusak'], 'condition'],
    'deskripsi kosong' => [['description' => ''], 'description'],
    'deskripsi hanya angka' => [['description' => '12345'], 'description'],
    'deskripsi hanya simbol' => [['description' => '!!!'], 'description'],
]);

it('membatasi deskripsi laporan maksimal 120 karakter', function () {
    [$contributor, $market] = uptdHistoryAccount();

    $report = FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $contributor->id,
        'description' => 'Kondisi awal.',
    ]);

    $this->actingAs(sharedUptdAccount())
        ->withSession(uptdContributorSession($contributor))
        ->put(route('uptd.reports.update', $report), [
            'report_date' => now()->toDateString(),
            'condition' => FieldCondition::Normal->value,
            'description' => str_repeat('a', 121),
        ])
        ->assertSessionHasErrors('description');

    expect($report->fresh()->description)->toBe('Kondisi awal.');

    $this->put(route('uptd.reports.update', $report), [
        'report_date' => now()->toDateString(),
        'condition' => FieldCondition::Normal->value,
        'description' => str_repeat('a', 120),
    ])->assertRedirect(route('uptd.reports.index'));

    expect($report->fresh()->description)->toBe(str_repeat('a', 120));
});

it('menolak mengedit atau memperbarui laporan milik kontributor lain', function () {
    [, $market] = uptdHistoryAccount();
    $otherContributor = UptdContributor::factory()->create();
    $intruder = UptdContributor::factory()->create();

    $report = FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $otherContributor->id,
        'description' => 'Laporan kontributor lain.',
    ]);

    $this->actingAs(sharedUptdAccount())
        ->withSession(uptdContributorSession($intruder))
        ->get(route('uptd.reports.edit', $report))
        ->assertNotFound();

    $this->put(route('uptd.reports.update', $report), [
        'report_date' => now()->toDateString(),
        'condition' => FieldCondition::Normal->value,
        'description' => 'Percobaan ubah.',
    ])->assertNotFound();

    expect($report->fresh()->description)->toBe('Laporan kontributor lain.');
});

it('menghapus laporan dan mengirim notifikasi ke admin dan kepala dinas aktif', function () {
    [$contributor, $market] = uptdHistoryAccount();
    $shared = sharedUptdAccount();
    $admin = User::factory()->create(['role' => Role::Admin, 'is_active' => true]);
    $inactiveAdmin = User::factory()->create(['role' => Role::Admin, 'is_active' => false]);
    $kepalaDinas = User::factory()->create(['role' => Role::KepalaDinas]);
    $distributor = User::factory()->distributor()->create();

    $report = FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $contributor->id,
        'report_date' => '2026-05-20',
        'condition' => FieldCondition::PerluPerhatian,
        'description' => 'Laporan yang akan dihapus.',
    ]);

    $this->actingAs($shared)
        ->withSession(uptdContributorSession($contributor))
        ->delete(route('uptd.reports.destroy', $report))
        ->assertRedirect(route('uptd.reports.index'))
        ->assertSessionHas('success', 'Laporan pengawasan berhasil dihapus.');

    $this->assertDatabaseMissing('field_distribution_reports', ['id' => $report->id]);
    $this->assertDatabaseCount('notifications', 2);

    $expectedMessage = sprintf(
        'Laporan pengawasan tanggal 20/05/2026 telah dihapus oleh Kontributor UPTD 01.',
    );

    expect($admin->notifications()->first()?->data['title'])->toBe('Laporan pengawasan telah dihapus')
        ->and($admin->notifications()->first()?->data['message'])->toBe($expectedMessage)
        ->and($kepalaDinas->notifications()->first()?->data['message'])->toBe($expectedMessage)
        ->and($inactiveAdmin->notifications()->count())->toBe(0)
        ->and($distributor->notifications()->count())->toBe(0)
        ->and($shared->notifications()->count())->toBe(0);
});

it('menolak menghapus laporan milik kontributor lain', function () {
    [, $market] = uptdHistoryAccount();
    $otherContributor = UptdContributor::factory()->create();
    $intruder = UptdContributor::factory()->create();

    $report = FieldDistributionReport::factory()->create([
        'market_id' => $market->id,
        'uptd_contributor_id' => $otherContributor->id,
    ]);

    $this->actingAs(sharedUptdAccount())
        ->withSession(uptdContributorSession($intruder))
        ->delete(route('uptd.reports.destroy', $report))
        ->assertNotFound();

    $this->assertDatabaseHas('field_distribution_reports', ['id' => $report->id]);
});

it('mengarahkan tamu dari aksi riwayat laporan ke login', function () {
    $report = FieldDistributionReport::factory()->create();

    $this->get(route('uptd.reports.edit', $report))->assertRedirect(route('login'));
    $this->put(route('uptd.reports.update', $report), [])->assertRedirect(route('login'));
    $this->delete(route('uptd.reports.destroy', $report))->assertRedirect(route('login'));
});

it('menolak peran selain kontributor UPTD dari aksi riwayat laporan', function () {
    $report = FieldDistributionReport::factory()->create();
    $admin = User::factory()->create(['role' => Role::Admin]);

    $this->actingAs($admin)->get(route('uptd.reports.edit', $report))->assertForbidden();
    $this->actingAs($admin)->put(route('uptd.reports.update', $report), [])->assertForbidden();
    $this->actingAs($admin)->delete(route('uptd.reports.destroy', $report))->assertForbidden();
});
