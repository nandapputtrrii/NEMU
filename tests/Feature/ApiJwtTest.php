<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiJwtTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Dompet',
            'kategori' => 'Aksesoris',
            'lokasi' => 'Perpustakaan UMM',
            'tanggal' => '2026-11-20',
            'jam' => '10:30',
            'deskripsi' => 'Dompet kulit warna hitam.',
            'status' => 'Hilang',
            'nama_pelapor' => 'Nanda',
            'telepon' => '081234567890',
        ], $overrides);
    }

    private function tokenFor(User $user): string
    {
        return auth('api')->login($user);
    }

    private function bearer(?User $user = null): array
    {
        return ['Authorization' => 'Bearer '.$this->tokenFor($user ?? User::factory()->create())];
    }

    // ---------- Week 11: JWT login ----------

    public function test_login_with_valid_nim_and_password_returns_a_jwt(): void
    {
        User::factory()->create(['nim' => '20240010', 'password' => 'password-aman']);

        $this->postJson('/api/login', ['nim' => '20240010', 'password' => 'password-aman'])
            ->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'user'])
            ->assertJsonPath('token_type', 'bearer');
    }

    public function test_login_rejects_wrong_password_and_unknown_user(): void
    {
        User::factory()->create(['nim' => '20240011', 'password' => 'password-aman']);

        $this->postJson('/api/login', ['nim' => '20240011', 'password' => 'salah'])
            ->assertUnauthorized();

        $this->postJson('/api/login', ['nim' => 'tidak-ada', 'password' => 'password-aman'])
            ->assertUnauthorized();

        $this->postJson('/api/login', [])->assertUnprocessable();
    }

    // ---------- Week 11: protected API ----------

    public function test_protected_api_rejects_request_without_token(): void
    {
        $this->getJson('/api/items')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated. Token tidak dikirim.');
    }

    public function test_protected_api_rejects_invalid_token(): void
    {
        $this->getJson('/api/items', ['Authorization' => 'Bearer token-palsu'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated. Token tidak valid atau sudah kedaluwarsa.');
    }

    public function test_protected_api_accepts_valid_token(): void
    {
        Barang::create($this->payload());

        $this->getJson('/api/items', $this->bearer())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Dompet');
    }

    public function test_configured_frontend_origin_can_preflight_api_requests(): void
    {
        $this->call('OPTIONS', '/api/items', server: [
            'HTTP_ORIGIN' => 'http://localhost:3000',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
        ])
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
    }

    public function test_me_returns_the_authenticated_user(): void
    {
        $user = User::factory()->create(['nim' => '20240012']);

        $this->getJson('/api/me', $this->bearer($user))
            ->assertOk()
            ->assertJsonPath('data.nim', '20240012');
    }

    public function test_logout_invalidates_the_token(): void
    {
        $headers = $this->bearer();

        $this->postJson('/api/logout', [], $headers)->assertOk();

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/items', $headers)->assertUnauthorized();
    }

    public function test_web_session_login_still_works_with_jwt_installed(): void
    {
        $this->get(route('laporan.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('laporan.index'))
            ->assertOk();
    }

    // ---------- Week 11 + 12: CRUD API & file upload ----------

    public function test_items_can_be_created_updated_and_deleted_through_the_api(): void
    {
        $headers = $this->bearer();

        $id = $this->postJson('/api/items', $this->payload(), $headers)
            ->assertCreated()
            ->assertJsonPath('data.nama', 'Dompet')
            ->json('data.id');

        $this->putJson("/api/items/{$id}", $this->payload(['nama' => 'Dompet Hitam']), $headers)
            ->assertOk()
            ->assertJsonPath('data.nama', 'Dompet Hitam');

        $this->getJson("/api/items/{$id}", $headers)->assertOk();

        $this->deleteJson("/api/items/{$id}", [], $headers)->assertOk();

        $this->assertDatabaseMissing('barangs', ['id' => $id]);
        $this->getJson("/api/items/{$id}", $headers)->assertNotFound();
    }

    public function test_api_validates_item_fields(): void
    {
        $this->postJson('/api/items', $this->payload(['nama' => '', 'telepon' => '123']), $this->bearer())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nama', 'telepon']);
    }

    public function test_api_stores_uploaded_photo_on_public_disk_and_saves_the_path(): void
    {
        Storage::fake('public');

        $response = $this->post('/api/items', $this->payload([
            'foto' => UploadedFile::fake()->image('dompet.jpg'),
        ]), $this->bearer() + ['Accept' => 'application/json'])
            ->assertCreated();

        $path = $response->json('data.foto');

        $this->assertStringStartsWith('barang/', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertDatabaseHas('barangs', ['foto' => $path]);
        $this->assertStringContainsString('storage/'.$path, $response->json('data.foto_url'));
    }

    public function test_api_rejects_non_image_and_oversized_files(): void
    {
        Storage::fake('public');
        $headers = $this->bearer() + ['Accept' => 'application/json'];

        $this->post('/api/items', $this->payload([
            'foto' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]), $headers)->assertUnprocessable()->assertJsonValidationErrors('foto');

        $this->post('/api/items', $this->payload([
            'foto' => UploadedFile::fake()->image('besar.jpg')->size(6000),
        ]), $headers)->assertUnprocessable()->assertJsonValidationErrors('foto');

        $this->assertDatabaseCount('barangs', 0);
    }

    public function test_replacing_and_deleting_an_item_removes_the_old_photo_file(): void
    {
        Storage::fake('public');
        $headers = $this->bearer() + ['Accept' => 'application/json'];

        $old = $this->post('/api/items', $this->payload([
            'foto' => UploadedFile::fake()->image('lama.jpg'),
        ]), $headers)->json('data');

        // FormData tidak bisa memakai PUT langsung: gunakan POST + _method=PUT
        $new = $this->post("/api/items/{$old['id']}", $this->payload([
            '_method' => 'PUT',
            'foto' => UploadedFile::fake()->image('baru.jpg'),
        ]), $headers)->assertOk()->json('data');

        Storage::disk('public')->assertMissing($old['foto']);
        Storage::disk('public')->assertExists($new['foto']);

        $this->deleteJson("/api/items/{$old['id']}", [], $headers)->assertOk();
        Storage::disk('public')->assertMissing($new['foto']);
    }
}
