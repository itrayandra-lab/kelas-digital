<?php

namespace Tests\Feature;

use App\Models\Expert;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\TeamAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeamAccountSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_pakar_gets_a_login_and_a_mentor_but_never_on_the_live_site(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $yusep = Expert::where('slug', 'yusep-maulana')->sole(); // made by the experts migration
        $yusep->update(['user_id' => null]);

        $this->app['env'] = 'production';
        (new TeamAccountSeeder)->run();
        $this->assertNull($yusep->fresh()->user_id);

        $this->app['env'] = 'local';
        $this->seed(TeamAccountSeeder::class);
        $this->seed(TeamAccountSeeder::class);

        $pakar = $yusep->fresh()->user;
        $this->assertTrue($pakar->hasRole('pakar') && $pakar->canLogIn() && Hash::check('RayDemo2026!', $pakar->password));
        $this->assertSame(['amaizing-class'], $pakar->schools->pluck('slug')->all());
        $mentor = User::where('username', 'mentor_yusep')->sole();
        $this->assertTrue($mentor->hasRole('mentor') && $mentor->canLogIn());
        $this->assertSame($pakar->id, $mentor->supervisor_id);
    }
}
