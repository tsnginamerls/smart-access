<?php

namespace Tests\Feature;

use App\Livewire\AdminModerateAccount;
use App\Livewire\ProductGrid;
use App\Models\AccountSanction;
use App\Models\User;
use App\Services\AccountModeration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Feature\Concerns\MarketplaceFixtures;
use Tests\TestCase;

/**
 * Account management (panel revision): admins suspend, ban, remove and
 * reinstate buyers/sellers who break the Terms and Conditions.
 */
class AccountModerationTest extends TestCase
{
    use MarketplaceFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->withoutDefer();
    }

    public function test_a_suspended_seller_cannot_sign_in_and_their_products_disappear(): void
    {
        $seller = $this->seller();
        $this->product($seller, ['name_en' => 'Suspended Honey']);
        Livewire::test(ProductGrid::class)->assertSee('Suspended Honey');

        app(AccountModeration::class)->suspend($seller->user, now()->addDays(7), 'product_quality', 'Spoiled products delivered three times.', $this->admin());

        Livewire::test(ProductGrid::class)->assertDontSee('Suspended Honey');
        $this->post(route('login.post'), ['login' => $seller->user->email, 'password' => 'password'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertDatabaseHas('account_sanctions', ['user_id' => $seller->user_id, 'action' => 'suspend', 'violation' => 'product_quality']);
    }

    public function test_the_reason_is_shown_at_log_in_only_after_the_password_is_correct(): void
    {
        $buyer = $this->buyer(['phone' => '09170001111']);
        $reason = 'Five unpaid orders this week.';
        app(AccountModeration::class)->suspend($buyer, now()->addDays(7), 'order_abuse', $reason, $this->admin());

        app()->setLocale('bsy'); // what SetLocale gives a signed-out visitor
        $withReason = $buyer->fresh()->blockedMessage(withReason: true);
        $this->assertStringContainsString($reason, $withReason);

        // Correct password: the person proved who they are.
        $this->post(route('login.post'), ['login' => $buyer->email, 'password' => 'password'])
            ->assertSessionHasErrors(['login' => $withReason]);
        $this->assertGuest();

        // Wrong password: nothing about the account.
        $this->post(route('login.post'), ['login' => $buyer->email, 'password' => 'not-the-password'])
            ->assertSessionHasErrors(['login' => __('auth.login_invalid')]);

        // The OTP step answers anyone who types the number, so never the reason.
        $withoutReason = $buyer->fresh()->blockedMessage();
        $this->assertStringNotContainsString($reason, $withoutReason);
        $this->post(route('otp.send'), ['phone' => $buyer->phone])
            ->assertSessionHasErrors(['phone' => $withoutReason]);
    }

    public function test_a_signed_in_account_is_signed_out_on_its_next_request_once_banned(): void
    {
        $buyer = $this->buyer();
        $this->actingAs($buyer)->get(route('buyer.orders'))->assertOk();

        app(AccountModeration::class)->ban($buyer, 'fraud', 'Used stolen GCash accounts to pay.', $this->admin());

        $this->actingAs($buyer->fresh())->get(route('buyer.orders'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_suspension_that_has_ended_lets_the_person_back_in(): void
    {
        $buyer = $this->buyer();
        app(AccountModeration::class)->suspend($buyer, now()->addDay(), 'order_abuse', 'Five unpaid orders this week.', $this->admin());

        $this->travel(2)->days();

        $this->post(route('login.post'), ['login' => $buyer->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($buyer->fresh());
        $this->assertSame('active', $buyer->fresh()->account_status);
        $this->assertDatabaseHas('account_sanctions', ['user_id' => $buyer->id, 'action' => 'reinstate', 'automatic' => true]);
    }

    public function test_removed_accounts_keep_their_history_and_can_be_restored(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller);
        $order = $this->completedOrder($product, $this->buyer());
        $admin = $this->admin();

        app(AccountModeration::class)->remove($seller->user, 'duplicate_account', 'Second stall account of the same owner.', $admin);

        $this->assertSoftDeleted('users', ['id' => $seller->user_id]);
        $this->assertFalse($product->fresh()->isListed());
        $this->assertNotNull($order->items()->first()->seller->user, 'order history still names the removed seller');
        $this->get(route('sellers.profile', $seller))->assertNotFound();

        app(AccountModeration::class)->restore(User::withTrashed()->find($seller->user_id), 'Duplicate was a mistake — reviewed.', $admin);
        $this->assertTrue($product->fresh()->isListed());
    }

    public function test_admins_cannot_be_moderated(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        app(AccountModeration::class)->ban($this->admin(), 'other', 'Should not be possible at all.', $this->admin());
    }

    public function test_the_moderate_dialog_suspends_with_a_reason_and_violation(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer();

        Livewire::actingAs($admin)->test(AdminModerateAccount::class)
            ->call('open', $buyer->id, 'suspend')
            ->set('duration', '30')
            ->set('violation', 'harassment')
            ->set('reason', 'short')
            ->call('submit')
            ->assertHasErrors('reason')
            ->set('reason', 'Sent abusive messages to two sellers.')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertDispatched('account-moderated');

        $buyer->refresh();
        $this->assertTrue($buyer->isSuspended());
        $this->assertTrue($buyer->suspended_until->between(now()->addDays(29), now()->addDays(31)));
        $this->assertSame('Sent abusive messages to two sellers.', AccountSanction::where('user_id', $buyer->id)->latest('id')->first()->reason);
    }

    public function test_restricting_selling_hides_products_but_the_seller_can_still_sign_in(): void
    {
        $seller = $this->seller();
        $product = $this->product($seller);

        app(AccountModeration::class)->restrictSelling($seller, 'misrepresentation', 'Photos copied from the internet.', $this->admin());

        $this->assertFalse($product->fresh()->isListed());
        $this->actingAs($seller->user)->get(route('seller.dashboard'))->assertOk()->assertSee(__('account.restricted_title'));
    }

    public function test_the_api_refuses_a_token_to_a_banned_account(): void
    {
        $buyer = $this->buyer();
        app(AccountModeration::class)->ban($buyer, 'fraud', 'Confirmed fraud with fake payments.', $this->admin());

        $this->postJson('/api/auth/login', ['login' => $buyer->email, 'password' => 'password'])->assertForbidden();
    }

    public function test_the_account_actions_page_lists_sanctioned_accounts(): void
    {
        $admin = $this->admin();
        $buyer = $this->buyer(['name' => 'Pedro Penduko']);
        app(AccountModeration::class)->suspend($buyer, null, 'order_abuse', 'Repeated fake orders reported.', $admin);

        $this->actingAs($admin)->get(route('admin.accounts'))->assertOk()->assertSee('Pedro Penduko')->assertSee('Reinstate');
    }
}
