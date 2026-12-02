<?php

namespace Tests\Feature;

use App\Mail\LeadReceived;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LeadIpBlockingTest extends TestCase
{
    use RefreshDatabase;

    private function leadData(): array
    {
        return [
            'attivita' => 'Pasticceria Rossi',
            'comune' => 'Lucca',
            'nome' => 'Mario',
            'telefono' => '3200000000',
            'email' => 'mario@example.com',
            'consenso' => '1',
        ];
    }

    public function test_new_lead_records_the_client_ip_and_admin_can_block_it_from_the_detail(): void
    {
        config()->set('services.meta.pixel_id', null);
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.27'])
            ->post(route('pastry-trial.lead'), $this->leadData())
            ->assertRedirect(route('pastry-trial.landing', ['success' => 1]).'#modulo');

        $lead = Lead::firstOrFail();
        $this->assertSame('198.51.100.27', $lead->ip_address);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.leads.show', $lead))
            ->assertOk()
            ->assertSee('198.51.100.27')
            ->assertSee('Blocca IP');

        $this->from(route('admin.leads.show', $lead))
            ->post(route('admin.blocked-ips.store'), ['ip_address' => $lead->ip_address])
            ->assertRedirect(route('admin.leads.show', $lead));

        $this->assertDatabaseHas('blocked_lead_ips', ['ip_address' => '198.51.100.27']);
        $this->get(route('admin.leads.show', $lead))->assertSee('Sblocca IP');
    }

    public function test_blocked_ip_cannot_create_leads_or_queue_emails_on_other_landings(): void
    {
        config()->set('mail.lead_recipients', 'team@example.com');
        config()->set('services.meta.pixel_id', '1612527090508674');
        config()->set('services.meta.access_token', 'test-token');
        config()->set('services.meta.track_without_consent', true);
        Mail::fake();
        Http::preventStrayRequests();
        DB::table('blocked_lead_ips')->insert([
            'ip_address' => '198.51.100.27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.27'])
            ->post(route('pastry-trial.lead'), $this->leadData())
            ->assertRedirect(route('pastry-trial.landing', ['success' => 1]).'#modulo');
        $this->post(route('beauty-trial.lead'), $this->leadData())
            ->assertRedirect(route('beauty-trial.landing', ['success' => 1]).'#modulo');

        $this->assertDatabaseCount('leads', 0);
        $this->assertDatabaseCount('meta_events', 0);
        Mail::assertNotQueued(LeadReceived::class);
        Http::assertNothingSent();
    }

    public function test_admin_can_add_and_remove_an_ip_manually_and_validation_rejects_bad_addresses(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->from(route('admin.blocked-ips.index'))
            ->post(route('admin.blocked-ips.store'), ['ip_address' => 'not-an-ip'])
            ->assertSessionHasErrors('ip_address');
        $this->assertDatabaseCount('blocked_lead_ips', 0);

        $this->from(route('admin.blocked-ips.index'))
            ->post(route('admin.blocked-ips.store'), ['ip_address' => '2001:0db8:0:0:0:0:0:1'])
            ->assertRedirect(route('admin.blocked-ips.index'));

        $blockedIp = DB::table('blocked_lead_ips')->first();
        $this->assertSame('2001:db8::1', $blockedIp->ip_address);
        $this->get(route('admin.blocked-ips.index'))
            ->assertOk()
            ->assertSee('2001:db8::1');

        $this->from(route('admin.blocked-ips.index'))
            ->delete(route('admin.blocked-ips.destroy', $blockedIp->id))
            ->assertRedirect(route('admin.blocked-ips.index'));
        $this->assertDatabaseCount('blocked_lead_ips', 0);
    }

    public function test_unblocking_an_ip_allows_a_new_lead_again(): void
    {
        config()->set('services.meta.pixel_id', null);
        $blockedIp = DB::table('blocked_lead_ips')->insertGetId([
            'ip_address' => '198.51.100.27',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->delete(route('admin.blocked-ips.destroy', $blockedIp))
            ->assertRedirect();

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.27'])
            ->post(route('pastry-trial.lead'), $this->leadData())
            ->assertRedirect(route('pastry-trial.landing', ['success' => 1]).'#modulo');

        $this->assertDatabaseHas('leads', ['email' => 'mario@example.com', 'ip_address' => '198.51.100.27']);
    }

    public function test_untrusted_forwarded_header_does_not_override_the_client_ip(): void
    {
        config()->set('services.meta.pixel_id', null);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.27'])
            ->withHeader('X-Forwarded-For', '203.0.113.99')
            ->post(route('pastry-trial.lead'), $this->leadData())
            ->assertRedirect();

        $this->assertDatabaseHas('leads', ['email' => 'mario@example.com', 'ip_address' => '198.51.100.27']);
    }

    public function test_ip_blocking_controls_are_admin_only(): void
    {
        $this->get(route('admin.blocked-ips.index'))->assertRedirect(route('login'));
        $this->post(route('admin.blocked-ips.store'), ['ip_address' => '198.51.100.27'])
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.blocked-ips.index'))->assertForbidden();
        $this->post(route('admin.blocked-ips.store'), ['ip_address' => '198.51.100.27'])
            ->assertForbidden();
        $this->assertDatabaseCount('blocked_lead_ips', 0);
    }
}
