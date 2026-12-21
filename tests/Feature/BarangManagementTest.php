<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Database\Seeders\LegacyBarangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BarangManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_eloquent_can_create_list_and_find_a_barang_report(): void
    {
        $created = Barang::create($this->reportData());

        $this->assertSame('Dompet', Barang::all()->first()->nama);
        $this->assertSame($created->id, Barang::find($created->id)?->id);
        $this->assertDatabaseHas('barangs', [
            'id' => $created->id,
            'nama' => 'Dompet',
            'status' => 'Hilang',
        ]);
    }

    public function test_nemu_homepage_shows_database_reports_and_can_filter_them(): void
    {
        Barang::create($this->reportData());
        Barang::create($this->reportData([
            'nama' => 'Kunci motor',
            'status' => 'Ditemukan',
            'kategori' => 'Aksesoris',
        ]));

        $this->get('/')
            ->assertOk()
            ->assertSee('NEMU')
            ->assertSee('Dompet')
            ->assertSee('Kunci motor');

        $this->get('/?status=Hilang')
            ->assertOk()
            ->assertSee('Daftar laporan (1)')
            ->assertSee('Dompet')
            ->assertSee('Kunci motor');
    }

    public function test_homepage_uses_nemu_metadata_and_a_query_free_canonical_url(): void
    {
        config(['app.url' => 'https://nemu.example']);

        $this->get('/?q=dompet')
            ->assertOk()
            ->assertSee('<title>Beranda | NEMU</title>', false)
            ->assertSee('<meta name="description" content="NEMU membantu mahasiswa UMM mencari dan melaporkan barang hilang atau ditemukan di area kampus.">', false)
            ->assertSee('<link rel="canonical" href="https://nemu.example/">', false);
    }

    public function test_homepage_uses_a_webp_logo_and_sized_lazy_report_photos(): void
    {
        Barang::create($this->reportData(['foto' => 'barang/dompet.jpg']));

        $this->get('/')
            ->assertOk()
            ->assertSee('assets/nemu-logo.webp')
            ->assertSee('width="40" height="40"', false)
            ->assertSee('alt="Foto barang Dompet, status hilang"', false)
            ->assertSee('width="800"', false)
            ->assertSee('height="600"', false)
            ->assertSee('loading="lazy"', false);
    }

    public function test_sitemap_and_robots_use_the_configured_site_url(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        config([
            'app.env' => 'production',
            'app.url' => 'https://nemu.example',
        ]);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /laporan')
            ->assertSee('Sitemap: https://nemu.example/sitemap.xml');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>https://nemu.example/</loc>', false);
    }

    public function test_duplicate_home_url_redirects_permanently_to_root(): void
    {
        $response = $this->get('/nemu');

        $this->assertSame(301, $response->status());
        $this->assertSame('/', parse_url((string) $response->headers->get('Location'), PHP_URL_PATH));
    }

    public function test_http_requests_redirect_to_https_when_configured(): void
    {
        config(['app.force_https' => true]);

        $response = $this->get('/?q=dompet');

        $this->assertSame(301, $response->status());
        $this->assertStringStartsWith('https://', (string) $response->headers->get('Location'));
    }

    public function test_report_management_page_loads_reports_through_the_api(): void
    {
        Barang::create($this->reportData());

        $user = User::factory()->create(['nim' => '20240020']);

        $this->actingAs($user)
            ->get(route('laporan.index').'?q=Dompet')
            ->assertOk()
            ->assertSee('<title>Kelola Laporan | NEMU</title>', false)
            ->assertSee('id="reportApiManager"', false)
            ->assertSee('data-api-url="'.url('/api/items').'"', false)
            ->assertSee('data-api-nim="20240020"', false)
            ->assertSee('assets/report-api.js')
            ->assertSee('Dompet');
    }

    public function test_existing_create_and_edit_forms_submit_to_the_api(): void
    {
        $user = User::factory()->create();
        $barang = Barang::create($this->reportData());

        $this->actingAs($user)
            ->get(route('laporan.lost.create'))
            ->assertOk()
            ->assertSee('<title>Lapor Barang Hilang | NEMU</title>', false)
            ->assertSee('data-api-mode="create"', false)
            ->assertSee('data-api-url="'.url('/api/items').'"', false)
            ->assertSee('assets/report-api.js');

        $this->actingAs($user)
            ->get(route('laporan.edit', $barang))
            ->assertOk()
            ->assertSee('<title>Edit Laporan | NEMU</title>', false)
            ->assertSee('data-api-mode="update"', false)
            ->assertSee('data-api-url="'.url('/api/items/'.$barang->id).'"', false);
    }

    public function test_barang_report_can_be_created_updated_and_deleted(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('laporan.store'), $this->reportData())
            ->assertRedirect(route('home'));

        $barang = Barang::query()->where('nama', 'Dompet')->firstOrFail();

        $this->put(route('laporan.update', $barang), $this->reportData([
            'nama' => 'Dompet hitam',
            'status' => 'Ditemukan',
        ]))->assertRedirect(route('laporan.index'));

        $this->assertDatabaseHas('barangs', [
            'id' => $barang->id,
            'nama' => 'Dompet hitam',
            'status' => 'Ditemukan',
        ]);

        $this->delete(route('laporan.destroy', $barang))
            ->assertRedirect(route('laporan.index'));

        $this->assertDatabaseMissing('barangs', ['id' => $barang->id]);
    }

    public function test_report_forms_set_the_requested_lost_or_found_status(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('laporan.lost.create'))
            ->assertOk()
            ->assertSee('value="Hilang"', false);

        $this->get(route('laporan.found.create'))
            ->assertOk()
            ->assertSee('value="Ditemukan"', false);
    }

    public function test_login_page_is_available_from_the_nemu_navigation(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<title>Masuk | NEMU</title>', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('Masuk ke NEMU')
            ->assertSee('label for="nim">NIM</label>', false)
            ->assertSee('name="password"', false)
            ->assertSee('data-api-login', false)
            ->assertSee(route('login.store'))
            ->assertSee(route('register'));

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('<title>Daftar | NEMU</title>', false)
            ->assertSee('Buat akun')
            ->assertSee('password_confirmation');
    }

    public function test_report_requires_valid_contact_and_item_details(): void
    {
        $this->actingAs(User::factory()->create());

        $this->from(route('laporan.lost.create'))
            ->post(route('laporan.store'), [])
            ->assertRedirect(route('laporan.lost.create'))
            ->assertSessionHasErrors([
                'nama',
                'kategori',
                'lokasi',
                'tanggal',
                'status',
                'nama_pelapor',
                'telepon',
            ]);

        $this->assertDatabaseCount('barangs', 0);
    }

    public function test_create_and_update_require_description_and_limit_name_to_100_characters(): void
    {
        $this->actingAs(User::factory()->create());

        $validData = $this->reportData();
        $tooLongName = str_repeat('a', 101);

        $this->from(route('laporan.lost.create'))
            ->post(route('laporan.store'), array_merge($validData, [
                'deskripsi' => '',
            ]))
            ->assertRedirect(route('laporan.lost.create'))
            ->assertSessionHasErrors(['deskripsi']);

        $this->from(route('laporan.lost.create'))
            ->post(route('laporan.store'), array_merge($validData, [
                'nama' => $tooLongName,
            ]))
            ->assertRedirect(route('laporan.lost.create'))
            ->assertSessionHasErrors(['nama']);

        $barang = Barang::create($validData);

        $this->from(route('laporan.edit', $barang))
            ->put(route('laporan.update', $barang), array_merge($validData, [
                'deskripsi' => '',
            ]))
            ->assertRedirect(route('laporan.edit', $barang))
            ->assertSessionHasErrors(['deskripsi']);

        $this->from(route('laporan.edit', $barang))
            ->put(route('laporan.update', $barang), array_merge($validData, [
                'nama' => $tooLongName,
            ]))
            ->assertRedirect(route('laporan.edit', $barang))
            ->assertSessionHasErrors(['nama']);

        $this->assertSame('Dompet', $barang->fresh()->nama);
        $this->assertSame('Dompet warna hitam.', $barang->fresh()->deskripsi);
    }

    public function test_registration_stores_a_hashed_password_and_authenticates_the_user(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Nanda',
            'nim' => '20240001',
            'password' => 'password-aman',
            'password_confirmation' => 'password-aman',
        ])->assertRedirect(route('home'));

        $user = User::query()->where('nim', '20240001')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('password-aman', $user->password));
        $this->assertNotSame('password-aman', $user->password);
    }

    public function test_login_rejects_unknown_credentials_and_accepts_a_registered_account(): void
    {
        $user = User::factory()->create([
            'nim' => '20240002',
            'password' => 'password-aman',
        ]);

        $this->post(route('login.store'), [
            'nim' => 'nim-tidak-terdaftar',
            'password' => 'sembarang',
        ])->assertSessionHasErrors('nim');

        $this->assertGuest();

        $this->post(route('login.store'), [
            'nim' => '20240002',
            'password' => 'password-aman',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_report_crud_requires_authentication_and_logout_ends_the_session(): void
    {
        $this->get(route('laporan.index'))
            ->assertRedirect(route('login'));

        $this->get(route('laporan.lost.create'))
            ->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_legacy_reports_are_imported_without_creating_duplicates(): void
    {
        $source = json_decode(
            file_get_contents(base_path('legacy/db.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        $expectedCount = count($source['barang']);

        $this->seed(LegacyBarangSeeder::class);
        $this->seed(LegacyBarangSeeder::class);

        $this->assertDatabaseCount('barangs', $expectedCount);
    }

    /**
     * @return array<string, string>
     */
    private function reportData(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Dompet',
            'kategori' => 'Lainnya',
            'lokasi' => 'Perpustakaan',
            'tanggal' => '2026-11-15',
            'jam' => '10:30',
            'deskripsi' => 'Dompet warna hitam.',
            'status' => 'Hilang',
            'nama_pelapor' => 'Mahasiswa NEMU',
            'telepon' => '081234567890',
            'penyimpanan' => '',
        ], $overrides);
    }
}
