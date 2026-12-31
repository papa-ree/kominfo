<?php

namespace Bale\Kominfo\Commands;

use Bale\Core\Support\RootPermissions;
use Bale\Kominfo\Enums\JenisJadwal;
use Bale\Kominfo\KominfoPermissions;
use Bale\Kominfo\Models\Jadwal;
use Bale\Wara\Models\WaraClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class InstallCommand extends Command
{
    protected $signature = 'kominfo:install';

    protected $description = 'Install Kominfo: permission, role Admin Kominfo, jadwal pengingat awal, dan client Wara';

    private const SENIN_KAMIS = [1, 2, 3, 4];

    private const JUMAT = [5];

    public function handle(): int
    {
        if (! Schema::hasTable('kominfo_jadwals')) {
            $this->error('Tabel kominfo belum ada. Jalankan kominfo:publish-migration lalu migrate.');

            return self::FAILURE;
        }

        foreach (KominfoPermissions::ALL as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Sidebar landlord hanya tampil untuk pemegang `dashboard`.
        Permission::findOrCreate('dashboard', 'web');

        Role::where('name', 'root')->first()?->syncPermissions(RootPermissions::assignable());
        Role::findOrCreate('Admin Kominfo', 'web')->givePermissionTo([...KominfoPermissions::ALL, 'dashboard']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->isiJadwal();

        if (Schema::hasTable('wara_clients')) {
            WaraClient::query()->firstOrCreate(
                ['name' => (string) config('kominfo.notify.client_name')],
                ['type' => WaraClient::TYPE_SERVICE, 'is_active' => true],
            );
        }

        $this->info('Kominfo terinstall.');
        $this->line('  Di menu Wara > Client, buat rute "'.config('kominfo.notify.purpose').'" untuk client "'.config('kominfo.notify.client_name').'".');
        $this->line('  Pesan baru terkirim setelah KOMINFO_WA_NOTIFY=true.');

        return self::SUCCESS;
    }

    /** Hanya saat kosong, supaya install ulang tidak menimpa jam yang sudah diubah admin. */
    private function isiJadwal(): void
    {
        if (Jadwal::query()->exists()) {
            return;
        }

        foreach ([
            [JenisJadwal::Masuk, self::SENIN_KAMIS, '07:00', '07:30'],
            [JenisJadwal::Aktivitas, self::SENIN_KAMIS, '09:00', '09:30'],
            [JenisJadwal::Aktivitas, self::SENIN_KAMIS, '11:00', '11:30'],
            [JenisJadwal::Aktivitas, self::SENIN_KAMIS, '13:00', '13:30'],
            [JenisJadwal::Aktivitas, self::SENIN_KAMIS, '15:00', '15:30'],
            [JenisJadwal::Pulang, self::SENIN_KAMIS, '15:45', '16:15'],
            [JenisJadwal::Masuk, self::JUMAT, '06:30', '07:00'],
            [JenisJadwal::Aktivitas, self::JUMAT, '09:00', '09:30'],
            [JenisJadwal::Aktivitas, self::JUMAT, '11:00', '11:30'],
            [JenisJadwal::Pulang, self::JUMAT, '11:30', '14:00'],
        ] as [$jenis, $hari, $mulai, $selesai]) {
            Jadwal::create(compact('jenis', 'hari', 'mulai', 'selesai'));
        }
    }
}
