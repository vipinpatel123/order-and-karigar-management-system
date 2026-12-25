<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\KarigarSetting;
use App\Models\OrderSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KarigarSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_karigar_settings_page_and_four_tabs_render(): void
    {
        $this->get('/karigar/settings')
            ->assertOk()
            ->assertSee('Karigar Work Settings')
            ->assertSee('General Settings')
            ->assertSee('Job &amp; Voucher Numbering', false)
            ->assertSee('PDF &amp; Print Settings', false)
            ->assertSee('Logo &amp; Branding / Terms', false)
            ->assertDontSee('Reset to Default');
    }

    public function test_mpin_verification_save_branding_upload_numbering_and_pdf_preview(): void
    {
        Storage::fake('public');

        OrderSetting::create([
            'default_format' => 'a4',
            'security_mpin_hash' => Hash::make('1234'),
        ]);

        // Incorrect MPIN must fail with 422
        $this->postJson('/karigar/settings', [
            'security_mpin' => '9999',
            'default_cd_purity' => '99.90',
            'default_stock_source' => 'bullion',
            'default_delivery_days' => 5,
            'job_prefix' => 'KW',
            'voucher_prefix' => 'KAV',
            'recovery_prefix' => 'KAR',
            'number_padding' => 4,
        ])->assertStatus(422)->assertJsonValidationErrors(['security_mpin']);

        // Valid MPIN saves 4-tab settings, uploads branding, and updates Issue Work defaults
        $res = $this->postJson('/karigar/settings', [
            'security_mpin' => '1234',
            'default_cd_purity' => '99.90',
            'default_stock_source' => 'kacha',
            'default_delivery_days' => 5,
            'deduct_shop_stock_default' => true,
            'job_prefix' => 'KWB',
            'voucher_prefix' => 'KAV',
            'recovery_prefix' => 'KAR',
            'number_padding' => 5,
            'print_formats' => [
                'work_issue_slip' => 'thermal_80mm',
            ],
            'print_fields' => [
                'shop_logo' => true,
                'karigar_name_mobile' => true,
                'remarks' => true,
                'signature' => true,
                'terms_conditions' => true,
            ],
            'logo' => UploadedFile::fake()->image('logo.png'),
            'signature' => UploadedFile::fake()->image('sign.png'),
            'seal' => UploadedFile::fake()->image('seal.png'),
            'terms_work_issue' => 'Custom Karigar Issue Terms',
        ]);

        $res->assertOk()->assertJsonPath('success', true);

        $setting = KarigarSetting::firstOrFail();
        $this->assertEquals('99.90', number_format((float) $setting->default_cd_purity, 2, '.', ''));
        $this->assertSame('kacha', $setting->default_stock_source);
        $this->assertSame('KWB', $setting->numbering_config['job']['prefix']);
        $this->assertSame(5, $setting->numbering_config['job']['padding']);
        $this->assertNotNull($setting->logo_path);
        $this->assertNotNull($setting->signature_path);
        $this->assertNotNull($setting->seal_path);

        // Verify Issue Work reflects the updated numbering & default CD purity
        $this->get('/karigar/issue-work')
            ->assertOk()
            ->assertSee('KWB-00001')
            ->assertSee('<option value="99.90" selected>99.90</option>', false);

        // Verify A4 and 80mm Thermal PDF previews
        $this->get('/karigar/settings/preview-pdf?doc_type=work_issue_slip&format=a4_portrait')->assertOk();
        $this->get('/karigar/settings/preview-pdf?doc_type=work_issue_slip&format=thermal_80mm')->assertOk();
    }
}
