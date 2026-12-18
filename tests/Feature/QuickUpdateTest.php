<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Perbaikan cepat dari daftar properti admin (PATCH, respons JSON, tanpa reload).
 */
class QuickUpdateTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;
    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Admin Uji', 'username' => 'admin-uji', 'password' => bcrypt('x'),
            'role' => 'admin', 'is_active' => true,
        ]);
        $category = Category::create(['name' => 'Sektor 9', 'slug' => 'sektor-9', 'group_type' => 'secondary']);

        // Kasus nyata: harga 3,5 Miliar tercatat 3.500.000 (kurang tiga nol)
        $this->property = Property::create([
            'property_code' => 'UJI1', 'property_type' => 'rumah', 'listing_type' => 'dijual',
            'price_type' => 'total', 'property_condition' => 'second',
            'title' => 'Rumah Dijual di Sektor 9', 'slug' => Str::slug('Rumah Dijual di Sektor 9'),
            'price' => 3_500_000, 'description' => 'Deskripsi',
            'province' => 'Banten', 'city' => 'Tangerang Selatan', 'district' => 'Pondok Aren',
        ]);
        $this->property->categories()->attach($category);
        $this->property->photos()->create(['file_path' => 'UJI1/foto.webp', 'sort_order' => 0]);
    }

    private function quick(array $data)
    {
        return $this->withSession(['admin_logged_in' => true, 'admin_id' => $this->admin->id])
            ->patchJson(route('admin.properties.quick-update', $this->property), array_merge([
                'title' => $this->property->title,
                'listing_type' => 'dijual',
                'price_value' => '3,5',
                'price_unit' => 'Miliar',
            ], $data));
    }

    public function test_fixing_typo_price_resolves_issue_and_returns_updated_row(): void
    {
        $this->assertNotEmpty($this->property->fresh()->load('photos')->dataIssues());

        $response = $this->quick([])->assertOk()
            ->assertJsonPath('resolved', true)
            ->assertJsonPath('stats.cek', 0)
            ->assertJsonPath('stats.total', 1);

        $this->assertStringContainsString('data-code="UJI1"', $response->json('row'));
        $this->assertStringContainsString('Rp 3,5 M', $response->json('row'));

        $property = $this->property->fresh();
        $this->assertEquals(3_500_000_000, (float) $property->price);
        // Harga naik (koreksi salah ketik): tidak dicatat sebagai turun harga
        $this->assertNull($property->price_dropped_at);
    }

    public function test_lowering_price_with_confirmation_records_price_drop(): void
    {
        $this->property->update(['price' => 4_000_000_000]);

        $this->quick(['price_value' => '3,6', 'mark_price_drop' => 1])
            ->assertOk()
            ->assertJsonPath('stats.turun', 1);

        $this->assertEquals(4_000_000_000, (float) $this->property->fresh()->previous_price);
    }

    public function test_switching_to_rent_and_renaming_updates_slug(): void
    {
        $this->quick([
            'title' => 'Rumah Disewakan di Sektor 9',
            'listing_type' => 'disewa',
            'rent_period' => 'tahun',
            'price_value' => '80',
            'price_unit' => 'Juta',
        ])->assertOk()->assertJsonPath('resolved', true);

        $property = $this->property->fresh();
        $this->assertSame('disewa', $property->listing_type);
        $this->assertSame('tahun', $property->rent_period);
        $this->assertSame('rumah-disewakan-di-sektor-9', $property->slug);
    }

    public function test_invalid_input_returns_validation_errors(): void
    {
        $this->quick(['title' => '', 'price_value' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'price']);
    }

    public function test_requires_admin_login(): void
    {
        $this->patchJson(route('admin.properties.quick-update', $this->property), [])
            ->assertRedirect(route('admin.login'));
    }
}
