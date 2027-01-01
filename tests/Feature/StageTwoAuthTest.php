<?php
namespace Tests\Feature;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\User;
use App\Notifications\AccountWelcome;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class StageTwoAuthTest extends TestCase
{
    use RefreshDatabase;
    private function clientPayload(array $over = []): array
    {
        return array_merge(['role'=>'client','name'=>'Nadia Test','email'=>'nadia@test.example',
            'phone'=>'+212600000001','address'=>'Casablanca','gender'=>'female',
            'password'=>'password123','password_confirmation'=>'password123'], $over);
    }
    private function tailorPayload(array $over = []): array
    {
        return array_merge(['role'=>'tailor','name'=>'Salma Test','username'=>'salma-test',
            'email'=>'salma@test.example','phone'=>'+212600000002','shop_name'=>'Atelier Test',
            'city'=>'Casablanca','specialty'=>'Caftan','bio'=>'Bio test',
            'password'=>'password123','password_confirmation'=>'password123'], $over);
    }
    public function test_register_client_creates_profile_welcome_notification_and_logs_in(): void
    {
        $this->post('/register', $this->clientPayload())->assertRedirect(route('settings.index'));
        $this->assertAuthenticated();
        $user = User::where('email','nadia@test.example')->firstOrFail();
        $this->assertSame('client', $user->role);
        $this->assertNull($user->username);
        $this->assertDatabaseHas('client_profiles', ['user_id'=>$user->id,'address'=>'Casablanca']);
        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame('account.welcome', $user->notifications()->first()->data['event']);
    }
    public function test_register_tailor_creates_profile_with_slug(): void
    {
        $this->post('/register', $this->tailorPayload())->assertRedirect(route('settings.index'));
        $user = User::where('username','salma-test')->firstOrFail();
        $this->assertDatabaseHas('tailor_profiles', ['user_id'=>$user->id,'shop_name'=>'Atelier Test','city'=>'Casablanca']);
        $this->assertNotEmpty($user->tailorProfile->slug);
    }
    public function test_register_rejects_duplicate_email_and_username_and_tailor_missing_fields(): void
    {
        User::factory()->tailor()->create(['email'=>'taken@test.example','username'=>'taken-name']);
        $this->post('/register', $this->clientPayload(['email'=>'taken@test.example']))
            ->assertSessionHasErrors('email');
        $this->post('/register', $this->tailorPayload(['username'=>'taken-name']))
            ->assertSessionHasErrors('username');
        $this->post('/register', $this->tailorPayload(['username'=>'','shop_name'=>'','city'=>'']))
            ->assertSessionHasErrors(['username','shop_name','city']);
        $this->assertGuest();
    }
    public function test_login_by_email_and_username_remember_and_logout(): void
    {
        $user = User::factory()->tailor()->create(['email'=>'login@test.example','username'=>'login-name',
            'password'=>Hash::make('password123')]);
        $this->post('/login', ['identifier'=>'login@test.example','password'=>'password123'])
            ->assertRedirect(route('requests.index'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->post('/login', ['identifier'=>'login-name','password'=>'password123','remember'=>'1'])
            ->assertRedirect(route('requests.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->remember_token);
    }
    public function test_login_rejects_wrong_password(): void
    {
        User::factory()->create(['email'=>'wrong@test.example','password'=>Hash::make('password123')]);
        $this->post('/login', ['identifier'=>'wrong@test.example','password'=>'nope-nope'])
            ->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }
    public function test_password_reset_flow_with_broker_token(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email'=>'reset@test.example']);
        $this->post('/forgot-password', ['email'=>'reset@test.example'])->assertSessionHas('status');
        $token = Password::createToken($user);
        $this->get('/reset-password/'.$token.'?email=reset@test.example')->assertOk();
        $this->post('/reset-password', ['token'=>$token,'email'=>'reset@test.example',
            'password'=>'newpassword123','password_confirmation'=>'newpassword123'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }
    public function test_change_password_requires_current(): void
    {
        $user = User::factory()->create(['password'=>Hash::make('password123')]);
        $this->actingAs($user)->put('/settings/password', ['current_password'=>'wrong',
            'password'=>'newpassword123','password_confirmation'=>'newpassword123'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put('/settings/password', ['current_password'=>'password123',
            'password'=>'newpassword123','password_confirmation'=>'newpassword123'])
            ->assertSessionHas('status');
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }
    public function test_profile_update_and_avatar_validation(): void
    {
        Storage::fake('public');
        $user = User::factory()->tailor()->create();
        $this->actingAs($user)->put('/profile', ['name'=>'New Name','email'=>$user->email,
            'phone'=>'+212611111111','shop_name'=>'New Shop','city'=>'Rabat','specialty'=>'Djellaba','bio'=>'Bio',
            'avatar'=>UploadedFile::fake()->image('avatar.jpg', 200, 200)])->assertSessionHas('status');
        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('New Shop', $user->tailorProfile->shop_name);
        Storage::disk('public')->assertExists($user->avatar_path);
        $this->actingAs($user)->put('/profile', ['name'=>'New Name','email'=>$user->email,
            'shop_name'=>'New Shop','city'=>'Rabat',
            'avatar'=>UploadedFile::fake()->create('evil.php', 10, 'application/x-php')])
            ->assertSessionHasErrors('avatar');
    }
    public function test_settings_locale_theme_persist_and_locale_switch_updates_user(): void
    {
        $user = User::factory()->create(['locale'=>'fr','theme'=>'system']);
        $this->actingAs($user)->put('/settings/preferences', ['locale'=>'ar','theme'=>'dark'])
            ->assertSessionHas('status');
        $this->assertSame('ar', $user->fresh()->locale);
        $this->assertSame('dark', $user->fresh()->theme);
        $this->actingAs($user)->get('/settings')->assertOk()->assertSee('dir="rtl"', false);
        $this->actingAs($user)->post('/locale', ['locale'=>'en'])->assertRedirect();
        $this->assertSame('en', $user->fresh()->locale);
        $this->actingAs($user)->post('/settings/theme', ['theme'=>'light'])->assertRedirect();
        $this->assertSame('light', $user->fresh()->theme);
    }
    public function test_account_deletion_wrong_then_correct_password_with_history(): void
    {
        $user = User::factory()->tailor()->create(['password'=>Hash::make('password123')]);
        $crm = TailorClient::factory()->create(['tailor_id'=>$user->id]);
        Order::factory()->create(['tailor_id'=>$user->id,'tailor_client_id'=>$crm->id]);
        $this->actingAs($user)->get('/settings')->assertOk()->assertSee('1');
        $this->actingAs($user)->delete('/settings/account', ['password'=>'wrong'])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseHas('users', ['id'=>$user->id]);
        $this->actingAs($user)->delete('/settings/account', ['password'=>'password123'])
            ->assertRedirect(route('home'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id'=>$user->id]);
        $this->assertDatabaseMissing('orders', ['tailor_id'=>$user->id]);
    }
    public function test_notifications_list_read_all_and_own_only(): void
    {
        $user = User::factory()->create(['locale'=>'fr']);
        $other = User::factory()->create();
        $user->notify(new AccountWelcome(params:['name'=>$user->name], actionRoute:'settings.index'));
        $other->notify(new AccountWelcome(params:['name'=>$other->name], actionRoute:'settings.index'));
        $mine = $user->notifications()->first();
        $theirs = $other->notifications()->first();
        $this->actingAs($user)->get('/notifications')->assertOk()->assertSee('Bienvenue chez Khayati');
        $this->actingAs($user)->post('/notifications/'.$theirs->id.'/read')->assertForbidden();
        $this->actingAs($user)->post('/notifications/'.$mine->id.'/read')
            ->assertRedirect(route('settings.index'));
        $this->assertNotNull($mine->fresh()->read_at);
        $user->notify(new AccountWelcome(params:['name'=>$user->name]));
        $this->actingAs($user)->post('/notifications/read-all')->assertSessionHas('status');
        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }
    public function test_guest_and_role_guards(): void
    {
        $this->get('/settings')->assertRedirect(route('login'));
        $this->get('/notifications')->assertRedirect(route('login'));
        $client = User::factory()->create(['role'=>'client']);
        $this->actingAs($client)->get('/login')->assertRedirect(route('requests.index'));
    }
}
