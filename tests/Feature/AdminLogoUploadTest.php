<?php

namespace Tests\Feature;

use App\Livewire\AdminSettings;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLogoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_a_logo(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);

        $file = UploadedFile::fake()->image('logo.png', 200, 200);

        Livewire::actingAs($admin)
            ->test(AdminSettings::class)
            ->set('site_name', 'Smart Market')
            ->set('logo', $file)
            ->call('save')
            ->assertHasNoErrors();

        $settings = SiteSetting::current();

        $this->assertNotNull($settings->logo_path, 'logo_path was not saved to the database');
        Storage::disk('public')->assertExists($settings->logo_path);

        echo "\nPASS: logo_path saved as: " . $settings->logo_path . "\n";
    }
}
