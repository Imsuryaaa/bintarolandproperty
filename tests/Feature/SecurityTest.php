<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $username, string $role = 'admin'): Admin
    {
        return Admin::create([
            'name' => ucfirst($username), 'username' => $username,
            'password' => bcrypt('password-benar-123'), 'role' => $role, 'is_active' => true,
        ]);
    }

    public function test_login_is_locked_after_five_failed_attempts(): void
    {
        $this->makeAdmin('admin-uji');
        RateLimiter::clear('admin-login:admin-uji|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.post'), ['username' => 'admin-uji', 'password' => 'salah'])
                ->assertSessionHasErrors('password');
        }

        // Percobaan ke-6, bahkan dengan password benar, tetap ditolak sementara
        $this->post(route('admin.login.post'), ['username' => 'admin-uji', 'password' => 'password-benar-123'])
            ->assertSessionHasErrors('password');
        $this->assertFalse(session('admin_logged_in', false));
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('password'));
    }

    public function test_successful_login_clears_failed_attempts(): void
    {
        $this->makeAdmin('admin-uji');

        $this->post(route('admin.login.post'), ['username' => 'admin-uji', 'password' => 'salah']);
        $this->post(route('admin.login.post'), ['username' => 'admin-uji', 'password' => 'password-benar-123'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame(0, RateLimiter::attempts('admin-login:admin-uji|127.0.0.1'));
    }

    public function test_demoted_super_admin_loses_access_immediately(): void
    {
        $admin = $this->makeAdmin('mantan-super', 'admin');

        // Session lama masih menyimpan peran super-admin
        $this->withSession([
            'admin_logged_in' => true, 'admin_id' => $admin->id, 'admin_role' => 'super-admin',
        ])->get(route('admin.admins.index'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_json_ld_cannot_break_out_of_script_tag(): void
    {
        $parent = Category::create(['name' => 'Primary', 'slug' => 'primary', 'group_type' => 'primary']);
        $category = Category::create([
            'name' => 'Uji</script><script>alert(1)</script>',
            'slug' => 'uji-xss', 'group_type' => 'primary', 'parent_id' => $parent->id,
            'faqs' => [['question' => '</script><img src=x onerror=alert(1)>', 'answer' => 'x']],
        ]);

        $html = $this->get(route('category.show', $category))->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror', $html);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get(route('home'))
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->get(route('admin.login'))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_logout_invalidates_whole_session(): void
    {
        $admin = $this->makeAdmin('admin-uji');

        $this->withSession(['admin_logged_in' => true, 'admin_id' => $admin->id, 'lainnya' => 'x'])
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertNull(session('admin_id'));
        $this->assertNull(session('lainnya'));
    }
}
