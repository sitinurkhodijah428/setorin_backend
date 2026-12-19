<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\UserResource\Pages\EditUser;
use App\Models\AktivitasAdmin;
use App\Models\BankSampah;
use App\Models\HargaSampah;
use App\Models\Nasabah;
use App\Models\Petugas;
use App\Models\Saldo;
use App\Models\TransaksiPenyetoran;
use App\Models\User;
use App\Services\PenarikanSaldoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminActivityAuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_price_updates_capture_before_and_after_values(): void
    {
        $admin = $this->createUser('admin');
        $bank = BankSampah::create([
            'nama_bank' => 'Rumah Hijau',
            'alamat' => 'Alamat',
            'status' => 'aktif',
        ]);
        $price = HargaSampah::create([
            'id_bank_sampah' => $bank->id,
            'jenis_sampah' => 'Botol Plastik',
            'harga_per_kg' => 1000,
            'status' => 'aktif',
        ]);

        $this->actingAs($admin, 'web');
        $price->update(['harga_per_kg' => 1500]);

        $activity = AktivitasAdmin::where('modul', 'harga_sampah')
            ->where('data_id', $price->id)
            ->where('jenis_aktivitas', 'update')
            ->firstOrFail();

        $this->assertSame($admin->id, $activity->id_pengguna);
        $this->assertSame(1000.0, (float) $activity->data_lama['harga_per_kg']);
        $this->assertSame(1500.0, (float) $activity->data_baru['harga_per_kg']);
    }

    public function test_admin_withdrawal_approvals_and_rejections_are_logged(): void
    {
        $admin = $this->createUser('admin');
        $customer = $this->createUser('nasabah');
        $saldo = Saldo::create([
            'id_pengguna' => $customer->id,
            'jumlah_saldo' => 20000,
            'jumlah_saldo_ditahan' => 0,
        ]);
        $service = app(PenarikanSaldoService::class);

        $this->actingAs($admin, 'web');
        $approved = $service->ajukan($customer->id, [
            'jumlah_tarik' => 10000,
            'metode_bayar' => 'Bank',
            'no_rekening' => '123456',
        ]);
        $service->setujui($approved->id);

        $rejected = $service->ajukan($customer->id, [
            'jumlah_tarik' => 10000,
            'metode_bayar' => 'Bank',
            'no_rekening' => '654321',
        ]);
        $service->tolak($rejected->id, 'Data rekening tidak valid.');

        $this->assertDatabaseHas('aktivitas_admin', [
            'id_pengguna' => $admin->id,
            'jenis_aktivitas' => 'persetujuan',
            'modul' => 'penarikan_saldo',
            'data_id' => $approved->id,
        ]);
        $this->assertDatabaseHas('aktivitas_admin', [
            'id_pengguna' => $admin->id,
            'jenis_aktivitas' => 'penolakan',
            'modul' => 'penarikan_saldo',
            'data_id' => $rejected->id,
        ]);

        $this->assertSame('ditolak', AktivitasAdmin::where('data_id', $rejected->id)
            ->where('jenis_aktivitas', 'penolakan')->firstOrFail()->data_baru['status']);
        $this->assertSame(0.0, (float) $saldo->fresh()->jumlah_saldo_ditahan);
    }

    public function test_admin_deposit_cancellations_are_logged(): void
    {
        $admin = $this->createUser('admin');
        $bank = BankSampah::create([
            'nama_bank' => 'Rumah Hijau',
            'alamat' => 'Alamat',
            'status' => 'aktif',
        ]);
        $customer = $this->createUser('nasabah');
        $staff = $this->createUser('petugas');
        $nasabah = Nasabah::create([
            'id_pengguna' => $customer->id,
            'id_bank_sampah' => $bank->id,
            'tgl_bergabung' => today(),
        ]);
        $petugas = Petugas::create([
            'id_pengguna' => $staff->id,
            'id_bank_sampah' => $bank->id,
        ]);
        $transaction = TransaksiPenyetoran::create([
            'id_nasabah' => $nasabah->id,
            'id_bank_sampah' => $bank->id,
            'id_petugas' => $petugas->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin, 'web');
        $transaction->update(['status' => 'dibatalkan']);

        $activity = AktivitasAdmin::where('modul', 'transaksi_penyetoran')
            ->where('data_id', $transaction->id)
            ->firstOrFail();

        $this->assertSame('pembatalan', $activity->jenis_aktivitas);
        $this->assertSame('pending', $activity->data_lama['status']);
        $this->assertSame('dibatalkan', $activity->data_baru['status']);
    }

    public function test_admin_account_edits_are_logged_without_recording_passwords(): void
    {
        $admin = $this->createUser('admin');
        $bank = BankSampah::create([
            'nama_bank' => 'Rumah Hijau',
            'alamat' => 'Alamat',
            'status' => 'aktif',
        ]);
        $customer = $this->createUser('nasabah');
        Nasabah::create([
            'id_pengguna' => $customer->id,
            'id_bank_sampah' => $bank->id,
            'tgl_bergabung' => today(),
        ]);

        Livewire::actingAs($admin, 'web')
            ->test(EditUser::class, ['record' => $customer->getRouteKey()])
            ->fillForm([
                'nama' => 'Nasabah Diperbarui',
                'email' => $customer->email,
                'no_telepon' => $customer->no_telepon,
                'role' => 'nasabah',
                'id_bank_sampah' => $bank->id,
                'status_akun' => 'aktif',
                'alamat' => 'Alamat baru',
                'password' => '',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $activity = AktivitasAdmin::where('modul', 'pengguna')
            ->where('data_id', $customer->id)
            ->where('jenis_aktivitas', 'update')
            ->firstOrFail();

        $this->assertSame('Nasabah', $activity->data_lama['nama']);
        $this->assertSame('Nasabah Diperbarui', $activity->data_baru['nama']);
        $this->assertArrayNotHasKey('password', $activity->data_baru);
    }

    private function createUser(string $role): User
    {
        return User::create([
            'nama' => ucfirst($role),
            'email' => $role.'-'.uniqid().'@example.test',
            'no_telepon' => '08'.random_int(1000000000, 9999999999),
            'password' => Hash::make('password123'),
            'role' => $role,
            'status_akun' => 'aktif',
        ]);
    }
}
