<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_accounts_are_managed_inside_the_menu_group_they_work_in(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create(['username' => 'adminmenu'])->assignRole('admin');
        $staff = User::factory()->create(['name' => 'Petugas Satu', 'username' => 'petugas1'])->assignRole('event-staff');
        User::factory()->create(['name' => 'Peserta Satu', 'username' => 'peserta1'])->assignRole('student');
        $this->actingAs($admin);

        // Sekolah, program and kelas come in that order, with pakar & mentor in the same group.
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Sekolah', 'Program', 'Kelas', 'Pakar &amp; Mentor', 'Assessment', 'Kelola Assessment',
                'Event', 'Petugas Event', 'Konten', 'Penulis &amp; Pengelola', 'Peserta', 'Pembayaran', 'Sistem', 'Semua Pengguna'], false);

        // Opened from Event, the list holds only event staff and no other role tabs.
        $this->get(route('admin.users.index', ['role' => 'event-staff']))->assertOk()
            ->assertSee('<title>Petugas Event', false)->assertSee('Petugas Satu')->assertDontSee('Peserta Satu')->assertDontSee('aria-label="Filter peran"', false);
        // Back from a staff member's page leads to the same list.
        $this->get(route('admin.users.show', $staff->id))->assertOk()
            ->assertSee(route('admin.users.index', ['role' => 'event-staff']), false);
    }
}
