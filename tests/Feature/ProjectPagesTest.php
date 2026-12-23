<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\LiveIntegration;
use Tests\TestCase;

/** Screen 2: the project table (/projects) and the project detail (/projects/{projectId}). */
class ProjectPagesTest extends TestCase
{
    use LiveIntegration;
    use RefreshDatabase;

    protected $seed = true;

    private const PM = '019a0000-f101-7000-8000-000000000007';

    private const TL = '019a0000-f101-7000-8000-000000000042';

    private const TW = '019a0000-f101-7000-8000-000000000091';

    private const OTHER_TW = '019a0000-f101-7000-8000-000000000092';

    private const ACTIVE = '019a0000-d101-7000-8000-000000000014';

    private const INACTIVE = '019a0000-d101-7000-8000-000000000015';

    private const LIVE_ACTIVE = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const LIVE_INACTIVE = '01924b1e-7f32-7a81-9b12-45e8a1234002';

    private function loginAs(string $accountId): void
    {
        $this->post('/dev-login', ['accountId' => $accountId])->assertRedirect('/projects');
    }

    /** D-1 live with one active and one DRAFT project of the PM; $stub may answer (or fail) first. */
    private function useLiveD1(?\Closure $stub = null): void
    {
        $this->useLiveProjects([self::LIVE_ACTIVE => [self::PM], self::LIVE_INACTIVE => [self::PM]]);
        config(['e5.live.d1.token' => 'd1-test-token']);
        $this->resetAdapters();

        $d1 = $this->d1Stub([
            self::LIVE_ACTIVE => $this->d1Project(self::LIVE_ACTIVE, extra: ['projectName' => 'Proyek Aktif D-1']),
            self::LIVE_INACTIVE => $this->d1Project(self::LIVE_INACTIVE, 'DRAFT', extra: ['projectName' => 'Proyek Draf D-1']),
        ]);
        $this->fakeHttp(['d1.test/*' => fn (Request $request) => ($stub ? $stub($request) : null) ?? $d1($request)]);
    }

    public function test_table_shows_active_and_inactive_projects(): void
    {
        $this->loginAs(self::PM);

        $this->get('/projects')->assertOk()
            ->assertSee('Pantau proyek tempat Anda menjadi anggota.')
            ->assertSee('<table class="stacked">', false)
            ->assertSee('Semua <span class="count">3</span>', false)
            ->assertSee('Aktif <span class="count">2</span>', false)
            ->assertSee('Belum aktif <span class="count">1</span>', false)
            ->assertSeeInOrder(['Proyek Contoh Sistem Informasi', 'ACTIVE · REGISTERED'])
            ->assertSeeInOrder(['Proyek Contoh Nonaktif', 'BELUM AKTIF · DRAFT'])
            ->assertSee('href="/projects/'.self::ACTIVE.'"', false)
            ->assertSee('href="/projects/'.self::INACTIVE.'"', false);
    }

    public function test_tabs_filter_the_rows(): void
    {
        $this->loginAs(self::PM);

        $this->get('/projects?status=active')->assertOk()
            ->assertSee('Proyek Contoh Sistem Informasi')
            ->assertDontSee('Proyek Contoh Nonaktif');

        $this->get('/projects?status=inactive')->assertOk()
            ->assertSee('Proyek Contoh Nonaktif')
            ->assertDontSee('Proyek Contoh Sistem Informasi');
    }

    public function test_search_filters_by_name_and_project_id(): void
    {
        $this->loginAs(self::PM);

        $this->get('/projects?q=terlambat')->assertOk()
            ->assertSee('Proyek Contoh Terlambat')
            ->assertSee('Semua <span class="count">1</span>', false)
            ->assertDontSee('Proyek Contoh Sistem Informasi')
            ->assertDontSee('Proyek Contoh Nonaktif');

        $this->get('/projects?q=000000000015')->assertOk()
            ->assertSee('Proyek Contoh Nonaktif')
            ->assertDontSee('Proyek Contoh Terlambat');

        $this->get('/projects?status=active&q=nonaktif')->assertOk()->assertSee('Tidak ada proyek yang cocok');
    }

    public function test_malformed_filters_are_ignored(): void
    {
        $this->loginAs(self::PM);

        $this->get('/projects?q[]=x&status[]=active')->assertOk()->assertSee('Semua <span class="count">3</span>', false);
    }

    public function test_empty_inactive_tab(): void
    {
        $this->loginAs(self::TL);

        $this->get('/projects?status=inactive')->assertOk()->assertSee('Tidak ada proyek belum aktif');
    }

    public function test_account_without_projects(): void
    {
        $this->useLiveProjects([]);
        $this->fakeD1([]);
        $this->loginAs(self::PM);

        $this->get('/projects')->assertOk()->assertSee('Belum ada proyek');
    }

    public function test_indicator_is_not_shown_for_an_inactive_project(): void
    {
        $this->loginAs(self::PM);

        $this->get('/projects?status=active')->assertOk()->assertSee('ON_TRACK');
        $this->get('/projects?status=inactive')->assertOk()
            ->assertDontSee('ON_TRACK')
            ->assertDontSee('DELAYED')
            ->assertDontSee('Belum lengkap');
    }

    #[DataProvider('names')]
    public function test_avatar_initials_ignore_non_letters(string $name, string $initials): void
    {
        $this->blade('<x-avatar :name="$name" />', ['name' => $name])->assertSee('>'.$initials.'</span>', false);
    }

    public static function names(): array
    {
        return [
            'brackets' => ['Amaliyah (Demo)', 'AD'],
            'two words' => ['pm contoh', 'PC'],
            'word without letters' => ['Rina - 2 Putri', 'RP'],
            'accent' => ['Élodie', 'É'],
            'no letters' => ['123', '?'],
        ];
    }

