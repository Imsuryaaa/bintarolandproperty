<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Article;
use App\Models\Category;
use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectPageAndArticleTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;
    private Category $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Admin Uji',
            'username' => 'admin-uji',
            'password' => bcrypt('rahasia-uji'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $parent = Category::create(['name' => 'Primary Bintaro Jaya', 'slug' => 'primary-bintaro-jaya', 'group_type' => 'primary']);
        $this->project = Category::create([
            'name' => 'Botanica Bellisa',
            'slug' => 'botanica-bellisa',
            'group_type' => 'primary',
            'parent_id' => $parent->id,
        ]);

        foreach ([[3_500_000_000, 'total'], [4_170_000_000, 'total'], [15_000_000, 'per_m2']] as $i => [$price, $type]) {
            $property = Property::create([
                'property_code' => "UJI{$i}",
                'property_type' => 'rumah',
                'listing_type' => 'dijual',
                'price_type' => $type,
                'title' => "Rumah Uji {$i}",
                'slug' => "rumah-uji-{$i}",
                'price' => $price,
                'description' => 'Deskripsi',
                'land_area' => 96 + $i * 16,
                'province' => 'Banten',
                'city' => 'Tangerang Selatan',
                'district' => 'Pondok Aren',
            ]);
            $property->categories()->attach($this->project);
        }
    }

    private function asAdmin(): self
    {
        return $this->withSession([
            'admin_logged_in' => true,
            'admin_id' => $this->admin->id,
            'admin_role' => 'admin',
        ]);
    }

    public function test_project_page_shows_price_from_ignoring_per_m2_prices(): void
    {
        $this->get(route('category.show', $this->project))
            ->assertOk()
            ->assertSee('Rp 3,5 M')
            ->assertSee('3 properti dijual di Botanica Bellisa, harga mulai Rp 3,5 M', false);
    }

    public function test_project_page_hides_empty_sections_and_shows_filled_ones(): void
    {
        $this->get(route('category.show', $this->project))
            ->assertDontSee('Tentang Botanica Bellisa')
            ->assertDontSee('FAQPage');

        $this->asAdmin()->put(route('admin.project-pages.update', $this->project), [
            'tagline' => 'Cluster dekat tol Parigi',
            'description' => "Paragraf pertama.\n\nParagraf kedua.",
            'access_points' => [['place' => 'Tol Parigi', 'time' => '5 menit'], ['place' => '', 'time' => '']],
            'facilities' => ['Keamanan 24 jam', ''],
            'faqs' => [['question' => 'Bisa KPR?', 'answer' => 'Bisa.']],
        ])->assertRedirect(route('admin.project-pages.edit', $this->project));

        $this->project->refresh();
        $this->assertCount(1, $this->project->access_points, 'Baris kosong harus dibuang');
        $this->assertSame(['Keamanan 24 jam'], $this->project->facilities);

        $this->get(route('category.show', $this->project))
            ->assertOk()
            ->assertSee('Cluster dekat tol Parigi')
            ->assertSee('Tentang Botanica Bellisa')
            ->assertSee('<p>Paragraf kedua.</p>', false)
            ->assertSee('Tol Parigi')
            ->assertSee('"@type":"FAQPage"', false);
    }

    public function test_admin_pages_require_login(): void
    {
        $this->get(route('admin.project-pages.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.articles.index'))->assertRedirect(route('admin.login'));
    }

    public function test_article_body_is_sanitized_and_linked_to_project(): void
    {
        $this->asAdmin()->post(route('admin.articles.store'), [
            'title' => 'Harga Rumah Botanica Bellisa 2026',
            'body' => '<div>Pembuka <strong>tebal</strong></div><h1>Bagian</h1>'
                . '<script>alert(1)</script><a href="javascript:alert(1)">x</a>'
                . '<p onclick="x()">Teks</p>',
            'status' => 'published',
            'categories' => [$this->project->id],
        ])->assertRedirect();

        $article = Article::firstOrFail();

        $this->assertSame('harga-rumah-botanica-bellisa-2026', $article->slug);
        $this->assertNotNull($article->published_at);
        $this->assertSame($this->admin->id, $article->admin_id);
        $this->assertStringContainsString('<p>Pembuka <strong>tebal</strong></p>', $article->body);
        $this->assertStringContainsString('<h2>Bagian</h2>', $article->body);
        $this->assertStringNotContainsString('script', $article->body);
        $this->assertStringNotContainsString('javascript:', $article->body);
        $this->assertStringNotContainsString('onclick', $article->body);

        $this->get(route('articles.show', $article))
            ->assertOk()
            ->assertSee('Proyek yang dibahas')
            ->assertSee('Mulai Rp 3,5 M');

        $this->get(route('category.show', $this->project))
            ->assertSee('Artikel tentang Botanica Bellisa')
            ->assertSee($article->title);

        $this->get(route('sitemap'))->assertSee(route('articles.show', $article));
    }

    public function test_draft_and_scheduled_articles_are_not_public(): void
    {
        $draft = Article::create(['title' => 'Draf', 'slug' => 'draf', 'body' => '<p>a</p>', 'status' => 'draft']);
        $scheduled = Article::create([
            'title' => 'Terjadwal', 'slug' => 'terjadwal', 'body' => '<p>a</p>',
            'status' => 'published', 'published_at' => now()->addDay(),
        ]);

        $this->get(route('articles.show', $draft))->assertNotFound();
        $this->get(route('articles.show', $scheduled))->assertNotFound();
        $this->get(route('articles.index'))->assertDontSee('Terjadwal');
    }

    public function test_empty_article_body_is_rejected(): void
    {
        $this->asAdmin()->post(route('admin.articles.store'), [
            'title' => 'Kosong',
            'body' => '<div><br></div>',
            'status' => 'draft',
        ])->assertSessionHasErrors('body');

        $this->assertSame(0, Article::count());
    }

    public function test_wa_links_carry_lead_source_for_tracking(): void
    {
        $this->get(route('home'))->assertSee('data-lead-source="beranda_hero"', false);
        $this->get(route('property.show', Property::first()))
            ->assertSee('data-lead-source="detail_sidebar"', false)
            ->assertSee('href="tel:+', false);
    }
}
