<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Logo upload goes through a plain HTML form POST (AdminSettingsController),
 * not Livewire — see that controller's docblock for why. This test exercises
 * the real route with a real HTTP request, the same way the browser does.
 */
class AdminLogoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_a_logo(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $file = UploadedFile::fake()->image('logo.png', 200, 200);

        $response = $this->actingAs($admin)
            ->post(route('admin.settings.logo.upload'), ['logo' => $file]);

        $response->assertRedirect(route('admin.settings'));
        $response->assertSessionHasNoErrors();

        $settings = SiteSetting::current();
        $this->assertNotNull($settings->logo_path, 'logo_path was not saved to the database');
        Storage::disk('public')->assertExists($settings->logo_path);

        echo "\nPASS: logo_path saved as: " . $settings->logo_path . "\n";
    }

    public function test_uploading_a_new_logo_deletes_the_old_one(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $oldPath = UploadedFile::fake()->image('old-logo.png')->store('branding', 'public');
        SiteSetting::current()->update(['logo_path' => $oldPath]);

        $newFile = UploadedFile::fake()->image('new-logo.png');
        $this->actingAs($admin)->post(route('admin.settings.logo.upload'), ['logo' => $newFile]);

        Storage::disk('public')->assertMissing($oldPath);
        $this->assertNotEquals($oldPath, SiteSetting::current()->logo_path);
    }

    public function test_non_image_upload_is_rejected(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $file = UploadedFile::fake()->create('not-an-image.pdf', 100);

        $response = $this->actingAs($admin)->post(route('admin.settings.logo.upload'), ['logo' => $file]);

        $response->assertSessionHasErrors('logo');
        $this->assertNull(SiteSetting::current()->logo_path);
    }

    public function test_a_non_admin_cannot_upload_a_logo(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $file = UploadedFile::fake()->image('logo.png');

        $response = $this->actingAs($buyer)->post(route('admin.settings.logo.upload'), ['logo' => $file]);

        $response->assertForbidden();
    }
}
