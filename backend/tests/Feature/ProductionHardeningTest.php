<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\DonationSetting;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint_returns_200_when_healthy(): void
    {
        Storage::fake('public');

        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
                'checks' => [
                    'database' => 'ok',
                    'storage' => 'ok',
                ],
            ]);
    }

    public function test_donation_settings_update_records_audit_log_and_admin_can_view_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        DonationSetting::create([
            'title' => 'Kampanye Awal',
            'bank_account_number' => '1111111111',
            'whatsapp_number' => '628111111111',
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/donation-settings', [
                'bank_account_number' => '9999999999',
                'whatsapp_number' => '628999999999',
            ]);

        $response->assertStatus(200);

        $log = AuditLog::where('auditable_type', 'donation_settings')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertEquals($admin->id, $log->user_id);
        $this->assertEquals('donation-settings.updated', $log->action);
        $this->assertEquals('1111111111', $log->old_values['bank_account_number'] ?? null);
        $this->assertEquals('9999999999', $log->new_values['bank_account_number'] ?? null);
        $this->assertNotEmpty($log->ip_address);

        $listResponse = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/audit-logs');
        $listResponse->assertStatus(200)
            ->assertJsonPath('data.0.action', 'donation-settings.updated');
    }

    public function test_upload_processes_image_to_webp_and_preserves_qris_png_while_rejecting_svg(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        // 1. Foto umum lebar > 1600px harus di-resize <= 1600px dan dikonversi ke WebP (atau JPG jika GD tanpa WebP)
        $largeImage = UploadedFile::fake()->image('lapangan.jpg', 2000, 1000);
        $res = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/upload', [
                'image' => $largeImage,
                'folder' => 'programs',
            ]);

        $res->assertStatus(201);
        $path = $res->json('path');
        Storage::disk('public')->assertExists($path);
        $expectedExt = function_exists('imagewebp') ? '.webp' : '.jpg';
        $this->assertStringEndsWith($expectedExt, $path);

        $savedBytes = Storage::disk('public')->get($path);
        $dimensions = getimagesizefromstring($savedBytes);
        $this->assertLessThanOrEqual(1600, $dimensions[0]);

        // 2. Folder qris harus disimpan lossless PNG agar mudah dipindai
        $qrisImage = UploadedFile::fake()->image('qris-gsu.jpg', 600, 600);
        $qrisRes = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/upload', [
                'image' => $qrisImage,
                'folder' => 'qris',
            ]);

        $qrisRes->assertStatus(201);
        $this->assertStringEndsWith('.png', $qrisRes->json('path'));

        // 3. File SVG tetap ditolak
        $svg = UploadedFile::fake()->createWithContent('xss.svg', '<svg><script>alert(1)</script></svg>');
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/upload', ['image' => $svg, 'folder' => 'uploads'])
            ->assertStatus(422);
    }

    public function test_google_maps_embed_validation_rejects_non_embed_urls(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/contact-settings', [
                'google_maps_embed' => 'https://evil.example.com/embed',
            ])
            ->assertStatus(422);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/contact-settings', [
                'google_maps_embed' => '<iframe src="https://www.google.com/maps/embed?pb=123"></iframe>',
            ])
            ->assertStatus(422);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/contact-settings', [
                'google_maps_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3',
            ])
            ->assertStatus(200);
    }

    public function test_dynamic_sitemap_includes_only_active_programs(): void
    {
        Program::create([
            'title' => 'Beasiswa Yatim Aktif',
            'slug' => 'beasiswa-yatim-aktif',
            'category' => 'Pendidikan',
            'description' => 'Program aktif',
            'is_active' => true,
        ]);

        Program::create([
            'title' => 'Program Draft Nonaktif',
            'slug' => 'program-draft-nonaktif',
            'category' => 'Sosial',
            'description' => 'Program nonaktif',
            'is_active' => false,
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertStatus(200)
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('beasiswa-yatim-aktif')
            ->assertDontSee('program-draft-nonaktif');
    }

    public function test_og_meta_endpoint_renders_program_open_graph_tags(): void
    {
        Program::create([
            'title' => 'Bantuan Pangan Dhuafa',
            'slug' => 'bantuan-pangan-dhuafa',
            'category' => 'Sosial',
            'short_description' => 'Salurkan paket sembako untuk keluarga prasejahtera.',
            'description' => 'Deskripsi lengkap program bantuan pangan.',
            'image' => 'https://example.org/storage/programs/pangan.webp',
            'is_active' => true,
        ]);

        $response = $this->get('/api/public/og-render?path=/program/bantuan-pangan-dhuafa');

        $response->assertStatus(200)
            ->assertSee('property="og:title"', false)
            ->assertSee('Bantuan Pangan Dhuafa', false)
            ->assertSee('property="og:image" content="https://example.org/storage/programs/pangan.webp"', false);
    }

    public function test_contact_honeypot_blocks_bot_silently(): void
    {
        $response = $this->postJson('/api/contact-messages', [
            'name' => 'Spam Bot',
            'email' => 'bot@spam.example',
            'message' => 'Buy cheap links now',
            'website' => 'https://spam.example',
        ]);

        $response->assertStatus(201);
        $this->assertEquals(0, Contact::count());
    }

    public function test_create_admin_artisan_command_creates_admin_and_audit_log(): void
    {
        $this->artisan('gsu:create-admin', [
            '--email' => 'pengurus@gsu.org',
            '--name' => 'Pengurus Utama',
            '--password' => 'SangatRahasia#2026!',
        ])->assertSuccessful();

        $user = User::where('email', 'pengurus@gsu.org')->first();
        $this->assertNotNull($user);
        $this->assertEquals('admin', $user->role);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.created',
            'auditable_type' => 'users',
            'auditable_id' => $user->id,
        ]);
    }

    public function test_soft_deletes_preserve_deleted_records_while_hiding_from_public(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $program = Program::create([
            'title' => 'Program Soft Delete',
            'slug' => 'program-soft-delete',
            'category' => 'Sosial',
            'description' => 'Harus tetap tersimpan secara fisik',
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/admin/programs/{$program->id}")
            ->assertStatus(200);

        $this->getJson('/api/programs/program-soft-delete')->assertStatus(404);
        $this->assertSoftDeleted('programs', ['id' => $program->id]);
        $this->assertNotNull(Program::withTrashed()->find($program->id));
    }

    public function test_deleting_user_preserves_audit_logs_with_null_user_id(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/donation-settings', [
                'title' => 'Donasi GSU',
                'bank_account_number' => '7777777777',
            ])
            ->assertStatus(200);

        $logId = AuditLog::latest('id')->firstOrFail()->id;

        $admin->delete();

        $preserved = AuditLog::find($logId);
        $this->assertNotNull($preserved);
        $this->assertNull($preserved->user_id);
        $this->assertEquals('7777777777', $preserved->new_values['bank_account_number'] ?? null);
    }

    public function test_destructive_db_commands_are_prohibited_when_enabled(): void
    {
        DB::prohibitDestructiveCommands(true);

        try {
            $exitCode = Artisan::call('db:wipe');
            $this->assertNotEquals(0, $exitCode);
        } finally {
            DB::prohibitDestructiveCommands(false);
        }
    }

    public function test_admin_can_create_and_update_program_without_donation_amounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $createResponse = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/programs', [
                'title' => 'Kelas Tahfidz Anak',
                'category' => 'Pendidikan',
                'short_description' => 'Pembinaan hafalan Al-Quran untuk anak sekitar yayasan.',
                'description' => 'Program pembinaan rutin setiap pekan.',
                'is_active' => true,
            ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('title', 'Kelas Tahfidz Anak')
            ->assertJsonPath('target_amount', 0)
            ->assertJsonPath('collected_amount', 0);

        $programId = $createResponse->json('id');

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/admin/programs/{$programId}", [
                'title' => 'Kelas Tahfidz Anak & Remaja',
                'description' => 'Deskripsi program diperbarui.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('title', 'Kelas Tahfidz Anak & Remaja');
    }

    public function test_singleton_not_null_fields_return_422_instead_of_500_and_upload_uses_relative_storage_url(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        // Mengirim title kosong pada donation-settings harus mengembalikan 422 Bahasa Indonesia, bukan 500 SQLSTATE[23502]
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/donation-settings', ['title' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);

        // Mengirim title/description kosong pada about harus mengembalikan 422, bukan 500
        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/about', ['title' => '', 'description' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'description']);

        // Upload lokal harus mengembalikan path relatif /storage/... (bebas mixed content http://)
        $img = UploadedFile::fake()->image('qris.png', 400, 400);
        $uploadRes = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/upload', ['image' => $img, 'folder' => 'qris'])
            ->assertStatus(201);

        $url = (string) $uploadRes->json('url');
        $this->assertStringStartsWith('/storage/qris/', $url);
        $this->assertStringNotContainsString('http://', $url);
    }
}
