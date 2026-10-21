<?php

namespace Tests\Feature;

use App\Livewire\SellerProductForm;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** A seller taps harvest months on the product form; they show on the product page. */
class SellerHarvestCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_tapped_harvest_months_are_saved_and_shown_on_the_product_page(): void
    {
        Storage::fake('public');
        $this->seed([CategorySeeder::class, UserSeeder::class, ProductSeeder::class]);
        $seller = User::where('email', 'seller@smartmarket.ph')->firstOrFail();
        $honey = Product::where('name_en', 'Wild Forest Honey')->firstOrFail();

        $form = Livewire::actingAs($seller)->test(SellerProductForm::class, ['productId' => $honey->id]);
        foreach ([5, 6, 7, 8] as $m) {
            $form->call('cycleHarvestMonth', $m);            // in season
        }
        foreach ([9, 10] as $m) {
            $form->call('cycleHarvestMonth', $m)->call('cycleHarvestMonth', $m); // limited
        }
        $form->call('save')->assertHasNoErrors();

        $saved = $honey->harvestCalendar()->orderBy('month')->pluck('availability', 'month')->all();
        $this->assertSame([5 => 'in_season', 6 => 'in_season', 7 => 'in_season', 8 => 'in_season', 9 => 'limited', 10 => 'limited'], $saved);
        $this->assertTrue((bool) $honey->fresh()->seasonal);

        $this->withSession(['locale' => 'en'])->get(route('products.show', $honey))
            ->assertOk()->assertSee('In season')->assertSee('Limited');
    }
}
