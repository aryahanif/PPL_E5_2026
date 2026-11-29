<?php

namespace Tests\Feature;

use App\Contracts\ProjectDirectory;
use App\Data\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\LiveIntegration;
use Tests\TestCase;

/** Blade screens 1-3: dev login, projects, meetings list. */
class WebPagesTest extends TestCase
{
    use LiveIntegration;
    use RefreshDatabase;

    protected $seed = true;

    public function test_guest_is_sent_to_dev_login(): void
    {
        $this->get('/projects')->assertRedirect('/dev-login');

        $this->get('/dev-login')->assertOk()->assertSee('019a0000-f101-7000-8000-000000000007')->assertSee('019a0000-f101-7000-8000-000000000092');
    }

    public function test_dev_login_then_projects_and_meetings_pages(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000091'])->assertRedirect('/projects');

        $this->get('/projects')->assertOk()
            ->assertSee('Proyek Contoh Sistem Informasi')
            ->assertSee('D-1 (mock)')
            ->assertSee('REGISTERED')
            ->assertDontSee('Proyek Contoh Nonaktif');

        $this->get('/projects/019a0000-d101-7000-8000-000000000014/meetings')->assertOk()
            ->assertSeeInOrder(['Weekly Meeting Minggu 4', 'Weekly Meeting Minggu 3', 'Weekly Meeting Minggu 2'])
            ->assertSee('FINAL');
    }

    public function test_dev_login_rejects_unknown_account(): void
    {
        $this->post('/dev-login', ['accountId' => 'acc-unknown'])->assertStatus(422);
    }

    public function test_live_d1_name_and_status_are_displayed_as_returned(): void
    {
        $projectId = '01924b1e-7f32-7a81-9b12-45e8a1234567';
        $projectName = 'Proyek dari respons D-1';
        $this->useLiveProjects([$projectId => ['019a0000-f101-7000-8000-000000000007']]);

        $project = $this->d1Project($projectId);
        $project['projectName'] = $projectName;
        $this->fakeHttp(['d1.test/api/v1/projects*' => Http::response([
            'data' => [$project],
            'meta' => ['total' => 1, 'page' => 1, 'limit' => 100, 'totalPages' => 1],
        ])]);

        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSee($projectName)
            ->assertSee('D-1 (live)')
            ->assertSee('REGISTERED');
    }

    public function test_meetings_page_for_non_member_is_403(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000092']);

        $this->get('/projects/019a0000-d101-7000-8000-000000000014/meetings')->assertForbidden();
    }

    public function test_sidebar_menus_use_last_opened_project_on_projects_page(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects/019a0000-d101-7000-8000-000000000016/meetings')->assertOk();

        $this->get('/projects')->assertOk()
            ->assertSee('href="/projects/019a0000-d101-7000-8000-000000000016/risk-issues"', false)
            ->assertSee('Change Request');

        $this->get('/action-items')->assertOk()
            ->assertSee('href="/projects/019a0000-d101-7000-8000-000000000016/risk-issues"', false)
            ->assertSee('href="/action-items"', false);
    }

    public function test_project_menus_are_hidden_until_a_project_is_chosen(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSee('Action Items')
            ->assertDontSee('Rapat</a>', false)
            ->assertDontSee('MoM</a>', false)
            ->assertDontSee('Change Request')
            ->assertDontSee('Risiko &amp; Isu', false);
    }

    public function test_single_active_project_is_used_automatically(): void
    {
        $this->app->instance(ProjectDirectory::class, new class implements ProjectDirectory
        {
            public function find(string $projectId): ?Project
            {
                return $this->activeForAccount('')[0];
            }

            public function activeForAccount(string $accountId): array
            {
                return [new Project('019a0000-d101-7000-8000-000000000014', 'Proyek Tunggal', true, ['019a0000-f101-7000-8000-000000000091'], 'REGISTERED')];
            }
        });

        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000091']);

        $this->get('/projects')->assertOk()
            ->assertSee('href="/projects/019a0000-d101-7000-8000-000000000014/risk-issues"', false);
    }

    public function test_session_project_of_another_account_is_ignored(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000092']);

        $this->withSession(['currentProjectId' => '019a0000-d101-7000-8000-000000000014'])
            ->get('/projects')->assertOk()
            ->assertDontSee('019a0000-d101-7000-8000-000000000014')
            ->assertDontSee('Proyek Contoh Sistem Informasi')
            ->assertSessionMissing('currentProjectId');
    }
}
