<?php

namespace Tests\Feature;

use App\Models\Queue;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Machine;
use App\Models\MachineUsage;
use App\Models\SystemSetting;
use App\Services\QueueAutomationService;
use App\Services\NotificationService;
use App\Services\StampRewardService;
use App\Services\ActivityLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;


class TestWB_TransaksiTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(): User
    {
        return User::factory()->create([
            'name' => 'Testing Customer',
            'username' => fake()->unique()->userName(),
            'role' => 'customer',
            'is_active' => true,
            'requires_email_verification' => false,
        ]);
    }

    private function createService(
        string $type = 'regular',
        string $name = 'Cuci',
        float $price = 15000
    ): Service {
        return Service::create([
            'type' => $type,
            'name' => $name,
            'price' => $price,
            'is_active' => true,
        ]);
    }

    private function transactionData(Service $service, float $weight): array
    {
        return [
            'service_type' => $service->type,
            'service_id' => $service->id,
            'weight' => $weight,
            'notes' => 'Pengujian White Box',
        ];
    }
    private function createCoinTransaction(
    User $customer,
    Service $service,
    string $status = 'pending',
    string $paymentStatus = 'unpaid'
): Transaction {
    return Transaction::create([
        'transaction_code' => 'TRX-' . fake()->unique()->numerify('######'),
        'user_id' => $customer->id,
        'service_id' => $service->id,
        'weight_input' => 5,
        'subtotal' => 20000,
        'total_amount' => 20000,
        'payment_status' => $paymentStatus,
        'status' => $status,
    ]);
}

    /**
     * WB 008
     * Memastikan subtotal transaksi tetap tersimpan
     * meskipun harga layanan diubah setelah transaksi dibuat.
     */
    public function test_wb_008_transaction_keeps_original_price_after_service_price_update(): void
    {
        $customer = $this->createCustomer();
        $service = $this->createService();

        $this->actingAs($customer)
            ->post(
                route('customer.transactions.store'),
                $this->transactionData($service, 10)
            )
            ->assertSessionHasNoErrors();

        $transaction = Transaction::firstOrFail();

        // Harga layanan diubah setelah transaksi tersimpan.
        $service->update(['price' => 25000]);

        $this->assertEquals('30000.00', $transaction->fresh()->subtotal);
        $this->assertEquals('25000.00', $service->fresh()->price);
    }

    /**
     * WB 009
     * Berat 10 kg dihitung menjadi 2 paket.
     * Harga per paket Rp15.000, sehingga subtotal Rp30.000.
     */
    public function test_wb_009_regular_laundry_price_calculation_for_10_kg(): void
    {
        $customer = $this->createCustomer();
        $service = $this->createService();

        $this->actingAs($customer)
            ->post(
                route('customer.transactions.store'),
                $this->transactionData($service, 10)
            )
            ->assertSessionHasNoErrors();

        $transaction = Transaction::firstOrFail();

        $this->assertEquals('30000.00', $transaction->subtotal);
    }

    /**
     * WB 010
     * Berat tepat 8 kg dihitung menjadi 1 paket.
     * Subtotal yang diharapkan adalah Rp15.000.
     */
    public function test_wb_010_regular_laundry_price_calculation_for_exactly_8_kg(): void
    {
        $customer = $this->createCustomer();
        $service = $this->createService();

        $this->actingAs($customer)
            ->post(
                route('customer.transactions.store'),
                $this->transactionData($service, 8)
            )
            ->assertSessionHasNoErrors();

        $transaction = Transaction::firstOrFail();

        $this->assertEquals('15000.00', $transaction->subtotal);
    }

    /**
     * WB 011
     * Berat laundry koin lebih dari 8 kg harus ditolak.
     */
    public function test_wb_011_coin_laundry_rejects_weight_above_8_kg(): void
    {
        $customer = $this->createCustomer();
        $service = $this->createService(
            type: 'coin',
            name: 'Cuci Saja',
            price: 10000
        );

        $response = $this->actingAs($customer)
            ->from(route('customer.transactions.create'))
            ->post(
                route('customer.transactions.store'),
                $this->transactionData($service, 8.5)
            );

        $response->assertSessionHasErrors('weight');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('queues', 0);
    }

    /**
     * WB 013
     * Memastikan transaksi koin yang berhasil disimpan
     * menghasilkan antrean dengan nomor antrean pertama.
     */
    public function test_wb_013_coin_transaction_creates_queue_after_transaction(): void
    {
        $customer = $this->createCustomer();
        $service = $this->createService(
            type: 'coin',
            name: 'Cuci Saja',
            price: 10000
        );

        $this->actingAs($customer)
            ->post(
                route('customer.transactions.store'),
                $this->transactionData($service, 5)
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('queues', 1);

        $transaction = Transaction::firstOrFail();
        $queue = Queue::firstOrFail();

        $this->assertEquals($transaction->id, $queue->transaction_id);
        $this->assertEquals(1, $queue->queue_number);
        $this->assertEquals('washer', $queue->stage);
        $this->assertEquals('waiting', $queue->status);
    }

public function test_wb_001_customer_registration_with_valid_data(): void
{
    $response = $this->post(route('register.store'), [
        'name' => 'Testing Customer',
        'username' => 'customerbaru',
        'email' => 'customerbaru@example.com',
        'phone' => '081234567890',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('verification.notice'));

    $this->assertDatabaseHas('users', [
        'name' => 'Testing Customer',
        'username' => 'customerbaru',
        'email' => 'customerbaru@example.com',
        'role' => 'customer',
        'requires_email_verification' => true,
        'stamps' => 0,
        'free_wash_balance' => 0,
    ]);

    $user = User::where('username', 'customerbaru')->firstOrFail();

    $this->assertNull($user->email_verified_at);
    $this->assertTrue(
        \Illuminate\Support\Facades\Hash::check(
            'password123',
            $user->password
        )
    );
}

public function test_wb_002_registration_rejects_duplicate_username(): void
{
    $existingUser = User::factory()->create([
        'name' => 'Existing Customer',
        'username' => 'customerlama',
        'email' => 'customerlama@example.com',
        'role' => 'customer',
    ]);

    $response = $this->from('/register')->post(route('register.store'), [
        'name' => 'New Customer',
        'username' => 'customerlama',
        'email' => 'customerbaru@example.com',
        'phone' => '081234567890',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect('/register');
    $response->assertSessionHasErrors([
        'username' => 'Username sudah digunakan.',
    ]);

    $this->assertDatabaseCount('users', 1);

    $this->assertDatabaseMissing('users', [
        'email' => 'customerbaru@example.com',
    ]);
}

public function test_wb_003_customer_login_with_valid_credentials(): void
{
    $customer = User::factory()->create([
        'name' => 'Testing Login',
        'username' => 'customerlogin',
        'email' => 'customerlogin@example.com',
        'password' => \Illuminate\Support\Facades\Hash::make('password123'),
        'role' => 'customer',
        'is_active' => true,
        'requires_email_verification' => false,
    ]);

    $response = $this->post(route('login.process'), [
        'username' => 'customerlogin',
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('customer.dashboard'));

    $this->assertAuthenticatedAs($customer);
}

public function test_wb_004_customer_login_with_wrong_password(): void
{
    $customer = User::factory()->create([
        'name' => 'Testing Login',
        'username' => 'customerlogin',
        'email' => 'customerlogin@example.com',
        'password' => \Illuminate\Support\Facades\Hash::make('password123'),
        'role' => 'customer',
        'is_active' => true,
        'requires_email_verification' => false,
    ]);

    $response = $this->from('/login')->post(route('login.process'), [
        'username' => 'customerlogin',
        'password' => 'passwordsalah',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('username');

    $this->assertGuest();
}
public function test_wb_005_cashier_cannot_access_customer_dashboard(): void
{
    $cashier = User::factory()->create([
        'username' => 'cashierakses',
        'role' => 'cashier',
        'is_active' => true,
    ]);

    $response = $this->actingAs($cashier)
        ->get(route('customer.dashboard'));

    $response->assertForbidden();

    $this->assertAuthenticatedAs($cashier);
}
public function test_wb_006_customer_can_view_active_services_by_type(): void
{
    $customer = $this->createCustomer();

    $regular = $this->createService(
        'regular',
        'Cuci Reguler',
        15000
    );

    $coin = $this->createService(
        'coin',
        'Cuci Saja',
        10000
    );

    $inactive = Service::create([
        'type' => 'regular',
        'name' => 'Layanan Nonaktif',
        'price' => 20000,
        'is_active' => false,
    ]);

    $response = $this->actingAs($customer)
        ->get(route('customer.prices.index'));

    $response->assertOk()
        ->assertViewIs('customer.prices.index')
        ->assertViewHas('regularServices', function ($services) use ($regular) {
            return $services->contains('id', $regular->id);
        })
        ->assertViewHas('coinServices', function ($services) use ($coin) {
            return $services->contains('id', $coin->id);
        });

    $this->assertDatabaseMissing('services', [
        'id' => $inactive->id,
        'is_active' => true,
    ]);

    $response->assertViewHas('regularServices', function ($services) use ($inactive) {
        return !$services->contains('id', $inactive->id);
    });
}
public function test_wb_007_owner_can_update_service_price(): void
{
    $owner = User::factory()->create([
        'username' => 'ownerupdate',
        'role' => 'owner',
        'is_active' => true,
    ]);

    $service = $this->createService(
        'regular',
        'Cuci Reguler',
        15000
    );

    $this->mock(ActivityLogService::class, function ($mock) {
        $mock->shouldReceive('record')->once();
    });

    $response = $this->actingAs($owner)
        ->put(route('owner.services.update', $service->id), [
            'name' => 'Cuci Reguler',
            'type' => 'regular',
            'price' => 25000,
        ]);

    $response->assertRedirect(route('owner.services.index'));

    $this->assertDatabaseHas('services', [
        'id' => $service->id,
        'name' => 'Cuci Reguler',
        'type' => 'regular',
        'price' => 25000,
    ]);
}

public function test_wb_012_owner_can_filter_transactions_by_status(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService();

    $pendingTransaction = $this->createCoinTransaction(
        $customer,
        $service,
        'pending',
        'unpaid'
    );

    $completedTransaction = $this->createCoinTransaction(
        $customer,
        $service,
        'completed',
        'paid'
    );

    $owner = User::factory()->create([
        'name' => 'Testing Owner',
        'username' => fake()->unique()->userName(),
        'role' => 'owner',
        'is_active' => true,
    ]);

    $response = $this->actingAs($owner)
        ->get(route('owner.transactions.index', [
            'status' => 'pending',
        ]));

    $response->assertOk();

    $response->assertViewHas('transactions', function ($transactions) use (
        $pendingTransaction,
        $completedTransaction
    ) {
        $ids = $transactions->getCollection()->pluck('id')->all();

        return in_array($pendingTransaction->id, $ids)
            && !in_array($completedTransaction->id, $ids);
    });
}

public function test_wb_014_queue_is_dispatched_in_fifo_order(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService('coin', 'Cuci Kering', 20000);

    $transaction1 = $this->createCoinTransaction($customer, $service);
    $transaction2 = $this->createCoinTransaction($customer, $service);

    $queue1 = Queue::create([
        'transaction_id' => $transaction1->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'washer',
        'status' => 'waiting',
    ]);

    $queue2 = Queue::create([
        'transaction_id' => $transaction2->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 2,
        'stage' => 'washer',
        'status' => 'waiting',
    ]);

    $machine1 = Machine::create([
    'machine_code' => 'W-001',
    'type' => 'washer',
    'capacity' => 8,
    'status' => 'available',
]);

$machine2 = Machine::create([
    'machine_code' => 'W-002',
    'type' => 'washer',
    'capacity' => 8,
    'status' => 'available',
]);

    $this->mock(NotificationService::class, function ($mock) {
        $mock->shouldReceive('sendOnce')->zeroOrMoreTimes();
        $mock->shouldReceive('sendToRoleSafely')->zeroOrMoreTimes();
    });

    $dispatched = app(QueueAutomationService::class)
        ->dispatchAvailableMachines('washer');

    $this->assertEquals(2, $dispatched);

    $this->assertDatabaseHas('queues', [
    'id' => $queue1->id,
    'status' => 'called',
    'machine_id' => $machine1->id,
]);

$this->assertDatabaseHas('queues', [
    'id' => $queue2->id,
    'status' => 'called',
    'machine_id' => $machine2->id,
]);
}

public function test_wb_015_available_machine_is_allocated_to_waiting_queue(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService('coin', 'Cuci Kering', 20000);

    $transaction = $this->createCoinTransaction($customer, $service);

    $queue = Queue::create([
        'transaction_id' => $transaction->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'washer',
        'status' => 'waiting',
    ]);

    $machine = Machine::create([
        'machine_code' => 'W-003',
        'type' => 'washer',
        'capacity' => 8,
        'status' => 'available',
    ]);

    $this->mock(NotificationService::class, function ($mock) {
        $mock->shouldReceive('sendOnce')->zeroOrMoreTimes();
        $mock->shouldReceive('sendToRoleSafely')->zeroOrMoreTimes();
    });

    $dispatched = app(QueueAutomationService::class)
        ->dispatchAvailableMachines('washer');

    $this->assertEquals(1, $dispatched);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'machine_id' => $machine->id,
        'status' => 'called',
    ]);

    $this->assertDatabaseHas('machines', [
        'id' => $machine->id,
        'status' => 'reserved',
    ]);
}

public function test_wb_016_queue_remains_waiting_when_all_machines_are_in_use(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService('coin', 'Cuci Kering', 20000);

    $transaction = $this->createCoinTransaction($customer, $service);

    $queue = Queue::create([
        'transaction_id' => $transaction->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'washer',
        'status' => 'waiting',
    ]);

    Machine::create([
        'machine_code' => 'W-004',
        'type' => 'washer',
        'capacity' => 8,
        'status' => 'in_use',
    ]);

    $dispatched = app(QueueAutomationService::class)
        ->dispatchAvailableMachines('washer');

    $this->assertEquals(0, $dispatched);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'status' => 'waiting',
        'machine_id' => null,
    ]);
}

public function test_wb_017_broken_machine_is_not_allocated(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService('coin', 'Cuci Kering', 20000);

    $transaction = $this->createCoinTransaction($customer, $service);

    $queue = Queue::create([
        'transaction_id' => $transaction->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'washer',
        'status' => 'waiting',
    ]);

    $machine = Machine::create([
        'machine_code' => 'W-005',
        'type' => 'washer',
        'capacity' => 8,
        'status' => 'broken',
    ]);

    $this->mock(NotificationService::class, function ($mock) {
        $mock->shouldReceive('sendOnce')->zeroOrMoreTimes();
        $mock->shouldReceive('sendToRoleSafely')->zeroOrMoreTimes();
    });

    $dispatched = app(QueueAutomationService::class)
        ->dispatchAvailableMachines('washer');

    $this->assertEquals(0, $dispatched);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'status' => 'waiting',
        'machine_id' => null,
    ]);

    $this->assertDatabaseHas('machines', [
        'id' => $machine->id,
        'status' => 'broken',
    ]);
}
public function test_wb_018_unconfirmed_queue_is_skipped_after_timeout(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService('coin', 'Cuci Saja', 10000);

    $transaction = $this->createCoinTransaction(
        $customer,
        $service
    );

    $machine = Machine::create([
        'machine_code' => 'W-018',
        'type' => 'washer',
        'capacity' => 8,
        'status' => 'reserved',
    ]);

    $queue = Queue::create([
        'transaction_id' => $transaction->id,
        'machine_id' => $machine->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'washer',
        'status' => 'called',
        'confirmation_required' => true,
        'called_at' => now()->subMinutes(6),
        'confirmation_deadline_at' => now()->subMinute(),
    ]);

    $this->mock(NotificationService::class, function ($mock) {
        $mock->shouldReceive('sendOnce')->zeroOrMoreTimes();
        $mock->shouldReceive('sendToRoleSafely')->zeroOrMoreTimes();
    });

    $expiredCount = app(QueueAutomationService::class)
        ->expireUnconfirmedQueues();

    $this->assertEquals(1, $expiredCount);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'status' => 'skipped',
        'confirmation_required' => false,
        'skip_reason' => 'Pelanggan tidak datang dalam batas waktu 5 menit.',
    ]);

    $this->assertNotNull($queue->fresh()->skipped_at);

    $this->assertDatabaseHas('machines', [
        'id' => $machine->id,
        'status' => 'available',
    ]);
}
public function test_wb_019_cuci_kering_queue_is_recreated_after_timeout(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService('coin', 'Cuci Kering', 20000);

    $transaction = $this->createCoinTransaction(
        $customer,
        $service
    );

    $machine = Machine::create([
        'machine_code' => 'W-019',
        'type' => 'washer',
        'capacity' => 8,
        'status' => 'reserved',
    ]);

    $queue = Queue::create([
        'transaction_id' => $transaction->id,
        'machine_id' => $machine->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'washer',
        'status' => 'called',
        'confirmation_required' => true,
        'called_at' => now()->subMinutes(6),
        'confirmation_deadline_at' => now()->subMinute(),
    ]);

    $this->mock(NotificationService::class, function ($mock) {
        $mock->shouldReceive('sendOnce')->zeroOrMoreTimes();
        $mock->shouldReceive('sendToRoleSafely')->zeroOrMoreTimes();
    });

    $expiredCount = app(QueueAutomationService::class)
        ->expireUnconfirmedQueues();

    $this->assertEquals(1, $expiredCount);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'status' => 'skipped',
    ]);

    $this->assertDatabaseHas('queues', [
        'transaction_id' => $transaction->id,
        'stage' => 'washer',
        'status' => 'waiting',
    ]);
}
public function test_wb_020_expired_washer_usage_creates_dryer_queue(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService('coin', 'Cuci Kering', 20000);

    $transaction = $this->createCoinTransaction(
        $customer,
        $service
    );

    $machine = Machine::create([
        'machine_code' => 'W-020',
        'type' => 'washer',
        'capacity' => 8,
        'status' => 'in_use',
    ]);

    $queue = Queue::create([
        'transaction_id' => $transaction->id,
        'machine_id' => $machine->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'washer',
        'status' => 'in_progress',
        'confirmation_required' => false,
        'started_at' => now()->subMinutes(31),
    ]);

    $usage = MachineUsage::create([
        'queue_id' => $queue->id,
        'machine_id' => $machine->id,
        'started_at' => now()->subMinutes(31),
        'duration_minutes' => 30,
        'estimated_end_at' => now()->subMinute(),
        'status' => 'in_progress',
    ]);

    $this->mock(NotificationService::class, function ($mock) {
        $mock->shouldReceive('sendOnce')->zeroOrMoreTimes();
        $mock->shouldReceive('sendToRoleSafely')->zeroOrMoreTimes();
    });

    $completedCount = app(QueueAutomationService::class)
        ->completeExpiredUsages();

    $this->assertEquals(1, $completedCount);

    $this->assertDatabaseHas('machine_usages', [
        'id' => $usage->id,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('transactions', [
        'id' => $transaction->id,
        'status' => 'processing',
    ]);

    $this->assertDatabaseHas('machines', [
        'id' => $machine->id,
        'status' => 'available',
    ]);

    $this->assertDatabaseHas('queues', [
        'transaction_id' => $transaction->id,
        'stage' => 'dryer',
        'status' => 'waiting',
    ]);
}
public function test_wb_021_cuci_saja_transaction_completed_after_washer_usage(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService('coin', 'Cuci Saja', 10000);
    $transaction = $this->createCoinTransaction($customer, $service);

    $machine = Machine::create([
        'machine_code' => 'W-021',
        'type' => 'washer',
        'capacity' => 8,
        'status' => 'in_use',
    ]);

    $queue = Queue::create([
        'transaction_id' => $transaction->id,
        'machine_id' => $machine->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'washer',
        'status' => 'in_progress',
        'confirmation_required' => false,
    ]);

    $usage = MachineUsage::create([
        'queue_id' => $queue->id,
        'machine_id' => $machine->id,
        'started_at' => now()->subMinutes(31),
        'duration_minutes' => 30,
        'estimated_end_at' => now()->subMinute(),
        'status' => 'in_progress',
    ]);

    $this->mock(NotificationService::class, function ($mock) {
        $mock->shouldReceive('sendOnce')->zeroOrMoreTimes();
        $mock->shouldReceive('sendToRoleSafely')->zeroOrMoreTimes();
    });

    $this->mock(StampRewardService::class, function ($mock) {
        $mock->shouldReceive('awardForCompletedTransaction')->once();
    });

    $result = app(QueueAutomationService::class)
        ->completeExpiredUsages();

    $this->assertEquals(1, $result);

    $this->assertDatabaseHas('transactions', [
        'id' => $transaction->id,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('machine_usages', [
        'id' => $usage->id,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('machines', [
        'id' => $machine->id,
        'status' => 'available',
    ]);
}
public function test_wb_022_cuci_kering_transaction_completed_after_dryer_usage(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService('coin', 'Cuci Kering', 20000);
    $transaction = $this->createCoinTransaction($customer, $service);

    $transaction->update([
        'status' => 'processing',
        'payment_status' => 'paid',
    ]);

    $machine = Machine::create([
        'machine_code' => 'D-022',
        'type' => 'dryer',
        'capacity' => 8,
        'status' => 'in_use',
    ]);

    $queue = Queue::create([
        'transaction_id' => $transaction->id,
        'machine_id' => $machine->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'dryer',
        'status' => 'in_progress',
        'confirmation_required' => false,
    ]);

    $usage = MachineUsage::create([
        'queue_id' => $queue->id,
        'machine_id' => $machine->id,
        'started_at' => now()->subMinutes(31),
        'duration_minutes' => 30,
        'estimated_end_at' => now()->subMinute(),
        'status' => 'in_progress',
    ]);

    $this->mock(NotificationService::class, function ($mock) {
        $mock->shouldReceive('sendOnce')->zeroOrMoreTimes();
        $mock->shouldReceive('sendToRoleSafely')->zeroOrMoreTimes();
    });

    $this->mock(StampRewardService::class, function ($mock) {
        $mock->shouldReceive('awardForCompletedTransaction')->once();
    });

    $result = app(QueueAutomationService::class)
        ->completeExpiredUsages();

    $this->assertEquals(1, $result);

    $this->assertDatabaseHas('transactions', [
        'id' => $transaction->id,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('machine_usages', [
        'id' => $usage->id,
        'status' => 'completed',
    ]);

    $this->assertDatabaseHas('machines', [
        'id' => $machine->id,
        'status' => 'available',
    ]);
}
public function test_wb_023_machine_allocation_disabled(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService('coin', 'Cuci Saja', 10000);
    $transaction = $this->createCoinTransaction($customer, $service);

    SystemSetting::updateOrCreate(
    ['key' => 'auto_machine_allocation'],
    [
        'value' => '0',
        'group' => 'queue',
    ]
);

    $queue = Queue::create([
        'transaction_id' => $transaction->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'washer',
        'status' => 'waiting',
    ]);

    $machine = Machine::create([
        'machine_code' => 'W-023',
        'type' => 'washer',
        'capacity' => 8,
        'status' => 'available',
    ]);

    $result = app(QueueAutomationService::class)
        ->dispatchAvailableMachines('washer');

    $this->assertEquals(0, $result);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'status' => 'waiting',
        'machine_id' => null,
    ]);

    $this->assertDatabaseHas('machines', [
        'id' => $machine->id,
        'status' => 'available',
    ]);
}
public function test_wb_024_dryer_queue_dispatched_after_washer_completed(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService('coin', 'Cuci Kering', 20000);
    $transaction = $this->createCoinTransaction($customer, $service);

    $transaction->update([
        'status' => 'processing',
        'payment_status' => 'paid',
    ]);

    Queue::create([
        'transaction_id' => $transaction->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'washer',
        'status' => 'completed',
    ]);

    $dryerQueue = Queue::create([
        'transaction_id' => $transaction->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'dryer',
        'status' => 'waiting',
    ]);

    $machine = Machine::create([
        'machine_code' => 'D-024',
        'type' => 'dryer',
        'capacity' => 8,
        'status' => 'available',
    ]);

    $this->mock(NotificationService::class, function ($mock) {
        $mock->shouldReceive('sendOnce')->zeroOrMoreTimes();
        $mock->shouldReceive('sendToRoleSafely')->zeroOrMoreTimes();
    });

    $result = app(QueueAutomationService::class)
        ->dispatchAvailableMachines('dryer');

    $this->assertEquals(1, $result);

    $this->assertDatabaseHas('queues', [
        'id' => $dryerQueue->id,
        'status' => 'called',
        'machine_id' => $machine->id,
    ]);

    $this->assertDatabaseHas('machines', [
        'id' => $machine->id,
        'status' => 'reserved',
    ]);
}
public function test_wb_025_queue_not_expired_before_deadline(): void
{
    $customer = $this->createCustomer();
    $service = $this->createService('coin', 'Cuci Saja', 10000);
    $transaction = $this->createCoinTransaction($customer, $service);

    $machine = Machine::create([
        'machine_code' => 'W-025',
        'type' => 'washer',
        'capacity' => 8,
        'status' => 'reserved',
    ]);

    $queue = Queue::create([
        'transaction_id' => $transaction->id,
        'machine_id' => $machine->id,
        'queue_date' => today()->toDateString(),
        'queue_number' => 1,
        'stage' => 'washer',
        'status' => 'called',
        'confirmation_required' => true,
        'called_at' => now(),
        'confirmation_deadline_at' => now()->addMinutes(5),
    ]);

    $result = app(QueueAutomationService::class)
        ->expireUnconfirmedQueues();

    $this->assertEquals(0, $result);

    $this->assertDatabaseHas('queues', [
        'id' => $queue->id,
        'status' => 'called',
        'confirmation_required' => true,
    ]);

    $this->assertDatabaseHas('machines', [
        'id' => $machine->id,
        'status' => 'reserved',
    ]);
}
}