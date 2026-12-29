<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_settings_can_store_structured_non_secret_configuration(): void
    {
        $setting = PlatformSetting::query()->create([
            'group' => 'localization',
            'key' => 'default_currency',
            'value' => ['code' => 'GBP', 'symbol' => '£'],
            'is_public' => true,
        ]);

        $this->assertDatabaseHas('platform_settings', [
            'key' => 'default_currency',
            'is_public' => true,
        ]);

        $this->assertSame('GBP', $setting->fresh()->value['code']);
    }
}
