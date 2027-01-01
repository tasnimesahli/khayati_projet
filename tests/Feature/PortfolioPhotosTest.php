<?php

namespace Tests\Feature;

use App\Models\PortfolioItem;
use App\Models\TailorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioPhotosTest extends TestCase
{
    use RefreshDatabase;

    private function makeTailor(): User
    {
        $tailor = User::factory()->tailor()->create();
        TailorProfile::factory()->create([
            'user_id' => $tailor->id,
            'slug' => 'atelier-photos-'.$tailor->id,
            'shop_name' => 'Atelier Photos',
            'city' => 'Casablanca',
        ]);

        return $tailor;
    }

    private function photos(int $count): array
    {
        return collect(range(1, $count))
            ->map(fn ($i) => UploadedFile::fake()->image("photo-{$i}.jpg", 600, 800))
            ->all();
    }

    public function test_upload_ten_photos_ok_eleven_rejected(): void
    {
        Storage::fake('public');
        $tailor = $this->makeTailor();

        $this->actingAs($tailor)->post(route('portfolio.store'), [
            'photos' => $this->photos(10), 'title' => 'Caftan dix photos',
        ])->assertRedirect(route('portfolio.index'));

        $item = PortfolioItem::firstOrFail();
        $this->assertSame(10, $item->images()->count());
        $this->assertSame($item->images()->first()->image_path, $item->image_path);
        $this->assertCount(10, $item->photos());
        foreach ($item->images as $image) {
            Storage::disk('public')->assertExists($image->image_path);
        }

        $this->actingAs($tailor)->post(route('portfolio.store'), [
            'photos' => $this->photos(11), 'title' => 'Trop de photos',
        ])->assertSessionHasErrors('photos');
        $this->assertSame(1, PortfolioItem::count());
    }

    public function test_edit_add_remove_photos_and_cover_sync(): void
    {
        Storage::fake('public');
        $tailor = $this->makeTailor();
        $this->actingAs($tailor)->post(route('portfolio.store'), [
            'photos' => $this->photos(3), 'title' => 'Takchita',
        ]);
        $item = PortfolioItem::firstOrFail();
        $cover = $item->images()->first();
        $second = $item->images()->skip(1)->first();

        // Remove the cover, add two more: cover becomes the old second photo.
        $this->actingAs($tailor)->put(route('portfolio.update', $item), [
            'title' => 'Takchita II',
            'remove_photos' => [$cover->id],
            'photos' => $this->photos(2),
        ])->assertRedirect(route('portfolio.index'));

        $item->refresh();
        $this->assertSame(4, $item->images()->count());
        $this->assertSame($second->image_path, $item->image_path);
        $this->assertSame([0, 1, 2, 3], $item->images()->pluck('sort_order')->all());
        Storage::disk('public')->assertMissing($cover->image_path);

        // Removing every photo is rejected; exceeding 10 total is rejected.
        $this->actingAs($tailor)->put(route('portfolio.update', $item), [
            'remove_photos' => $item->images()->pluck('id')->all(),
        ])->assertSessionHasErrors('photos');
        $this->actingAs($tailor)->put(route('portfolio.update', $item), [
            'photos' => $this->photos(7),
        ])->assertSessionHasErrors('photos');
        $this->assertSame(4, $item->fresh()->images()->count());
    }

    public function test_delete_post_removes_all_uploaded_files_and_rows(): void
    {
        Storage::fake('public');
        $tailor = $this->makeTailor();
        $this->actingAs($tailor)->post(route('portfolio.store'), [
            'photos' => $this->photos(4), 'title' => 'Djellaba',
        ]);
        $item = PortfolioItem::firstOrFail();
        $paths = $item->images()->pluck('image_path')->all();

        $this->actingAs($tailor)->delete(route('portfolio.destroy', $item))
            ->assertRedirect(route('portfolio.index'));

        $this->assertDatabaseMissing('portfolio_items', ['id' => $item->id]);
        $this->assertDatabaseCount('portfolio_item_images', 0);
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_detail_modal_carousel_markup_and_ownership(): void
    {
        $tailor = $this->makeTailor();
        $item = PortfolioItem::factory()->create([
            'tailor_id' => $tailor->id, 'image_path' => 'images/portfolio-1.svg', 'title' => 'Caftan brodé',
        ]);
        foreach (range(0, 2) as $i) {
            $item->images()->create(['image_path' => 'images/portfolio-'.($i + 1).'.svg', 'sort_order' => $i]);
        }

        $this->get(route('tailors.show', $tailor->tailorProfile->slug))
            ->assertOk()
            ->assertSee('post-detail-'.$item->id)
            ->assertSee('data-carousel', false)
            ->assertSee('data-carousel-prev', false)
            ->assertSee('data-carousel-next', false)
            ->assertSee('data-carousel-dot', false)
            ->assertSee('1 / 3')
            ->assertSee('Photo précédente')
            ->assertSee('Photo suivante')
            ->assertSee('Voir le détail');

        // Another tailor cannot edit the post's photos.
        $other = $this->makeTailor();
        Storage::fake('public');
        $this->actingAs($other)->put(route('portfolio.update', $item), [
            'photos' => $this->photos(1),
        ])->assertForbidden();
    }

    public function test_migration_backfills_cover_and_photos_fallback(): void
    {
        $tailor = $this->makeTailor();
        Schema::drop('portfolio_item_images');
        $id = DB::table('portfolio_items')->insertGetId([
            'tailor_id' => $tailor->id, 'image_path' => 'images/portfolio-2.svg',
            'title' => 'Ancienne pièce', 'sort_order' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2027_01_03_000001_create_portfolio_item_images_table.php');
        $migration->up();

        $this->assertDatabaseHas('portfolio_item_images', [
            'portfolio_item_id' => $id, 'image_path' => 'images/portfolio-2.svg', 'sort_order' => 0,
        ]);

        // Cover-only post (no image rows) still exposes one photo URL.
        $coverOnly = PortfolioItem::factory()->create([
            'tailor_id' => $tailor->id, 'image_path' => 'images/portfolio-3.svg',
        ]);
        $this->assertCount(1, $coverOnly->photos());
        $this->assertStringContainsString('portfolio-3.svg', $coverOnly->photos()->first());
    }

    public function test_seeder_posts_have_multi_photos(): void
    {
        $this->seed(\Database\Seeders\KhayatiSeeder::class);
        $this->assertGreaterThanOrEqual(10, PortfolioItem::has('images', '>=', 3)->count());
        $this->assertSame(0, PortfolioItem::doesntHave('images')->count());
        $this->assertLessThanOrEqual(10, (int) DB::table('portfolio_item_images')
            ->selectRaw('count(*) as c')->groupBy('portfolio_item_id')->orderByDesc('c')->value('c'));
    }
}
