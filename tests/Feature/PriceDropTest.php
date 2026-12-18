<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceDropTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;
    private Category $category;
    private Property $property;
    private Property $newerProperty;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Admin Uji', 'username' => 'admin-uji', 'password' => bcrypt('x'),
            'role' => 'admin', 'is_active' => true,
        ]);

        $this->category = Category::create(['name' => 'Sektor 9', 'slug' => 'sektor-9', 'group_type' => 'secondary']);

        $this->property = $this->makeProperty('UJI1', 'Rumah Lama Sektor 9', 4_000_000_000, now()->subMonths(3));
        $this->newerProperty = $this->makeProperty('UJI2', 'Rumah Baru Dipasang', 3_000_000_000, now()->subDay());
    }

    private function makeProperty(string $code, string $title, int $price, $createdAt): Property
    {
        $property = Property::create([
            'property_code' => $code, 'property_type' => 'rumah', 'listing_type' => 'dijual',
            'price_type' => 'total', 'property_condition' => 'second', 'title' => $title,
            'slug' => \Illuminate\Support\Str::slug($title), 'price' => $price, 'description' => 'Deskripsi',
            'province' => 'Banten', 'city' => 'Tangerang Selatan', 'district' => 'Pondok Aren',
        ]);
        $property->forceFill(['created_at' => $createdAt])->save();
        $property->categories()->attach($this->category);

        return $property->fresh();
    }

    /** Kirim form edit admin dengan harga baru (dalam miliar). */
    private function updatePrice(string $priceValue, array $extra = [])
    {
        return $this->withSession(['admin_logged_in' => true, 'admin_id' => $this->admin->id])
            ->put(route('admin.properties.update', $this->property), array_merge([
                'property_code' => $this->property->property_code,
                'property_type' => 'rumah',
                'listing_type' => 'dijual',
                'price_type' => 'total',
                'property_condition' => 'second',
                'title' => $this->property->title,
                'description' => 'Deskripsi',
                'price_value' => $priceValue,
                'price_unit' => 'Miliar',
                'province' => 'Banten',
                'city' => 'Tangerang Selatan',
                'district' => 'Pondok Aren',
                'category_id' => $this->category->id,
            ], $extra));
    }

    public function test_lowering_price_with_confirmation_records_drop_and_bumps_listing(): void
    {
        $this->updatePrice('3,6', ['mark_price_drop' => 1])->assertRedirect(route('admin.properties.index'));

        $this->property->refresh();
        $this->assertEquals(4_000_000_000, (float) $this->property->previous_price);
        $this->assertNotNull($this->property->price_dropped_at);
        $this->assertTrue($this->property->has_recent_price_drop);
        $this->assertSame(10, $this->property->price_drop_percent);

        // Muncul di bagian "Baru Turun Harga" di beranda, dengan label & harga lama dicoret
        $this->get(route('home'))
            ->assertSee('Baru Turun Harga')
            ->assertSee('Turun 10%')
            ->assertSee('Rp 4.000.000.000');

        // Naik ke urutan teratas di daftar properti, di atas listing yang dipasang kemarin
        $this->get(route('properties.all'))
            ->assertSeeInOrder(['Rumah Lama Sektor 9', 'Rumah Baru Dipasang']);

        // Halaman detail menampilkan keterangan turun harga
        $this->get(route('property.show', $this->property))
            ->assertSee('Turun harga 10%');
    }

    public function test_typo_correction_without_confirmation_is_not_a_price_drop(): void
    {
        $this->updatePrice('0,4'); // tanpa mark_price_drop

        $this->property->refresh();
        $this->assertEquals(400_000_000, (float) $this->property->price);
        $this->assertNull($this->property->price_dropped_at);
        $this->get(route('home'))->assertDontSee('Baru Turun Harga');
    }

    public function test_price_drop_expires_after_configured_days(): void
    {
        $this->updatePrice('3,6', ['mark_price_drop' => 1]);

        $this->travel(Property::PRICE_DROP_DAYS + 1)->days();

        $this->assertFalse($this->property->fresh()->has_recent_price_drop);
        $this->get(route('home'))->assertDontSee('Baru Turun Harga');
        $this->get(route('property.show', $this->property))->assertDontSee('Turun harga');
    }

    public function test_second_drop_within_window_keeps_original_price(): void
    {
        $this->updatePrice('3,8', ['mark_price_drop' => 1]);
        $this->property->refresh();
        $this->updatePrice('3,6', ['mark_price_drop' => 1]);

        $this->property->refresh();
        $this->assertEquals(4_000_000_000, (float) $this->property->previous_price);
        $this->assertSame(10, $this->property->price_drop_percent);
    }

    public function test_raising_price_or_stopping_label_clears_drop(): void
    {
        $this->updatePrice('3,6', ['mark_price_drop' => 1]);
        $this->property->refresh();
        $this->updatePrice('3,9');

        $this->assertNull($this->property->fresh()->price_dropped_at);

        $this->updatePrice('3,5', ['mark_price_drop' => 1]);
        $this->property->refresh();
        $this->updatePrice('3,5', ['clear_price_drop' => 1]);

        $this->assertNull($this->property->fresh()->price_dropped_at);
    }

    public function test_admin_list_shows_price_drop_and_flags_suspicious_listings(): void
    {
        $this->updatePrice('3,6', ['mark_price_drop' => 1]);
        $this->makeProperty('UJI3', 'Disewakan Rumah Salah Tipe', 70_000_000, now());

        $this->withSession(['admin_logged_in' => true, 'admin_id' => $this->admin->id])
            ->get(route('admin.properties.index'))
            ->assertOk()
            // Properti uji tidak punya foto, jadi ketiganya juga tertandai "Belum ada foto"
            ->assertSeeText('3 listing perlu dicek')
            ->assertSee('Harga jual di bawah Rp 300 juta')
            ->assertSee('Belum ada foto')
            ->assertSee('Turun 10%');
    }

    public function test_changing_listing_type_is_not_a_price_drop(): void
    {
        $this->updatePrice('0,15', ['mark_price_drop' => 1, 'listing_type' => 'disewa', 'rent_period' => 'tahun']);

        $this->assertNull($this->property->fresh()->price_dropped_at);
    }
}
