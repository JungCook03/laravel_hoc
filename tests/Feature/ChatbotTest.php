<?php

use App\Ai\Agents\SupportBot;
use App\Ai\Tools\LookupMyOrders;
use App\Models\Order;
use App\Models\User;
use Laravel\Ai\Tools\Request as ToolRequest;

beforeEach(function () {
    config(['ai.default' => 'gemini', 'ai.providers.gemini.key' => 'test-key']);
});

test('guests cannot use the chatbot', function () {
    $this->postJson(route('chatbot.ask'), ['message' => 'Xin chào'])->assertUnauthorized();
});

test('the AI reply is returned and the conversation is remembered', function () {
    SupportBot::fake(['Shop có bán điện thoại bạn nhé.']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('chatbot.ask'), ['message' => 'Shop có bán điện thoại không?'])
        ->assertOk()
        ->assertJson(['reply' => 'Shop có bán điện thoại bạn nhé.']);

    SupportBot::assertPrompted('Shop có bán điện thoại không?');

    $this->actingAs($user)
        ->getJson(route('chatbot.history'))
        ->assertOk()
        ->assertJson(['messages' => [
            ['sender' => 'user', 'text' => 'Shop có bán điện thoại không?'],
            ['sender' => 'bot', 'text' => 'Shop có bán điện thoại bạn nhé.'],
        ]]);
});

test('a user never sees another user conversation history', function () {
    SupportBot::fake(['Trả lời riêng tư']);
    $owner = User::factory()->create();

    $this->actingAs($owner)->postJson(route('chatbot.ask'), ['message' => 'Bí mật']);

    $this->actingAs(User::factory()->create())
        ->getJson(route('chatbot.history'))
        ->assertOk()
        ->assertExactJson(['messages' => []]);
});

test('it falls back to keyword replies when no API key is configured', function () {
    config(['ai.providers.gemini.key' => null]);
    SupportBot::fake();

    $this->actingAs(User::factory()->create())
        ->postJson(route('chatbot.ask'), ['message' => 'Hướng dẫn thanh toán'])
        ->assertOk()
        ->assertJson(['fallback' => true])
        ->assertJsonPath('reply', fn (string $reply): bool => str_contains($reply, 'COD'));

    SupportBot::assertNeverPrompted();
});

test('it falls back to keyword replies when the AI provider fails', function () {
    SupportBot::fake(fn () => throw new RuntimeException('quota exceeded'));

    $this->actingAs(User::factory()->create())
        ->postJson(route('chatbot.ask'), ['message' => 'Hướng dẫn thanh toán'])
        ->assertOk()
        ->assertJson(['fallback' => true])
        ->assertJsonMissing(['reply' => 'quota exceeded']);
});

test('messages longer than 500 characters are rejected', function () {
    SupportBot::fake();

    $this->actingAs(User::factory()->create())
        ->postJson(route('chatbot.ask'), ['message' => str_repeat('a', 501)])
        ->assertUnprocessable();

    SupportBot::assertNeverPrompted();
});

test('a user can send at most 10 messages per minute', function () {
    SupportBot::fake(array_fill(0, 10, 'ok'));
    $user = User::factory()->create();

    foreach (range(1, 10) as $attempt) {
        $this->actingAs($user)->postJson(route('chatbot.ask'), ['message' => 'Xin chào'])->assertOk();
    }

    $this->actingAs($user)->postJson(route('chatbot.ask'), ['message' => 'Xin chào'])->assertTooManyRequests();
});

test('the order lookup tool only returns the customer own orders', function () {
    $customer = User::factory()->create();
    $otherOrder = Order::factory()->create(['user_id' => User::factory()->create()->id]);
    $ownOrder = Order::factory()->create(['user_id' => $customer->id]);

    $tool = new LookupMyOrders($customer);

    expect((string) $tool->handle(new ToolRequest(['order_id' => $otherOrder->id])))
        ->toContain("Không tìm thấy đơn #{$otherOrder->id}");

    expect((string) $tool->handle(new ToolRequest(['order_id' => $ownOrder->id])))
        ->toContain("Đơn #{$ownOrder->id}");
});