    public function test_active_project_detail_for_the_pm(): void
    {
        $this->loginAs(self::PM);

        $response = $this->get('/projects/'.self::ACTIVE)->assertOk()
            ->assertSee('ACTIVE · REGISTERED')
            ->assertSee('Proyek Contoh Sistem Informasi')
            ->assertSee('Sumber data: D-1 (mock)')
            ->assertSeeInOrder(['Data proyek (D-1)', 'PM Contoh', 'TL Contoh', 'TW Contoh'])
            ->assertSeeInOrder(['Ringkasan pengawasan', '3 rapat', 'Berikutnya:', 'WIB'])
            ->assertSee('Draf 0 · Direview 0 · Revisi 0 · Final 1')
            ->assertSeeInOrder(['Risiko &amp; isu', '2 terbuka', 'Action item', '2 terbuka', '1 terlambat'], false)
            ->assertSee('Menunggu analisis: 1')
            ->assertSee('Menunggu keputusan: 0')
            ->assertSee('Disetujui: 0')
            ->assertSee('Ditolak: 0')
            ->assertSee('Target: E-3 (mock)')
            ->assertSee('Progres: E-4 (mock)');

        foreach (['meetings', 'moms', 'action-items', 'change-requests', 'risk-issues', 'audit'] as $page) {
            $response->assertSee('class="btn" href="/projects/'.self::ACTIVE.'/'.$page.'"', false);
        }
    }

    public function test_tw_detail_counts_own_action_items_and_has_no_indicator_or_audit(): void
    {
        $this->loginAs(self::TW);

        $this->get('/projects/'.self::ACTIVE)->assertOk()
            ->assertSeeInOrder(['Action item milik Anda', '1 terbuka', '1 terlambat'])
            ->assertDontSee('Indikator')
            ->assertDontSee('Jejak Audit');
    }

    public function test_inactive_project_detail_is_read_only(): void
    {
        $this->loginAs(self::PM);

        $this->get('/projects/'.self::INACTIVE)->assertOk()
            ->assertSee('BELUM AKTIF · DRAFT')
            ->assertSee('Proyek belum diregistrasi di D-1. Rapat, risiko, dan change request belum dapat dicatat.')
            ->assertSee('Data proyek (D-1)')
            ->assertDontSee('ACTIVE · ')
            ->assertDontSee('Ringkasan pengawasan')
            ->assertDontSee('Indikator')
            ->assertDontSee('/create')
            ->assertDontSee('class="btn" href', false);
    }

    public function test_only_the_projects_menu_is_highlighted_on_the_detail_page(): void
    {
        $this->loginAs(self::PM);

        $html = $this->get('/projects/'.self::ACTIVE)->assertOk()->assertSee('<a href="/projects" class="active">', false)->getContent();

        $this->assertSame(1, substr_count($html, 'class="active"'));
    }

    public function test_unknown_project_is_404(): void
    {
        $this->loginAs(self::PM);

        $this->get('/projects/019a0000-d101-7000-8000-000000000099')->assertNotFound()->assertSee('Proyek tidak ditemukan');
    }

    public function test_non_member_is_403(): void
    {
        $this->loginAs(self::OTHER_TW);

        $this->get('/projects/'.self::ACTIVE)->assertForbidden()->assertSee('Anda bukan anggota proyek ini');
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/projects/'.self::ACTIVE)->assertRedirect('/dev-login');
    }

    public function test_live_d1_lists_and_opens_an_inactive_project(): void
    {
        $this->useLiveD1();
        $this->loginAs(self::PM);

        $this->get('/projects')->assertOk()
            ->assertSee('Proyek Aktif D-1')
            ->assertSeeInOrder(['Proyek Draf D-1', 'D-1 (live)', 'BELUM AKTIF · DRAFT'])
            ->assertDontSee('tidak tersedia');

        $this->get('/projects/'.self::LIVE_INACTIVE)->assertOk()->assertSee('BELUM AKTIF · DRAFT');
    }

    public function test_projects_page_survives_d1_failing_on_the_inactive_list(): void
    {
        // Only the list without a status (= the inactive lookup) fails.
        $this->useLiveD1(fn (Request $request) => str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/projects') && ! isset($request['status'])
            ? Http::response([], 500)
            : null);
        $this->loginAs(self::PM);

        $this->get('/projects')->assertOk()
            ->assertSee('Proyek Aktif D-1')
            ->assertSee('Data proyek belum aktif dari D-1 tidak tersedia');

        $this->get('/projects?status=inactive')->assertOk()
            ->assertSee('Data proyek belum aktif dari D-1 tidak tersedia')
            ->assertDontSee('Tidak ada proyek belum aktif');
    }

    public function test_detail_is_a_clear_503_when_d1_is_down(): void
    {
        $this->useLiveD1(fn () => throw new ConnectionException('refused'));
        $this->loginAs(self::PM);

        $this->get('/projects/'.self::LIVE_ACTIVE)->assertStatus(503)
            ->assertSee('Layanan tidak tersedia')
            ->assertSee('Layanan D-1 tidak dapat dihubungi');
    }

    public function test_meetings_page_of_an_inactive_project_has_no_active_badge_or_schedule_button(): void
    {
        $this->loginAs(self::PM);

        $this->get('/projects/'.self::INACTIVE.'/meetings')->assertOk()
            ->assertSee('BELUM AKTIF · DRAFT')
            ->assertDontSee('ACTIVE')
            ->assertDontSee('Jadwalkan Rapat');

        $this->get('/projects/'.self::ACTIVE.'/meetings')->assertOk()
            ->assertSee('ACTIVE · REGISTERED')
            ->assertSee('Jadwalkan Rapat');
    }
}
