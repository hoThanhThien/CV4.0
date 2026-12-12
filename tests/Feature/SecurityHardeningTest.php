<?php

namespace Tests\Feature;

use App\Models\AiProvider;
use App\Models\BlogPost;
use App\Models\Certificate;
use App\Models\Experience;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\OpenAIProvider;
use App\Support\HtmlSanitizer;
use App\Support\UrlGuard;
use Database\Seeders\CertificateSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_cron_endpoint_rejects_missing_or_invalid_token_when_secret_configured()
    {
        config(['services.cron.secret' => 'super-secret-cron-token']);

        $this->get('/cron/schedule-run')->assertStatus(403);
        $this->get('/cron/schedule-run?token=wrong-token')->assertStatus(403);
        $this->withHeaders(['X-Cron-Token' => 'wrong-token'])
             ->get('/cron/schedule-run')
             ->assertStatus(403);
    }

    public function test_cron_endpoint_rejects_query_string_token_and_accepts_only_header_token()
    {
        config(['services.cron.secret' => 'super-secret-cron-token']);

        // Query-string tokens must be strictly rejected (SEC-07)
        $this->get('/cron/schedule-run?token=super-secret-cron-token')
             ->assertStatus(403);

        // Non-admin logged-in user cannot bypass CRON token
        $regularUser = User::factory()->create();
        $this->actingAs($regularUser)
             ->get('/cron/schedule-run')
             ->assertStatus(403);

        // Valid X-Cron-Token header is accepted
        $this->withHeaders(['X-Cron-Token' => 'super-secret-cron-token'])
             ->get('/cron/schedule-run')
             ->assertStatus(200)
             ->assertJsonPath('status', 'ok');
    }

    public function test_setup_endpoints_are_removed_from_public_get_and_require_admin_post_with_opt_in()
    {
        $previousEnv = $this->app['env'];
        $this->app['env'] = 'production';
        config(['services.ops.allow_web_setup' => false]);

        try {
            // Legacy public GET setup routes must not exist (SEC-01)
            $this->get('/setup-migrate')->assertStatus(404);
            $this->get('/setup-db')->assertStatus(404);
            $this->get('/setup-storage')->assertStatus(404);

            // Missing CSRF token on POST in production must be blocked with 419
            $this->post('/admin/ops/migrate')->assertStatus(419);

            // Guest with valid CSRF token cannot call internal admin POST setup routes
            $csrf = ['_token' => 'sec-test-csrf-token'];
            $this->withSession($csrf)->post('/admin/ops/migrate', $csrf)->assertRedirect('/admin/login');
            $this->withSession($csrf)->post('/admin/ops/storage-link', $csrf)->assertRedirect('/admin/login');

            // Regular user gets 403 on internal admin POST setup routes
            $regularUser = User::factory()->create();
            $this->actingAs($regularUser)->withSession($csrf)->post('/admin/ops/migrate', $csrf)->assertStatus(403);
            $this->actingAs($regularUser)->withSession($csrf)->post('/admin/ops/storage-link', $csrf)->assertStatus(403);

            // Admin in production gets 404 while OPS_ALLOW_WEB_SETUP=false (CLI deploy preferred)
            $admin = User::factory()->admin()->create();
            $this->actingAs($admin)->withSession($csrf)->post('/admin/ops/migrate', $csrf)->assertStatus(404);

            // GET method is never allowed on state-changing admin ops endpoint
            $this->actingAs($admin)->get('/admin/ops/migrate')->assertStatus(405);

            // Explicit opt-in + Admin POST + CSRF works cleanly
            config(['services.ops.allow_web_setup' => true]);
            $this->actingAs($admin)
                 ->withSession($csrf)
                 ->post('/admin/ops/migrate', $csrf)
                 ->assertStatus(200)
                 ->assertJsonPath('status', 'ok');
        } finally {
            config(['services.ops.allow_web_setup' => false]);
            $this->app['env'] = $previousEnv;
        }
    }

    public function test_rbac_enforces_guest_user_and_admin_roles_on_web_and_api()
    {
        // Mass assignment must NOT escalate role to admin
        $massAssigned = User::create([
            'name' => 'Attacker',
            'email' => 'attacker@test.local',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'admin',
        ]);
        $this->assertFalse($massAssigned->isAdmin());
        $this->assertSame(User::ROLE_USER, $massAssigned->fresh()->role);

        $regularUser = User::factory()->create(['password' => Hash::make('UserPass123!')]);
        $admin = User::factory()->admin()->create(['password' => Hash::make('AdminPass123!')]);

        // 1. Guest accessing /admin -> redirect to login
        $this->get('/admin')->assertRedirect('/admin/login');

        // 2. Regular user accessing /admin -> 403 Forbidden
        $this->actingAs($regularUser)->get('/admin')->assertStatus(403);
        $this->actingAs($regularUser)->get('/admin/projects')->assertStatus(403);

        // Regular user cannot sign into /admin/login
        auth()->logout();
        $this->post('/admin/login', [
            'email' => $regularUser->email,
            'password' => 'UserPass123!',
        ])->assertStatus(403);

        // 3. Admin accessing /admin -> 200 OK
        $this->actingAs($admin)->get('/admin')->assertStatus(200);

        // 4. API RBAC: Regular user Sanctum token gets 403 on write endpoints & cannot see drafts
        auth()->logout();
        $draft = BlogPost::create([
            'title' => 'Internal Draft Post',
            'slug' => 'internal-draft-post',
            'content' => '<p>Draft secret</p>',
            'published' => false,
            'status' => BlogPost::STATUS_DRAFT,
        ]);

        $userToken = $regularUser->createToken('user-token')->plainTextToken;
        $userHeaders = ['Authorization' => 'Bearer ' . $userToken];

        $this->postJson('/api/v1/projects', [
            'title' => 'Unauthorized Project',
            'description' => 'Should be blocked by RBAC',
        ], $userHeaders)->assertStatus(403);

        $this->getJson('/api/v1/blog/' . $draft->slug, $userHeaders)->assertStatus(404);

        // Admin Sanctum token succeeds on write endpoints & can inspect draft
        $this->app['auth']->forgetGuards();
        $adminToken = $admin->createToken('admin-token')->plainTextToken;
        $adminHeaders = ['Authorization' => 'Bearer ' . $adminToken];

        $this->postJson('/api/v1/projects', [
            'title' => 'Authorized Admin Project',
            'description' => 'Allowed for admin role',
        ], $adminHeaders)->assertStatus(201);

        $this->getJson('/api/v1/blog/' . $draft->slug, $adminHeaders)->assertStatus(200);
    }

    public function test_private_certificate_storage_blocks_guests_and_regular_users_and_validates_uploads()
    {
        Storage::fake('public');
        Storage::fake('private');

        $admin = User::factory()->admin()->create();
        $regularUser = User::factory()->create();

        // 1. Invalid file format rejected (PHP / SVG)
        $badPhp = UploadedFile::fake()->create('evil.php', 10, 'application/x-httpd-php');
        $this->actingAs($admin)->post('/admin/certificates', [
            'title' => 'Malicious PHP Upload',
            'category' => 'personal',
            'visibility' => 'private',
            'file' => $badPhp,
        ])->assertSessionHasErrors('file');

        // 2. Oversized file (> 25600 KB) rejected
        $oversizedPdf = UploadedFile::fake()->create('huge.pdf', 30000, 'application/pdf');
        $this->actingAs($admin)->post('/admin/certificates', [
            'title' => 'Oversized PDF',
            'category' => 'transcript',
            'visibility' => 'private',
            'file' => $oversizedPdf,
        ])->assertSessionHasErrors('file');

        // 3. Valid private transcript stored strictly on `private` disk (not public)
        $validPdf = UploadedFile::fake()->createWithContent('transcript.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
        $this->actingAs($admin)->post('/admin/certificates', [
            'title' => 'Private University Transcript',
            'category' => 'transcript',
            'visibility' => 'private',
            'file' => $validPdf,
        ])->assertRedirect(route('admin.certificates.index'));

        $cert = Certificate::where('title', 'Private University Transcript')->firstOrFail();
        $this->assertTrue($cert->isPrivate());
        $this->assertSame('private', $cert->storage_disk);
        Storage::disk('private')->assertExists($cert->file_path);
        Storage::disk('public')->assertMissing($cert->file_path);

        // Private document must NOT appear on public /certificates page or public /storage/ URL
        $this->get('/certificates')->assertStatus(200)->assertDontSee('Private University Transcript');
        $this->get('/storage/' . $cert->file_path)->assertStatus(404);

        // 4. Guest accessing private download -> redirected to login
        auth()->logout();
        $downloadUrl = route('admin.certificates.download', $cert->id);
        $this->get($downloadUrl)->assertRedirect('/admin/login');

        // 5. Regular user accessing private download -> 403 Forbidden
        $this->actingAs($regularUser)->get($downloadUrl)->assertStatus(403);

        // 6. Admin accessing private download -> 200 OK with strict private no-store headers
        $adminResp = $this->actingAs($admin)->get($downloadUrl);
        $adminResp->assertStatus(200)
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $cacheControl = strtolower((string) $adminResp->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringNotContainsString('public', $cacheControl);
    }

    public function test_seeders_are_idempotent_and_never_delete_existing_cms_data()
    {
        $customProject = Project::create([
            'title' => 'Custom Production Client Portal',
            'description' => 'Must never be truncated by DatabaseSeeder.',
            'featured' => true,
        ]);
        $customSkill = Skill::create([
            'name' => 'Rust Systems',
            'category' => 'Languages',
            'level' => 85,
            'order' => 99,
        ]);
        $customExp = Experience::create([
            'company' => 'Custom Enterprise Ltd',
            'position' => 'Senior Engineer',
            'description' => 'Existing CMS experience.',
            'start_date' => '2025-01-01',
            'order' => 99,
        ]);
        $customCert = Certificate::create([
            'title' => 'Custom Uploaded Certificate 2026',
            'category' => 'certificate',
            'file_path' => 'certificates/custom.pdf',
            'file_type' => 'pdf',
        ]);

        // Run DatabaseSeeder + CertificateSeeder twice
        (new DatabaseSeeder())->run();
        $countProjectsFirst = Project::count();
        $countSkillsFirst = Skill::count();
        $countCertsFirst = Certificate::count();

        (new DatabaseSeeder())->run();
        (new CertificateSeeder())->run();

        // Custom records must still exist untouched
        $this->assertDatabaseHas('projects', ['id' => $customProject->id, 'title' => 'Custom Production Client Portal']);
        $this->assertDatabaseHas('skills', ['id' => $customSkill->id, 'name' => 'Rust Systems']);
        $this->assertDatabaseHas('experiences', ['id' => $customExp->id, 'company' => 'Custom Enterprise Ltd']);
        $this->assertDatabaseHas('certificates', ['id' => $customCert->id, 'title' => 'Custom Uploaded Certificate 2026']);

        // Repeated runs must not create duplicate records
        $this->assertSame($countProjectsFirst, Project::count());
        $this->assertSame($countSkillsFirst, Skill::count());
        $this->assertSame($countCertsFirst, Certificate::count());
    }

    public function test_ops_controller_exception_does_not_leak_internal_details_in_production()
    {
        $previousEnv = $this->app['env'];
        $previousDebug = config('app.debug');
        $this->app['env'] = 'production';
        config([
            'app.debug' => false,
            'services.ops.allow_web_setup' => true,
        ]);

        try {
            $admin = User::factory()->admin()->create();

            Artisan::shouldReceive('call')
                ->once()
                ->with('migrate', ['--force' => true])
                ->andThrow(new \RuntimeException('SQLSTATE[HY000]: mysql://root:TopSecretDbPass99@10.0.0.5/prod_db failed at /home/secret/app.php'));

            $csrf = ['_token' => 'ops-ex-csrf-token'];
            $resp = $this->actingAs($admin)
                ->withSession($csrf)
                ->withHeaders(['X-CSRF-TOKEN' => $csrf['_token']])
                ->postJson('/admin/ops/migrate');
            $resp->assertStatus(500)
                ->assertJsonPath('status', 'error')
                ->assertJsonPath('message', 'Migration failed.');

            $rawBody = (string) $resp->getContent();
            $this->assertStringNotContainsString('TopSecretDbPass99', $rawBody);
            $this->assertStringNotContainsString('SQLSTATE', $rawBody);
            $this->assertStringNotContainsString('/home/secret', $rawBody);
        } finally {
            config([
                'app.debug' => $previousDebug,
                'services.ops.allow_web_setup' => false,
            ]);
            $this->app['env'] = $previousEnv;
        }
    }

    public function test_rate_limiters_are_registered_and_enforce_limits_outside_testing()
    {
        $this->assertNotNull(RateLimiter::limiter('auth-strict'));
        $this->assertNotNull(RateLimiter::limiter('contact-form'));

        $previousEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $loginIp = ['REMOTE_ADDR' => '198.51.100.11'];
            for ($i = 0; $i < 6; $i++) {
                $this->withServerVariables($loginIp)
                     ->postJson('/api/v1/auth/login', [
                         'email' => 'nobody@test.local',
                         'password' => 'wrong-pass',
                     ])
                     ->assertStatus(401);
            }

            $this->withServerVariables($loginIp)
                 ->postJson('/api/v1/auth/login', [
                     'email' => 'nobody@test.local',
                     'password' => 'wrong-pass',
                 ])
                 ->assertStatus(429);

            $contactIp = ['REMOTE_ADDR' => '198.51.100.22'];
            for ($i = 0; $i < 5; $i++) {
                $this->withServerVariables($contactIp)
                     ->postJson('/api/v1/contact', [
                         'name' => 'Tester',
                         'email' => 'tester@test.local',
                         'subject' => 'Subject ' . $i,
                         'message' => 'Hello, testing contact form throttle threshold safely.',
                     ])
                     ->assertStatus(201);
            }

            $this->withServerVariables($contactIp)
                 ->postJson('/api/v1/contact', [
                     'name' => 'Tester',
                     'email' => 'tester@test.local',
                     'subject' => 'Subject Over Limit',
                     'message' => 'Hello, testing contact form throttle threshold safely.',
                 ])
                 ->assertStatus(429);
        } finally {
            $this->app['env'] = $previousEnv;
        }
    }

    public function test_cron_endpoint_blocks_anonymous_requests_in_production_when_secret_is_empty()
    {
        config(['services.cron.secret' => '']);
        $previousEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->get('/cron/schedule-run')->assertStatus(403);
        } finally {
            $this->app['env'] = $previousEnv;
        }
    }

    public function test_serve_storage_blocks_traversal_dotfiles_and_php_and_sandboxes_svg()
    {
        $testDir = storage_path('app/public/__sec_test');
        if (!is_dir($testDir)) {
            mkdir($testDir, 0755, true);
        }

        $svgPath = $testDir . DIRECTORY_SEPARATOR . 'sample.svg';
        $phpPath = $testDir . DIRECTORY_SEPARATOR . 'shell.php';
        $dotPath = $testDir . DIRECTORY_SEPARATOR . '.hidden';

        file_put_contents($svgPath, '<svg xmlns="http://www.w3.org/2000/svg"><rect width="10" height="10"/></svg>');
        file_put_contents($phpPath, '<?php echo 1;');
        file_put_contents($dotPath, 'SECRET=1');

        try {
            $this->get('/storage/__sec_test/sample.svg')
                ->assertStatus(200)
                ->assertHeader('Content-Security-Policy', 'sandbox')
                ->assertHeader('X-Content-Type-Options', 'nosniff');

            $this->get('/storage/__sec_test/shell.php')->assertStatus(404);
            $this->get('/storage/__sec_test/.hidden')->assertStatus(404);
            $this->get('/storage/__sec_test/../../.env')->assertStatus(404);
            $this->get('/storage/%2e%2e/%2e%2e/.env')->assertStatus(404);
        } finally {
            @unlink($svgPath);
            @unlink($phpPath);
            @unlink($dotPath);
            @rmdir($testDir);
        }
    }

    public function test_html_sanitizer_strips_xss_vectors_and_preserves_safe_markup()
    {
        $dirty = '<h2>Title</h2>'
            . '<p>Hello <strong>World</strong></p>'
            . '<script>alert("xss")</script>'
            . '<iframe src="javascript:alert(1)"></iframe>'
            . '<svg onload="alert(1)"><circle r="5"/></svg>'
            . '<img src="/images/ok.webp" onerror="alert(1)" alt="ok">'
            . '<img src="data:image/svg+xml;base64,PHN2Zz4=" alt="bad">'
            . '<a href="&#106;avascript:alert(1)" target="_blank">Bad Link</a>'
            . '<a href="https://hothanhthien.io.vn" target="_blank">Safe Link</a>'
            . '<pre><code>echo "hi";</code></pre>';

        $clean = HtmlSanitizer::clean($dirty);

        $this->assertStringContainsString('<h2>Title</h2>', $clean);
        $this->assertStringContainsString('<strong>World</strong>', $clean);
        $this->assertStringContainsString('echo "hi";', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringContainsString('href="https://hothanhthien.io.vn"', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringNotContainsString('<svg', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', strtolower($clean));
        $this->assertStringNotContainsString('image/svg+xml', strtolower($clean));

        // Rendered blog page must sanitize unsafe stored HTML
        $post = BlogPost::create([
            'title' => 'XSS Hardened Post',
            'slug' => 'xss-hardened-post',
            'content' => '<p>Safe intro</p><script>window.__pwned=1;</script><img src="/img.webp" onerror="alert(9)">',
            'published' => true,
            'status' => BlogPost::STATUS_PUBLISHED,
            'published_at' => now()->subMinute(),
        ]);

        $resp = $this->get('/blog/' . $post->slug);
        $resp->assertStatus(200);
        $resp->assertSee('Safe intro');
        $resp->assertDontSee('window.__pwned', false);
        $resp->assertDontSee('onerror="alert(9)"', false);
    }

    public function test_url_guard_blocks_ssrf_targets_and_allows_valid_public_urls()
    {
        $blocked = [
            'http://127.0.0.1/v1',
            'http://localhost:8080/v1',
            'http://169.254.169.254/latest/meta-data/',
            'http://10.0.0.1/v1',
            'http://172.16.0.5/v1',
            'http://192.168.1.1/v1',
            'http://[::1]/v1',
            'http://[::ffff:127.0.0.1]/v1',
            'http://[64:ff9b::127.0.0.1]/v1',
            'http://[2002:7f00:0001::1]/v1',
            'http://[2001:db8::1]/v1',
            'http://2130706433/v1',
            'file:///etc/passwd',
            'https://api.openai.com@127.0.0.1/v1',
            'https://api.openai.com:6379/v1',
            'https://metadata.google.internal/computeMetadata/v1',
        ];

        foreach ($blocked as $badUrl) {
            $this->assertFalse(UrlGuard::isSafeExternalUrl($badUrl), "Expected blocked SSRF URL: {$badUrl}");
        }

        // Simulate DNS rebinding resolving an external hostname to RFC1918
        $this->assertFalse(UrlGuard::isSafeExternalUrl(
            'https://rebind.attacker.example/v1',
            true,
            fn () => ['10.0.0.12']
        ));

        $this->assertTrue(UrlGuard::isSafeExternalUrl('https://api.openai.com/v1', true, fn () => ['104.18.7.192']));
        $this->assertTrue(UrlGuard::isSafeExternalUrl('https://generativelanguage.googleapis.com/v1beta', true, fn () => ['142.250.190.10']));

        // Safe HTTP options disable redirects and pin verified public IP against DNS rebinding
        $opts = UrlGuard::safeHttpOptions('https://api.openai.com/v1', true, fn () => ['104.18.7.192']);
        $this->assertFalse($opts['allow_redirects']);
        if (defined('CURLOPT_RESOLVE')) {
            $this->assertSame(['api.openai.com:443:104.18.7.192'], $opts['curl'][CURLOPT_RESOLVE]);
        }
    }

    public function test_admin_provider_and_ai_adapters_block_ssrf_urls_and_uploads_reject_svg()
    {
        Http::fake();

        $admin = User::create([
            'name' => 'Security Admin',
            'email' => 'sec-admin@test.local',
            'password' => Hash::make('StrongPass123!'),
        ]);
        $admin->forceFill(['role' => User::ROLE_ADMIN])->save();

        // Controller rejects private/loopback AI provider URLs
        $this->actingAs($admin)
            ->post('/admin/ai/providers', [
                'name' => 'SSRF Probe',
                'provider_type' => 'custom',
                'api_key' => 'sk-test-1234567890',
                'model' => 'gpt-4o-mini',
                'base_url' => 'http://127.0.0.1:8080/v1',
                'temperature' => 0.7,
                'max_tokens' => 2000,
                'timeout' => 30,
            ])
            ->assertSessionHasErrors('base_url');

        $this->actingAs($admin)
            ->postJson('/admin/ai/providers/fetch-models', [
                'provider_type' => 'openai',
                'api_key' => 'sk-test-1234567890',
                'base_url' => 'http://169.254.169.254/latest',
            ])
            ->assertStatus(422);

        // Provider services fail closed without sending HTTP traffic
        $badOpenAi = AiProvider::create([
            'name' => 'Unsafe OpenAI',
            'provider_type' => 'openai',
            'api_key' => 'sk-test-1234567890',
            'model' => 'gpt-4o-mini',
            'base_url' => 'http://169.254.169.254/v1',
        ]);
        $resOpenAi = (new OpenAIProvider())->testConnection($badOpenAi);
        $this->assertFalse($resOpenAi['success']);
        $this->assertEquals('UNSAFE_BASE_URL', $resOpenAi['code']);

        $badGemini = AiProvider::create([
            'name' => 'Unsafe Gemini',
            'provider_type' => 'gemini',
            'api_key' => 'AIzaSyFakeKeyForSsrfTest',
            'model' => 'gemini-2.5-flash',
            'base_url' => 'http://10.0.0.8/v1beta',
        ]);
        $resGemini = (new GeminiProvider())->testConnection($badGemini);
        $this->assertFalse($resGemini['success']);
        $this->assertEquals('UNSAFE_BASE_URL', $resGemini['code']);

        Http::assertNothingSent();

        // Admin upload endpoints reject SVG uploads
        $fakeSvg = UploadedFile::fake()->create('payload.svg', 2, 'image/svg+xml');
        $this->actingAs($admin)
            ->post('/admin/blog', [
                'title' => 'SVG Upload Test',
                'content' => '<p>Body</p>',
                'image' => $fakeSvg,
            ])
            ->assertSessionHasErrors('image');

        $this->actingAs($admin)
            ->post('/admin/projects', [
                'title' => 'SVG Project Test',
                'description' => 'Project description',
                'image' => $fakeSvg,
            ])
            ->assertSessionHasErrors('image');
    }

    public function test_api_blog_endpoint_hides_future_scheduled_posts_from_guests_and_clamps_per_page()
    {
        BlogPost::create([
            'title' => 'API Published Post',
            'slug' => 'api-published-post',
            'content' => '<p>Public</p>',
            'published' => true,
            'status' => BlogPost::STATUS_PUBLISHED,
            'published_at' => now()->subHour(),
        ]);

        // Simulate inconsistent flag where published=true but status is scheduled in future
        $future = BlogPost::create([
            'title' => 'API Future Scheduled Post',
            'slug' => 'api-future-scheduled-post',
            'content' => '<p>Hidden</p>',
            'published' => true,
            'status' => BlogPost::STATUS_SCHEDULED,
            'published_at' => now()->addDay(),
            'scheduled_at' => now()->addDay(),
        ]);

        $this->getJson('/api/v1/blog/' . $future->slug)->assertStatus(404);
        $this->getJson('/api/v1/blog/' . $future->id)->assertStatus(404);

        $listResp = $this->getJson('/api/v1/blog?per_page=9999');
        $listResp->assertStatus(200)
            ->assertJsonPath('pagination.per_page', 50);
    }
}
