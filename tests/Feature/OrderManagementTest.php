<?php

use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('order detail shows the customer contact info', function () {
    $editor = User::factory()->create(['role' => 'editor']);
    $customer = User::factory()->create(['role' => 'user']);
    $customer->profile()->create(['phone' => '0901234567', 'address' => '12 Lê Lợi, Quận 1']);
    $order = Order::factory()->create(['user_id' => $customer->id, 'status' => 'pending']);

    $this->actingAs($editor)->get(route('orders.show', $order))
        ->assertOk()
        ->assertSee($customer->email)
        ->assertSee('0901234567')
        ->assertSee('12 Lê Lợi, Quận 1');
});

test('changing the order status emails the customer', function () {
    Mail::fake();
    $editor = User::factory()->create(['role' => 'editor']);
    $customer = User::factory()->create(['role' => 'user']);
    $order = Order::factory()->create(['user_id' => $customer->id, 'status' => 'pending']);

    $this->actingAs($editor)
        ->put(route('orders.update', $order), ['status' => 'cancelled'])
        ->assertRedirect(route('orders.index'));

    expect($order->fresh()->status)->toBe('cancelled');
    Mail::assertSent(OrderStatusUpdatedMail::class, fn (OrderStatusUpdatedMail $mail) => $mail->hasTo($customer->email)
        && $mail->oldStatus === 'pending');
});

test('orders can be filtered by date range and status', function () {
    $editor = User::factory()->create(['role' => 'editor']);
    $customer = User::factory()->create(['role' => 'user']);
    $inRange = Order::factory()->create(['user_id' => $customer->id, 'status' => 'pending', 'created_at' => '2026-12-05 10:00']);
    $outOfRange = Order::factory()->create(['user_id' => $customer->id, 'status' => 'pending', 'created_at' => '2026-11-01 10:00']);
    $wrongStatus = Order::factory()->create(['user_id' => $customer->id, 'status' => 'completed', 'created_at' => '2026-12-05 11:00']);

    $orders = $this->actingAs($editor)
        ->get(route('orders.index', ['from_date' => '2026-12-01', 'to_date' => '2026-12-10', 'status' => 'pending']))
        ->assertOk()
        ->viewData('orders');

    expect($orders->pluck('id')->all())->toBe([$inRange->id]);
});
