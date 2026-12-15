<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstitutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_place_is_added_on_sign_up_and_can_be_merged_by_an_admin(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $signUp = fn (string $username, string $origin, string $place) => $this->post(route('register'), [
            'name' => ucfirst($username), 'username' => $username, 'email' => "{$username}@gmail.com",
            'password' => 'RahasiaSekali1', 'password_confirmation' => 'RahasiaSekali1',
            'origin_type' => $origin, 'institution' => $place,
        ])->assertSessionHasNoErrors();

        $signUp('ani', 'mahasiswa', 'Universitas  Udayana');
        $this->post(route('logout'));
        $signUp('budi', 'mahasiswa', 'universitas udayana ');
        $this->post(route('logout'));
        $signUp('citra', 'karyawan', 'Udayana');
        $this->post(route('logout'));
        $signUp('dewi', 'pelajar', 'sma negeri 1 bandung');
        $this->post(route('logout'));
        // Picking "Universitas" and typing it again still lands on the same campus.
        $signUp('eka', 'mahasiswa', 'Universitas universitas udayana');
        $this->post(route('logout'));

        // Case and spaces don't make a new place; a student's place is a campus.
        $udayana = Institution::where('name', 'Universitas Udayana')->firstOrFail();
        $this->assertSame('kampus', $udayana->type);
        $this->assertSame(3, $udayana->users()->count());
        $short = Institution::where('name', 'Udayana')->firstOrFail();
        $this->assertSame('perusahaan', $short->type);
        // A pupil names a school, and an all-lowercase name is tidied.
        $this->assertSame('sekolah', Institution::where('name', 'SMA Negeri 1 Bandung')->value('type'));
        // Each origin's dropdown lists only its own kind of place.
        $this->assertSame(['Universitas Udayana'], Institution::suggestions()['kampus']);
        $this->assertNotContains('Universitas Udayana', Institution::suggestions()['perusahaan']);

        $admin = User::factory()->create(['username' => 'adminray'])->assignRole('admin');
        $this->actingAs($admin)->get(route('admin.users.index', ['role' => 'student', 'institusi' => $udayana->id]))
            ->assertOk()->assertSee('Ani')->assertSee('Budi')->assertDontSee('Citra');

        $this->post(route('admin.institutions.merge'), ['from' => $short->id, 'into' => $udayana->id])->assertSessionHasNoErrors();
        $this->assertModelMissing($short);
        $this->assertSame(4, $udayana->users()->count());
        $this->get(route('admin.institutions.index'))->assertOk()->assertSee('4 peserta');

        // A place the admin adds shows up on the sign-up form; one the admin hides does not.
        $this->post(route('admin.institutions.store'), ['name' => 'PT Sinar Jaya', 'type' => 'perusahaan'])->assertSessionHasNoErrors();
        $this->put(route('admin.institutions.update', $udayana), ['name' => 'Universitas Udayana', 'type' => 'kampus'])->assertSessionHasNoErrors();
        $this->post(route('logout'));
        $this->get(route('register'))->assertSee('PT Sinar Jaya')->assertDontSee('Universitas Udayana');
    }
}
