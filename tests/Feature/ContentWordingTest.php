<?php
namespace Tests\Feature;

use Database\Seeders\KhayatiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContentWordingTest extends TestCase
{
    use RefreshDatabase;

    /** Seeded content and visible language strings carry no demo/test wording. */
    public function test_seeded_content_and_language_strings_have_no_demo_wording(): void
    {
        $this->seed(KhayatiSeeder::class);

        $pattern = '/demo|démo|démonstration|تجريبي|\.test\b/iu';
        $offenders = [];

        $tables = DB::connection()->getDriverName() === 'sqlite'
            ? collect(DB::select("SELECT name FROM sqlite_master WHERE type = 'table'"))->pluck('name')
            : collect(DB::select('SHOW TABLES'))->map(fn ($row) => array_values((array) $row)[0]);

        foreach ($tables as $table) {
            if (in_array($table, ['migrations', 'sqlite_sequence'], true)) {
                continue;
            }
            foreach (DB::table($table)->get() as $row) {
                foreach ((array) $row as $column => $value) {
                    if (is_string($value) && preg_match($pattern, $value)) {
                        $offenders[] = "{$table}.{$column}: {$value}";
                    }
                }
            }
        }

        foreach (glob(lang_path('*/*.php')) as $file) {
            $walk = function (array $items) use (&$walk, &$offenders, $file, $pattern): void {
                foreach ($items as $value) {
                    if (is_array($value)) {
                        $walk($value);
                    } elseif (is_string($value) && preg_match($pattern, $value)) {
                        $offenders[] = basename(dirname($file)).'/'.basename($file).": {$value}";
                    }
                }
            };
            $walk(require $file);
        }

        $this->assertSame([], $offenders);
        $this->assertDatabaseHas('users', ['email' => 'salma@khayati.ma']);
        $this->assertDatabaseHas('users', ['name' => 'Nadia El Fassi', 'email' => 'nadia@khayati.ma']);
        $this->assertDatabaseHas('orders', ['tracking_code' => 'TRK-1001-KHAY01']);
    }

    /** Seeded tailor avatars and post photos are real licensed photos. */
    public function test_seeded_photos_are_licensed_external_photos(): void
    {
        $this->seed(KhayatiSeeder::class);

        $allowedHost = fn (string $url): bool => str_starts_with($url, 'https://images.pexels.com/photos/')
            || str_starts_with($url, 'https://images.unsplash.com/');
        // Moroccan atelier detail shots: allowed only as the last carousel photo.
        $detailIds = ['20453561'];
        // Removed model series plus rejected non-Moroccan / plain-studio
        // shots: must never reappear in seeded photos.
        $bannedIds = ['30457740', '30457744', '30457746', '30457747', '30457750', '30457752', '30457753', '30457754', '30457755', '33243114', '33243121', '14045669', '14314983', '7249759', '37148294', '36567521', '30385813', '33846705', '33393803'];

        $tailors = \App\Models\User::where('role', \App\Models\User::ROLE_TAILOR)->get();
        $this->assertCount(10, $tailors);
        foreach ($tailors as $tailor) {
            $this->assertTrue($allowedHost((string) $tailor->avatar_path), $tailor->email);
            $this->assertStringNotContainsString('pinterest', (string) $tailor->avatar_path);
            foreach ($bannedIds as $bannedId) {
                $this->assertStringNotContainsString("/photos/{$bannedId}/", (string) $tailor->avatar_path, 'Banned photo in avatar: '.$tailor->email);
            }
        }
        $this->assertCount(10, $tailors->pluck('avatar_path')->unique());

        $items = \App\Models\PortfolioItem::with('images')->get();
        $this->assertNotEmpty($items);
        $distinct = collect();
        foreach ($items as $item) {
            $this->assertTrue($allowedHost($item->image_path), $item->title);
            foreach ($detailIds as $detailId) {
                $this->assertStringNotContainsString("/photos/{$detailId}/", $item->image_path, 'Cover must be a garment: '.$item->title);
            }
            $images = $item->images->sortBy('sort_order')->values();
            foreach ($images as $index => $image) {
                $this->assertTrue($allowedHost($image->image_path), $item->title);
                $this->assertStringNotContainsString('pinterest', $image->image_path);
                $this->assertStringContainsString('crop=entropy', $image->image_path, 'Post photos are whole-outfit cropped: '.$item->title);
                $this->assertStringNotContainsString('crop=bottom', $image->image_path, 'No headless bottom crop: '.$item->title);
                foreach ($bannedIds as $bannedId) {
                    $this->assertStringNotContainsString("/photos/{$bannedId}/", $image->image_path, 'Banned photo in post: '.$item->title);
                }
                if ($index < $images->count() - 1) {
                    foreach ($detailIds as $detailId) {
                        $this->assertStringNotContainsString("/photos/{$detailId}/", $image->image_path, 'Detail shot only last: '.$item->title);
                    }
                }
                $distinct->push($image->image_path);
            }
        }
        $this->assertGreaterThanOrEqual(25, $distinct->unique()->count());
        $this->assertSame(0, \App\Models\PortfolioItem::where('image_path', 'like', '%.svg')->count());
    }

    /** Every seeded account has its own distinct, working password. */
    public function test_seeded_accounts_have_distinct_working_passwords(): void
    {
        $this->seed(KhayatiSeeder::class);

        $expected = [
            'salma@khayati.ma' => 'SalmaAtelier2027!',
            'youssef@khayati.ma' => 'Youssef2027!',
            'khadija@khayati.ma' => 'Khadija2027!',
            'mehdi@khayati.ma' => 'MehdiAtelier2027!',
            'sara@khayati.ma' => 'Sara2027!',
            'omar-tailor@khayati.ma' => 'OmarTailor2027!',
            'fatima@khayati.ma' => 'Fatima2027!',
            'hicham@khayati.ma' => 'Hicham2027!',
            'meryem@khayati.ma' => 'Meryem2027!',
            'soukaina@khayati.ma' => 'Soukaina2027!',
            'nadia@khayati.ma' => 'Nadia2027!',
            'omar@khayati.ma' => 'OmarClient2027!',
            'lina@khayati.ma' => 'Lina2027!',
            'karim@khayati.ma' => 'Karim2027!',
            'yasmine@khayati.ma' => 'Yasmine2027!',
            'hamza@khayati.ma' => 'Hamza2027!',
            'salma.rami@khayati.ma' => 'SalmaRami2027!',
            'anas@khayati.ma' => 'Anas2027!',
            'imane@khayati.ma' => 'Imane2027!',
            'reda@khayati.ma' => 'Reda2027!',
            'hajar@khayati.ma' => 'Hajar2027!',
            'sofia@khayati.ma' => 'Sofia2027!',
            'mehdi.tazi@khayati.ma' => 'MehdiTazi2027!',
            'nour@khayati.ma' => 'Nour2027!',
            'bilal@khayati.ma' => 'Bilal2027!',
        ];

        $this->assertCount(25, $expected);
        $this->assertCount(25, array_unique($expected));

        foreach ($expected as $email => $password) {
            $user = \App\Models\User::where('email', $email)->first();
            $this->assertNotNull($user, $email);
            $this->assertTrue(Hash::check($password, $user->password), $email);
        }

        // Same first names must not share a password.
        $salmaTailor = \App\Models\User::where('email', 'salma@khayati.ma')->first();
        $this->assertFalse(Hash::check('SalmaRami2027!', $salmaTailor->password));
        $omarClient = \App\Models\User::where('email', 'omar@khayati.ma')->first();
        $this->assertFalse(Hash::check('OmarTailor2027!', $omarClient->password));
        $mehdiClient = \App\Models\User::where('email', 'mehdi.tazi@khayati.ma')->first();
        $this->assertFalse(Hash::check('MehdiAtelier2027!', $mehdiClient->password));
    }
    /** Tailor cards show each tailor's own portfolio cover, never the hero illustration. */
    public function test_tailor_cards_use_distinct_portfolio_covers(): void
    {
        $this->seed(KhayatiSeeder::class);

        foreach (['/tailors', '/'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            preg_match_all('/data-card-cover src="([^"]+)"/', $html, $matches);
            $covers = collect($matches[1])->map(fn ($url) => html_entity_decode($url));
            $this->assertGreaterThanOrEqual(9, $covers->count(), $path);
            $this->assertSame($covers->count(), $covers->unique()->count(), 'Card covers must be distinct: '.$path);
            foreach ($covers as $cover) {
                $this->assertStringContainsString('images.pexels.com/photos/', $cover);
            }
        }

        $discover = $this->get('/tailors')->assertOk()->getContent();
        $this->assertStringNotContainsString('hero-arch-garment', $discover);
        // Homepage hero is a full-length Moroccan caftan outfit photo
        // (whole outfit visible, garment dominant); the old green caftan
        // illustration and the removed model series are gone everywhere.
        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('hero-arch-garment', $home);
        $this->assertMatchesRegularExpression('/data-hero-photo src="https:\/\/images\.pexels\.com\/photos\/33408992\/[^"]*crop=entropy/', $home);
        // Card covers are portrait, centre-framed so the whole outfit shows.
        $this->assertStringContainsString('sm:aspect-[3/4]', $discover);
        $this->assertStringNotContainsString('crop=bottom', $home);
        $this->assertStringNotContainsString('crop=bottom', $discover);
        $this->assertStringNotContainsString('object-[50%_80%]', $discover);
        foreach (['30457740', '30457744', '30457746', '30457747', '30457750', '30457752', '30457753', '30457754', '30457755', '33243114', '33243121', '14045669', '14314983', '7249759', '37148294', '36567521', '30385813', '33846705', '33393803'] as $bannedId) {
            $this->assertStringNotContainsString("/photos/{$bannedId}/", $home, 'Banned photo on homepage');
            $this->assertStringNotContainsString("/photos/{$bannedId}/", $discover, 'Banned photo on découvrir');
        }
        $this->assertGreaterThanOrEqual(8, substr_count($home, 'images.pexels.com/photos/'));
    }
}
