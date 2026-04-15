<?php

use App\Enums\ArtisanApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\SupportTicketStatus;
use App\Enums\UserRole;
use App\Models\ArtisanProfile;
use App\Models\Order;
use App\Models\ServiceCategory;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Orders\OrderWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('customer can register login logout and view profile', function () {
    $email = 'cust'.uniqid().'@test.com';

    $this->postJson('/api/v1/auth/register/customer', [
        'name' => 'Test Customer',
        'email' => $email,
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertCreated();

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $email,
        'password' => 'password',
    ])->assertOk();

    $token = $login->json('data.token');

    $this->getJson('/api/v1/auth/me', [
        'Authorization' => 'Bearer '.$token,
    ])->assertOk()->assertJsonPath('data.role', 'customer');

    $this->postJson('/api/v1/auth/logout', [
        'Authorization' => 'Bearer '.$token,
    ])->assertOk();
});

test('staff cannot login to mobile api', function () {
    $user = User::factory()->create([
        'role' => UserRole::Admin,
        'email' => 'admin'.uniqid().'@test.com',
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertStatus(403)
        ->assertJsonStructure(['message', 'data', 'errors']);
});

test('guest can list active categories', function () {
    ServiceCategory::factory()->create(['name' => 'Plumbing', 'is_active' => true]);

    $this->getJson('/api/v1/categories')->assertOk()->assertJsonStructure(['message', 'data', 'meta']);
});

test('customer can create order and artisan can complete it', function () {
    Storage::fake('public');

    $category = ServiceCategory::factory()->create(['is_active' => true]);

    $artisanUser = User::factory()->artisan()->create();
    $profile = ArtisanProfile::factory()->create([
        'user_id' => $artisanUser->id,
        'approval_status' => ArtisanApprovalStatus::Approved,
        'is_accepting_orders' => true,
    ]);
    $profile->serviceCategories()->attach($category->id);

    $cust = $this->postJson('/api/v1/auth/register/customer', [
        'name' => 'Buyer',
        'email' => 'buyer'.uniqid().'@test.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertCreated();

    $customerToken = $cust->json('data.token');

    $create = $this->postJson('/api/v1/customer/orders', [
        'service_category_id' => $category->id,
        'artisan_profile_id' => $profile->id,
        'description' => 'Fix leaking pipe',
        'address' => '123 Main St',
    ], [
        'Authorization' => 'Bearer '.$customerToken,
    ])->assertCreated();

    $orderId = $create->json('data.id');

    $artisanLogin = $this->postJson('/api/v1/auth/login', [
        'email' => $artisanUser->email,
        'password' => 'password',
    ])->assertOk();

    $artisanToken = $artisanLogin->json('data.token');

    $this->postJson("/api/v1/artisan/orders/{$orderId}/accept", [], [
        'Authorization' => 'Bearer '.$artisanToken,
    ])->assertOk()->assertJsonPath('data.status', 'accepted');

    $this->postJson("/api/v1/artisan/orders/{$orderId}/start", [], [
        'Authorization' => 'Bearer '.$artisanToken,
    ])->assertOk()->assertJsonPath('data.status', 'in_progress');

    $this->postJson("/api/v1/artisan/orders/{$orderId}/complete", [
        'completion_notes' => 'Done',
    ], [
        'Authorization' => 'Bearer '.$artisanToken,
    ])->assertOk()->assertJsonPath('data.status', 'completed');

    $this->postJson("/api/v1/customer/orders/{$orderId}/reviews", [
        'rating' => 5,
        'comment' => 'Great work',
    ], [
        'Authorization' => 'Bearer '.$customerToken,
    ])->assertCreated();
});

test('customer can upload order attachments', function () {
    Storage::fake('public');

    $category = ServiceCategory::factory()->create(['is_active' => true]);

    $cust = $this->postJson('/api/v1/auth/register/customer', [
        'name' => 'Buyer',
        'email' => 'buyer'.uniqid().'@test.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertCreated();

    $customerToken = $cust->json('data.token');

    $create = $this->postJson('/api/v1/customer/orders', [
        'service_category_id' => $category->id,
        'description' => 'Need help',
    ], [
        'Authorization' => 'Bearer '.$customerToken,
    ])->assertCreated();

    $orderId = $create->json('data.id');

    $file = UploadedFile::fake()->image('issue.jpg');

    $this->postJson("/api/v1/customer/orders/{$orderId}/attachments", [
        'images' => [$file],
    ], [
        'Authorization' => 'Bearer '.$customerToken,
    ])->assertCreated();
});

test('customer can create support ticket and message thread', function () {
    $cust = $this->postJson('/api/v1/auth/register/customer', [
        'name' => 'Buyer',
        'email' => 'buyer'.uniqid().'@test.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertCreated();

    $token = $cust->json('data.token');

    $ticket = $this->postJson('/api/v1/customer/support/tickets', [
        'subject' => 'Help',
        'message' => 'I need assistance',
    ], [
        'Authorization' => 'Bearer '.$token,
    ])->assertCreated()->json('data');

    $ticketId = $ticket['id'];

    $this->getJson("/api/v1/customer/support/tickets/{$ticketId}/messages", [
        'Authorization' => 'Bearer '.$token,
    ])->assertOk();

    $this->postJson("/api/v1/customer/support/tickets/{$ticketId}/messages", [
        'message' => 'Follow up',
    ], [
        'Authorization' => 'Bearer '.$token,
    ])->assertCreated();
});

test('notifications unread count is available', function () {
    $cust = $this->postJson('/api/v1/auth/register/customer', [
        'name' => 'Buyer',
        'email' => 'buyer'.uniqid().'@test.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertCreated();

    $token = $cust->json('data.token');

    $this->getJson('/api/v1/notifications/unread-count', [
        'Authorization' => 'Bearer '.$token,
    ])->assertOk()->assertJsonStructure(['message', 'data' => ['unread_count']]);
});

test('artisan cannot access customer-only routes', function () {
    $category = ServiceCategory::factory()->create(['is_active' => true]);

    $artisanUser = User::factory()->artisan()->create();
    ArtisanProfile::factory()->create([
        'user_id' => $artisanUser->id,
        'approval_status' => ArtisanApprovalStatus::Approved,
        'is_accepting_orders' => true,
    ])->serviceCategories()->attach($category->id);

    $login = $this->postJson('/api/v1/auth/login', [
        'email' => $artisanUser->email,
        'password' => 'password',
    ])->assertOk();

    $token = $login->json('data.token');

    $this->getJson('/api/v1/customer/orders', [
        'Authorization' => 'Bearer '.$token,
    ])->assertForbidden()
        ->assertJsonStructure(['message', 'data', 'errors']);
});

test('customer cannot reply on closed support ticket', function () {
    $cust = $this->postJson('/api/v1/auth/register/customer', [
        'name' => 'Buyer',
        'email' => 'buyer'.uniqid().'@test.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertCreated();

    $token = $cust->json('data.token');

    $ticket = $this->postJson('/api/v1/customer/support/tickets', [
        'subject' => 'Help',
        'message' => 'I need assistance',
    ], [
        'Authorization' => 'Bearer '.$token,
    ])->assertCreated()->json('data');

    SupportTicket::query()->whereKey($ticket['id'])->update([
        'status' => SupportTicketStatus::Closed,
    ]);

    $this->postJson("/api/v1/customer/support/tickets/{$ticket['id']}/messages", [
        'message' => 'Trying after close',
    ], [
        'Authorization' => 'Bearer '.$token,
    ])->assertForbidden()
        ->assertJsonStructure(['message', 'data', 'errors']);
});

test('mark notification read with unknown id returns not found envelope', function () {
    $cust = $this->postJson('/api/v1/auth/register/customer', [
        'name' => 'Buyer',
        'email' => 'buyer'.uniqid().'@test.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertCreated();

    $token = $cust->json('data.token');

    $this->postJson('/api/v1/notifications/aaaaaaaa-bbbb-4ccc-dddd-eeeeeeeeeeee/read', [], [
        'Authorization' => 'Bearer '.$token,
    ])->assertNotFound()
        ->assertJsonStructure(['message', 'data', 'errors']);
});

test('second artisan cannot accept same open order after first claims it', function () {
    $category = ServiceCategory::factory()->create(['is_active' => true]);

    $customer = User::factory()->customer()->create();

    $order = Order::factory()->create([
        'customer_id' => $customer->id,
        'service_category_id' => $category->id,
        'artisan_profile_id' => null,
        'status' => OrderStatus::Pending,
    ]);

    $artisanA = User::factory()->artisan()->create();
    $profileA = ArtisanProfile::factory()->create([
        'user_id' => $artisanA->id,
        'approval_status' => ArtisanApprovalStatus::Approved,
        'is_accepting_orders' => true,
    ]);
    $profileA->serviceCategories()->attach($category->id);

    $artisanB = User::factory()->artisan()->create();
    $profileB = ArtisanProfile::factory()->create([
        'user_id' => $artisanB->id,
        'approval_status' => ArtisanApprovalStatus::Approved,
        'is_accepting_orders' => true,
    ]);
    $profileB->serviceCategories()->attach($category->id);

    $orders = app(OrderWorkflowService::class);

    $orders->accept($artisanA, $order);

    try {
        $orders->accept($artisanB, $order->fresh());
        expect(false)->toBeTrue('Expected HttpResponseException');
    } catch (HttpResponseException $e) {
        expect($e->getResponse()->getStatusCode())->toBe(409);
        $body = json_decode($e->getResponse()->getContent(), true);
        expect($body)->toHaveKeys(['message', 'data', 'errors']);
        expect($body['data'])->toBeNull();
    }
});
