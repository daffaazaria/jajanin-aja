<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_suspend_and_unsuspend_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $admin->forceFill([
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->patch(route('admin.users.suspend', $buyer), ['reason' => 'Pelanggaran aturan.'])
            ->assertRedirect();

        $this->assertTrue($buyer->fresh()->is_suspended);
        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $admin->id,
            'action' => 'user.suspend',
            'subject_id' => $buyer->id,
        ]);

        $this->patch(route('admin.users.unsuspend', $buyer))
            ->assertRedirect();
        $this->assertFalse($buyer->fresh()->is_suspended);
    }

    public function test_suspended_user_cannot_login(): void
    {
        $buyer = User::factory()->create([
            'role' => 'buyer',
            'password' => 'password',
            'is_suspended' => true,
            'suspension_reason' => 'Pelanggaran.',
        ]);

        $this->post('/login', [
            'email' => $buyer->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
    }

    public function test_buyer_can_report_review_and_admin_can_hide_it(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $reviewer = User::factory()->create(['role' => 'buyer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $restaurant = Restaurant::factory()->create();
        $order = Order::query()->create([
            'user_id' => $reviewer->id,
            'restaurant_id' => $restaurant->id,
            'order_number' => 'JAJ-ADMIN-REVIEW',
            'buyer_name' => $reviewer->name,
            'buyer_email' => $reviewer->email,
            'status' => 'completed',
            'payment_status' => 'paid',
            'subtotal' => 15000,
            'total' => 15000,
        ]);
        $review = RestaurantReview::query()->create([
            'order_id' => $order->id,
            'user_id' => $reviewer->id,
            'restaurant_id' => $restaurant->id,
            'rating' => 1,
            'comment' => 'Ulasan kasar.',
            'moderation_status' => 'visible',
        ]);

        $this->actingAs($buyer)
            ->post(route('reviews.report', $review), ['reason' => 'Mengandung kata kasar.'])
            ->assertRedirect();

        $this->assertDatabaseHas('review_reports', [
            'review_id' => $review->id,
            'user_id' => $buyer->id,
            'status' => 'pending',
        ]);

        $admin->forceFill([
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();
        $report = $review->reports()->firstOrFail();
        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->patch(route('admin.reviews.resolve', $report), [
                'action' => 'hide',
                'reason' => 'Melanggar aturan.',
            ])
            ->assertRedirect();

        $this->assertSame('hidden', $review->fresh()->moderation_status);
    }

    public function test_admin_can_create_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->forceFill([
            'google2fa_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($admin)
            ->withSession(['two_factor_passed' => true])
            ->post(route('admin.categories.store'), ['name' => 'Makanan Baru'])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', [
            'name' => 'Makanan Baru',
            'slug' => 'makanan-baru',
        ]);
        $this->assertDatabaseHas('admin_audit_logs', [
            'admin_id' => $admin->id,
            'action' => 'category.create',
        ]);
    }
}
