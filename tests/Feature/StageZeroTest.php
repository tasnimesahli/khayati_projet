<?php
namespace Tests\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class StageZeroTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_loads_in_french_by_default(): void
    {
        $this->get('/')->assertOk()->assertSee('Khayati')->assertSee('lang="fr"', false)->assertSee('dir="ltr"', false);
    }
    public function test_locale_switch_to_arabic_is_rtl_and_english_works(): void
    {
        $this->post('/locale', ['locale' => 'ar'])->assertRedirect();
        $this->get('/')->assertOk()->assertSee('lang="ar"', false)->assertSee('dir="rtl"', false)->assertSee('خياطي');
        $this->post('/locale', ['locale' => 'en'])->assertRedirect();
        $this->get('/')->assertOk()->assertSee('lang="en"', false);
    }
    public function test_invalid_locale_is_rejected(): void
    {
        $this->post('/locale', ['locale' => 'de'])->assertSessionHasErrors('locale');
    }
    public function test_dark_mode_toggle_and_logo_assets_exist(): void
    {
        $this->get('/')->assertOk()->assertSee('data-theme-toggle', false)->assertSee('khayati-mark.svg', false);
        foreach (['favicon.svg','images/khayati-logo.svg','images/khayati-logo-dark.svg','images/khayati-logo-ar.svg','images/khayati-logo-mono.svg','images/khayati-mark.svg'] as $asset) {
            $this->assertFileExists(public_path($asset), $asset);
        }
    }
    public function test_preview_gate_blocks_when_enabled(): void
    {
        putenv('PREVIEW_GATE_ENABLED=true'); $_ENV['PREVIEW_GATE_ENABLED']='true'; $_SERVER['PREVIEW_GATE_ENABLED']='true';
        putenv('PREVIEW_GATE_USERNAME=preview'); $_ENV['PREVIEW_GATE_USERNAME']='preview'; $_SERVER['PREVIEW_GATE_USERNAME']='preview';
        putenv('PREVIEW_GATE_PASSWORD=test-only'); $_ENV['PREVIEW_GATE_PASSWORD']='test-only'; $_SERVER['PREVIEW_GATE_PASSWORD']='test-only';
        $this->get('/')->assertStatus(401)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->withHeaders(['Authorization' => 'Basic '.base64_encode('preview:test-only')])->get('/')->assertOk();
        putenv('PREVIEW_GATE_ENABLED=false'); $_ENV['PREVIEW_GATE_ENABLED']='false'; $_SERVER['PREVIEW_GATE_ENABLED']='false';
    }
}
