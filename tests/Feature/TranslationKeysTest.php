<?php
namespace Tests\Feature;

use App\Models\TailorClient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class TranslationKeysTest extends TestCase
{
    use RefreshDatabase;

    /** Every static translation key used in views/app/routes exists in fr, en and ar. */
    public function test_no_missing_static_translation_keys_in_any_locale(): void
    {
        $locales = ['fr', 'en', 'ar'];
        $defined = [];
        foreach ($locales as $locale) {
            foreach (glob(lang_path("$locale/*.php")) as $file) {
                $group = basename($file, '.php');
                $walk = function (array $items, string $prefix) use (&$walk, &$defined, $locale, $group): void {
                    foreach ($items as $key => $value) {
                        $full = $prefix === '' ? $key : "$prefix.$key";
                        if (is_array($value)) {
                            $walk($value, $full);
                        } else {
                            $defined[$locale]["$group.$full"] = $value;
                        }
                    }
                };
                $walk(require $file, '');
            }
        }

        $missing = [];
        foreach ([resource_path('views'), app_path(), base_path('routes')] as $dir) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
            foreach ($files as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $contents = file_get_contents($file->getPathname());
                // Static keys only: __('group.key') or __('group.key', [...]) — not __('group.'.$var).
                if (preg_match_all("/(?:__|trans|trans_choice)\(\s*'([a-zA-Z0-9_.\-]+)'\s*[,)]/", $contents, $matches)) {
                    foreach ($matches[1] as $key) {
                        foreach ($locales as $locale) {
                            if (! isset($defined[$locale][$key])) {
                                $missing[] = "$key ($locale) in ".$file->getFilename();
                            }
                        }
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($missing)), 'Missing translation keys: '.implode('; ', array_unique($missing)));
    }

    /** Regression: dashboard stats showed raw site.active_orders / site.revenue and "+ +" buttons. */
    public function test_dashboard_stat_labels_translated_and_single_plus_buttons(): void
    {
        $tailor = User::factory()->tailor()->create(['locale' => 'fr']);

        $this->actingAs($tailor)->get(route('dashboard'))->assertOk()
            ->assertSee('Commandes actives')
            ->assertSee('Chiffre des commandes')
            ->assertSee('+ Ajouter une commande')
            ->assertSee('+ Ajouter un client')
            ->assertDontSee('site.active_orders')
            ->assertDontSee('site.revenue')
            ->assertDontSee('+ +');
    }

    /** Regression: linked CRM card showed raw placeholders and the raw workshop.unlink key. */
    public function test_linked_client_card_shows_substituted_text_and_unlink_label(): void
    {
        $tailor = User::factory()->tailor()->create(['locale' => 'fr']);
        $account = User::factory()->create([
            'role' => 'client', 'locale' => 'fr',
            'name' => 'Nadia El Fassi', 'email' => 'nadia@khayati.ma',
        ]);
        $card = TailorClient::factory()->create([
            'tailor_id' => $tailor->id, 'linked_user_id' => $account->id,
        ]);

        $this->actingAs($tailor)->get(route('clients.show', $card))->assertOk()
            ->assertSee('Compte lié : Nadia El Fassi (nadia@khayati.ma)')
            ->assertSee('Délier le compte')
            ->assertDontSee('workshop.')
            ->assertDontSee(':name')
            ->assertDontSee(':email');
    }
}
