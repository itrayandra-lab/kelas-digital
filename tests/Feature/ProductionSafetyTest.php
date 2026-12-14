<?php

namespace Tests\Feature;

use App\Models\ShareDomain;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShareDomainPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_browser_safety_headers_and_health_checks_the_database(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->get('/up')->assertOk();
        $this->artisan('app:cek-produksi')->expectsOutputToContain('Database tersambung')->assertFailed();
    }

    public function test_switching_a_share_domain_needs_the_edit_permission(): void
    {
        $this->seed([RolePermissionSeeder::class, ShareDomainPermissionSeeder::class]);
        $domain = ShareDomain::create(['domain_name' => 'mitra.test', 'webhook_url' => 'https://mitra.test/hook', 'api_key' => 'x', 'status' => 'active']);
        $viewer = User::factory()->create(['username' => 'lihatdomain'])->givePermissionTo(['access admin panel', 'view share domains']);

        $this->actingAs($viewer)->patch(route('admin.share-domains.deactivate', $domain->id))->assertForbidden();
        $this->assertSame('active', $domain->fresh()->status);
    }
}
