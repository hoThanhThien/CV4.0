<?php

namespace Tests\Feature;

use App\Models\AiProvider;
use App\Models\BlogPost;
use App\Models\User;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\OpenAIProvider;
use App\Support\HtmlSanitizer;
use App\Support\UrlGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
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

    public function test_cron_endpoint_accepts_valid_query_or_header_token()
    {
        config(['services.cron.secret' => 'super-secret-cron-token']);

        $this->get('/cron/schedule-run?token=super-secret-cron-token')
             ->assertStatus(200)
             ->assertJsonPath('status', 'ok');

        $this->withHeaders(['X-Cron-Token' => 'super-secret-cron-token'])
             ->get('/cron/schedule-run')
             ->assertStatus(200)
             ->assertJsonPath('status', 'ok');
    }

    public function test_setup_endpoints_block_anonymous_requests_in_production()
    {
        config(['services.cron.secret' => 'setup-secret-123']);
        $previousEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->get('/setup-migrate')->assertStatus(403);
            $this->get('/setup-db')->assertStatus(403);
            $this->get('/setup-storage')->assertStatus(403);
            $this->get('/setup-migrate?token=invalid-token')->assertStatus(403);

            $this->withHeaders(['X-Cron-Token' => 'setup-secret-123'])
                 ->get('/setup-migrate')
                 ->assertStatus(200)
                 ->assertJsonPath('status', 'ok');

            $admin = User::create([
                'name' => 'Admin User',
                'email' => 'ops-admin@test.local',
                'password' => Hash::make('StrongPass123!'),
            ]);

            $this->actingAs($admin)
                 ->get('/setup-migrate')
                 ->assertStatus(200)
                 ->assertJsonPath('status', 'ok');
        } finally {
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
    }

    public function test_admin_provider_and_ai_adapters_block_ssrf_urls_and_uploads_reject_svg()
    {
        Http::fake();

        $admin = User::create([
            'name' => 'Security Admin',
            'email' => 'sec-admin@test.local',
            'password' => Hash::make('StrongPass123!'),
        ]);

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
