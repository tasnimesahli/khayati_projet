<?php

namespace Tests\Feature;

use App\Models\TailorClient;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Support\Cities;
use App\Support\Format;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class I18nTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, string> */
    private function recursiveKeys(array $values, string $prefix = ''): array
    {
        $keys = [];
        foreach ($values as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            $keys[] = $path;
            if (is_array($value)) {
                $keys = array_merge($keys, $this->recursiveKeys($value, $path));
            }
        }
        sort($keys);

        return $keys;
    }

    public function test_language_files_have_identical_keys_in_all_locales(): void
    {
        $files = collect(glob(lang_path('fr/*.php')))->map(fn ($f) => basename($f))->sort()->values();
        $this->assertNotEmpty($files);
        foreach (['en', 'ar'] as $locale) {
            $other = collect(glob(lang_path($locale.'/*.php')))->map(fn ($f) => basename($f))->sort()->values();
            $this->assertSame($files->all(), $other->all(), "Lang file list differs for {$locale}");
        }
        foreach ($files as $file) {
            $expected = $this->recursiveKeys(require lang_path('fr/'.$file));
            foreach (['en', 'ar'] as $locale) {
                $actual = $this->recursiveKeys(require lang_path($locale.'/'.$file));
                $this->assertSame($expected, $actual, "Key parity failed for {$locale}/{$file}");
            }
        }
    }

    public function test_validation_messages_are_localized(): void
    {
        $this->withSession(['locale' => 'ar'])
            ->post('/login', ['identifier' => '', 'password' => ''])
            ->assertSessionHasErrors(['identifier', 'password']);
        $errors = session('errors')->getBag('default');
        $this->assertStringContainsString('مطلوب', $errors->first('identifier'));
        $this->assertStringNotContainsString('field is required', $errors->first('identifier'));

        $this->withSession(['locale' => 'fr'])
            ->post('/register', [
                'role' => 'client', 'name' => 'Test', 'email' => 'not-an-email',
                'password' => 'short', 'password_confirmation' => 'different',
            ])
            ->assertSessionHasErrors(['email', 'password']);
        $errors = session('errors')->getBag('default');
        $this->assertStringContainsString('adresse e-mail valide', $errors->first('email'));
        $this->assertStringNotContainsString('valid email', $errors->first('email'));
    }

    public function test_advance_payment_custom_validation_message_is_localized(): void
    {
        $tailor = User::factory()->tailor()->create(['locale' => 'ar']);
        $card = TailorClient::factory()->create(['tailor_id' => $tailor->id]);

        $this->actingAs($tailor)->withSession(['locale' => 'ar'])
            ->post(route('orders.store'), [
                'tailor_client_id' => $card->id, 'clothing_type' => 'Caftan',
                'status' => 'pending', 'price' => 500, 'advance_payment' => 900,
            ])
            ->assertSessionHasErrors('advance_payment');
        $this->assertSame(
            __('validation.custom.advance_payment.lte', [], 'ar'),
            session('errors')->getBag('default')->first('advance_payment')
        );
    }

    public function test_pagination_labels_are_translated(): void
    {
        foreach (['fr', 'en', 'ar'] as $locale) {
            foreach (['previous', 'next'] as $key) {
                $value = __('pagination.'.$key, [], $locale);
                $this->assertNotSame('pagination.'.$key, $value);
                $this->assertNotEmpty($value);
            }
        }
        $this->assertStringContainsString('Précédent', __('pagination.previous', [], 'fr'));
        $this->assertStringContainsString('التالي', __('pagination.next', [], 'ar'));
    }

    public function test_money_number_and_rating_formatting_per_locale(): void
    {
        app()->setLocale('fr');
        $fr = Format::money(1234.5);
        $this->assertTrue(str_contains($fr, 'MAD') || str_contains($fr, 'DH'), $fr);
        $this->assertStringContainsString('1.234,50', $fr);
        $this->assertSame('4,8', Format::rating(4.8));

        app()->setLocale('ar');
        $ar = Format::money(1234.5);
        $this->assertTrue(str_contains($ar, 'درهم') || str_contains($ar, 'MAD'), $ar);
        $this->assertSame('4,8', Format::rating(4.8));

        app()->setLocale('en');
        $en = Format::money(1234.5);
        $this->assertStringContainsString('MAD', $en);
        $this->assertStringContainsString('1,234.50', $en);
        $this->assertSame('4.8', Format::rating(4.8));
        $this->assertSame('1,234.50', Format::number(1234.5, 2));
    }

    public function test_city_labels_per_locale_and_unknown_passthrough(): void
    {
        app()->setLocale('ar');
        $this->assertSame('فاس', Cities::label('Fes'));
        $this->assertSame('الدار البيضاء', Cities::label('Casablanca'));
        $this->assertSame('طنجة', Cities::label('Tanger'));

        app()->setLocale('fr');
        $this->assertSame('Fès', Cities::label('Fes'));
        $this->assertSame('Meknès', Cities::label('Meknes'));

        app()->setLocale('en');
        $this->assertSame('Fez', Cities::label('Fes'));
        $this->assertSame('Tangier', Cities::label('Tanger'));

        $this->assertSame('Legacy Town', Cities::label('Legacy Town'));
        $this->assertSame('', Cities::label(null));
    }

    public function test_guest_pages_render_in_each_locale_with_correct_direction(): void
    {
        $pages = [
            'home' => 'app.hero_title',
            'tailors.index' => 'discovery.explore',
            'tracking.show' => 'tracking.title',
            'login' => 'auth.login',
            'register' => 'auth.register',
        ];

        foreach (['fr', 'en', 'ar'] as $locale) {
            foreach ($pages as $route => $headingKey) {
                $this->withSession(['locale' => $locale])
                    ->get(route($route))
                    ->assertOk()
                    ->assertSee('lang="'.$locale.'"', false)
                    ->assertSee('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', false)
                    ->assertSee(__($headingKey, [], $locale));
            }
        }
    }

    public function test_authenticated_pages_render_in_arabic_rtl(): void
    {
        $tailor = User::factory()->tailor()->create(['locale' => 'ar']);
        $tailorPages = [
            'dashboard' => 'workshop.dashboard',
            'clients.index' => 'workshop.clients',
            'orders.index' => 'workshop.orders',
            'notifications.index' => 'notifications.title',
            'settings.index' => 'auth.settings',
        ];
        foreach ($tailorPages as $route => $headingKey) {
            $this->actingAs($tailor)->withSession(['locale' => 'ar'])
                ->get(route($route))
                ->assertOk()
                ->assertSee('dir="rtl"', false)
                ->assertSee(__($headingKey, [], 'ar'));
        }

        $client = User::factory()->create(['locale' => 'ar']);
        foreach (['requests.index' => 'marketplace.requests_sent', 'client.profile' => 'marketplace.client_profile'] as $route => $headingKey) {
            $this->actingAs($client)->withSession(['locale' => 'ar'])
                ->get(route($route))
                ->assertOk()
                ->assertSee('dir="rtl"', false)
                ->assertSee(__($headingKey, [], 'ar'));
        }
    }

    public function test_default_locale_is_french_and_switching_persists(): void
    {
        // New guest: French default.
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('lang="fr"', false)
            ->assertSee('dir="ltr"', false)
            ->assertSee(__('app.hero_title', [], 'fr'));

        // Guest switch persists in the session.
        $this->post(route('locale.update'), ['locale' => 'ar'])
            ->assertSessionHas('locale', 'ar');
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false);

        // Authenticated switch persists on the user record too.
        $user = User::factory()->tailor()->create(['locale' => 'fr']);
        $this->actingAs($user)->post(route('locale.update'), ['locale' => 'en'])
            ->assertSessionHas('locale', 'en');
        $this->assertSame('en', $user->fresh()->locale);
    }

    public function test_password_reset_email_is_localized(): void
    {
        Notification::fake();

        foreach (['fr', 'ar'] as $locale) {
            $user = User::factory()->create([
                'email' => "reset-{$locale}@test.example",
                'locale' => $locale,
            ]);

            $this->post(route('password.email'), ['email' => $user->email]);

            Notification::assertSentTo($user, ResetPasswordNotification::class,
                function (ResetPasswordNotification $notification) use ($user, $locale) {
                    $mail = $notification->toMail($user);
                    $this->assertSame(__('passwords.mail_subject', [], $locale), $mail->subject);
                    $this->assertSame(__('passwords.mail_action', [], $locale), $mail->actionText);
                    $this->assertStringContainsString('/reset-password/', $mail->actionUrl);
                    $this->assertStringContainsString(urlencode($user->email), $mail->actionUrl);

                    return true;
                });
        }
    }

    public function test_error_pages_are_translated_and_branded(): void
    {
        $this->withSession(['locale' => 'ar'])
            ->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee('dir="rtl"', false)
            ->assertSee(__('app.error_404_title', [], 'ar'))
            ->assertSee('Khayati');

        $this->withSession(['locale' => 'fr'])
            ->get('/this-page-does-not-exist')
            ->assertNotFound()
            ->assertSee(__('app.error_404_title', [], 'fr'));
    }
}
