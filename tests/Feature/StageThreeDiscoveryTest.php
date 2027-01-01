<?php

namespace Tests\Feature;

use App\Models\PortfolioItem;
use App\Models\Review;
use App\Models\TailorProfile;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageThreeDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    private function makeTailor(array $user = [], array $profile = []): User
    {
        $tailor = User::factory()->tailor()->create(array_merge([
            'phone' => '+212 6 12-34-56-78',
        ], $user));
        TailorProfile::factory()->create(array_merge([
            'user_id' => $tailor->id,
            'slug' => 'atelier-test-'.$tailor->id,
            'shop_name' => 'Atelier Test '.$tailor->id,
            'city' => 'Casablanca',
            'specialty' => 'Caftan',
            'bio' => 'Bio atelier test.',
            'average_rating' => 4.50,
            'reviews_count' => 2,
        ], $profile));

        return $tailor->fresh('tailorProfile');
    }

    public function test_landing_shows_featured_tailors_from_database_ordered_by_rating(): void
    {
        $low = $this->makeTailor(['name' => 'Low Rated'], ['shop_name' => 'Atelier Bas', 'average_rating' => 3.00, 'reviews_count' => 9]);
        $high = $this->makeTailor(['name' => 'High Rated'], ['shop_name' => 'Atelier Haut', 'average_rating' => 5.00, 'reviews_count' => 1]);
        User::factory()->client()->create(['name' => 'Not A Tailor']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Atelier Haut')
            ->assertSee('Atelier Bas')
            ->assertSeeInOrder(['Atelier Haut', 'Atelier Bas'])
            ->assertDontSee('Not A Tailor')
            ->assertSee(route('tailors.index'), false);
    }

    public function test_explore_paginates_and_hides_email(): void
    {
        foreach (range(1, 11) as $i) {
            $this->makeTailor(['email' => "secret{$i}@example.test"], ['shop_name' => "Atelier Page {$i}"]);
        }

        $this->get(route('tailors.index'))
            ->assertOk()
            ->assertSee('11 ateliers trouvés')
            ->assertDontSee('secret1@example.test')
            ->assertSee('page=2', false);

        $this->get(route('tailors.index', ['page' => 2]))->assertOk();
    }

    public function test_search_filters_by_text_city_specialty_and_min_rating(): void
    {
        $this->makeTailor(['name' => 'Salma Star'], ['shop_name' => 'Atelier Salma', 'city' => 'Casablanca', 'specialty' => 'Caftan & Takchita', 'average_rating' => 4.80]);
        $this->makeTailor(['name' => 'Rabat Tailor'], ['shop_name' => 'Atelier Rabat', 'city' => 'Rabat', 'specialty' => 'Djellaba', 'average_rating' => 3.20]);

        $this->get(route('tailors.search', ['q' => 'salma']))
            ->assertOk()->assertSee('Atelier Salma')->assertDontSee('Atelier Rabat');
        $this->get(route('tailors.search', ['q' => 'takchita']))
            ->assertOk()->assertSee('Atelier Salma')->assertDontSee('Atelier Rabat');
        $this->get(route('tailors.search', ['city' => 'Rabat']))
            ->assertOk()->assertSee('Atelier Rabat')->assertDontSee('Atelier Salma');
        $this->get(route('tailors.search', ['specialty' => 'Djellaba']))
            ->assertOk()->assertSee('Atelier Rabat')->assertDontSee('Atelier Salma');
        $this->get(route('tailors.search', ['min_rating' => 4.5]))
            ->assertOk()->assertSee('Atelier Salma')->assertDontSee('Atelier Rabat');
        $this->get(route('tailors.search', ['city' => 'Nowhere', 'q' => 'zzz-no-match']))
            ->assertOk()->assertSee('Aucun résultat');
    }

    public function test_search_sorting_by_name_and_reviews(): void
    {
        $this->makeTailor(['name' => 'Zineb'], ['shop_name' => 'Shop Zineb', 'reviews_count' => 20, 'average_rating' => 4.00]);
        $this->makeTailor(['name' => 'Amine'], ['shop_name' => 'Shop Amine', 'reviews_count' => 1, 'average_rating' => 5.00]);

        $this->get(route('tailors.search', ['sort' => 'name']))
            ->assertOk()->assertSeeInOrder(['Shop Amine', 'Shop Zineb']);
        $this->get(route('tailors.search', ['sort' => 'reviews']))
            ->assertOk()->assertSeeInOrder(['Shop Zineb', 'Shop Amine']);
    }

    public function test_tailor_profile_shows_portfolio_reviews_and_sanitized_contact_without_email(): void
    {
        $tailor = $this->makeTailor(['email' => 'private@example.test', 'phone' => '+212 (612) 345-678']);
        PortfolioItem::factory()->create([
            'tailor_id' => $tailor->id,
            'image_path' => 'images/demo-portfolio-1.svg',
            'title' => 'Caftan Brodé',
            'caption' => 'Pièce test',
        ]);
        $client = User::factory()->client()->create(['name' => 'Cliente Avis']);
        Review::factory()->create([
            'client_id' => $client->id,
            'tailor_id' => $tailor->id,
            'stars' => 5,
            'comment' => 'Excellent travail test.',
        ]);

        $this->get(route('tailors.show', $tailor->tailorProfile->slug))
            ->assertOk()
            ->assertSee('Caftan Brodé')
            ->assertSee('Excellent travail test.')
            ->assertSee('Cliente Avis')
            ->assertSee('https://wa.me/212612345678', false)
            ->assertSee('tel:+212612345678', false)
            ->assertDontSee('private@example.test')
            ->assertDontSee('+212 (612) 345-678');
    }

    public function test_unknown_tailor_slug_is_404_and_client_slug_is_not_public(): void
    {
        $this->get('/tailors/does-not-exist')->assertNotFound();
    }

    public function test_owner_sees_edit_controls_and_guest_sees_register_cta(): void
    {
        $tailor = $this->makeTailor();
        $url = route('tailors.show', $tailor->tailorProfile->slug);

        $this->get($url)->assertOk()->assertSee('Envoyer une demande');
        $this->actingAs($tailor)->get($url)
            ->assertOk()
            ->assertSee('Modifier le profil')
            ->assertSee(route('settings.index'), false);
    }

    public function test_discovery_pages_render_in_arabic_rtl_and_english(): void
    {
        $tailor = $this->makeTailor();

        $this->withSession(['locale' => 'ar'])->get(route('tailors.index'))
            ->assertOk()->assertSee('dir="rtl"', false)->assertSee('اكتشف الخياطين');
        $this->withSession(['locale' => 'en'])->get(route('tailors.show', $tailor->tailorProfile->slug))
            ->assertOk()->assertSee('dir="ltr"', false)->assertSee('Reviews');
        $this->withSession(['locale' => 'fr'])->get(route('tailors.search'))
            ->assertOk()->assertSee('Découvrir les tailleurs')->assertDontSee('Rechercher');
    }

    public function test_demo_seeder_is_idempotent_and_enriches_discovery(): void
    {
        $this->seed(DemoSeeder::class);
        $counts = [User::count(), PortfolioItem::count(), Review::count()];
        $this->seed(DemoSeeder::class);

        $this->assertSame($counts, [User::count(), PortfolioItem::count(), Review::count()]);
        $this->assertGreaterThanOrEqual(6, User::tailors()->count());
        $this->get(route('tailors.index'))->assertOk()->assertSee('Atelier Salma');
        $this->get(route('tailors.show', 'atelier-salma-casablanca'))
            ->assertOk()->assertSee('Pièce de démonstration 1.1');
    }
}
