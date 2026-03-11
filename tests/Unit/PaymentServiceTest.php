<?php

namespace Tests\Unit;

use App\Enums\TransactionStatus;
use App\Gateways\GatewayInterface;
use App\Models\Client;
use App\Models\Gateway;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\GatewayResolver;
use App\Services\PaymentService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $service;
    private $mockResolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mockResolver = Mockery::mock(GatewayResolver::class);
        $this->app->instance(GatewayResolver::class, $this->mockResolver);
        
        $this->service = $this->app->make(PaymentService::class);
    }

    public function test_it_successfully_charges_via_first_gateway(): void
    {
        // Arrange
        $gateway = Gateway::create(['name' => 'Gateway 1', 'is_active' => true, 'priority' => 1]);
        $product = Product::create(['name' => 'Test Product', 'amount' => 5000]);

        $mockProvider = Mockery::mock(GatewayInterface::class);
        $mockProvider->shouldReceive('charge')
            ->once()
            ->with(5000, 'John Doe', 'john@example.com', '5569000000006063', '010')
            ->andReturn(['id' => 'ext-123', 'status' => 'paid', 'gateway_raw_response' => []]);

        $this->mockResolver->shouldReceive('resolve')
            ->once()
            ->with(Mockery::type(Gateway::class))
            ->andReturn($mockProvider);

        // Act
        $transaction = $this->service->purchase(
            [['id' => $product->id, 'quantity' => 1]],
            ['name' => 'John Doe', 'email' => 'john@example.com'],
            ['cardNumber' => '5569000000006063', 'cvv' => '010']
        );

        // Assert
        $this->assertInstanceOf(Transaction::class, $transaction);
        $this->assertEquals(TransactionStatus::PAID, $transaction->status);
        $this->assertEquals(5000, $transaction->amount);
        $this->assertEquals('6063', $transaction->card_last_numbers);
        $this->assertEquals($gateway->id, $transaction->gateway_id);
    }

    public function test_it_falls_back_to_second_gateway_when_first_fails(): void
    {
        // Arrange
        Gateway::create(['name' => 'Gateway 1', 'is_active' => true, 'priority' => 1]);
        $gateway2 = Gateway::create(['name' => 'Gateway 2', 'is_active' => true, 'priority' => 2]);
        $product = Product::create(['name' => 'Test Product', 'amount' => 5000]);

        $failingProvider = Mockery::mock(GatewayInterface::class);
        $failingProvider->shouldReceive('charge')->once()->andThrow(new Exception('Gateway 1 failed'));

        $successProvider = Mockery::mock(GatewayInterface::class);
        $successProvider->shouldReceive('charge')
            ->once()
            ->andReturn(['id' => 'ext-456', 'status' => 'paid', 'gateway_raw_response' => []]);

        $this->mockResolver->shouldReceive('resolve')
            ->twice()
            ->andReturn($failingProvider, $successProvider);

        // Act
        $transaction = $this->service->purchase(
            [['id' => $product->id, 'quantity' => 1]],
            ['name' => 'Jane Doe', 'email' => 'jane@example.com'],
            ['cardNumber' => '5569000000006063', 'cvv' => '010']
        );

        // Assert
        $this->assertEquals(TransactionStatus::PAID, $transaction->status);
        $this->assertEquals($gateway2->id, $transaction->gateway_id);
    }

    public function test_it_throws_exception_when_all_gateways_fail(): void
    {
        // Arrange
        Gateway::create(['name' => 'Gateway 1', 'is_active' => true, 'priority' => 1]);
        Gateway::create(['name' => 'Gateway 2', 'is_active' => true, 'priority' => 2]);
        $product = Product::create(['name' => 'Test Product', 'amount' => 5000]);

        $failingProvider = Mockery::mock(GatewayInterface::class);
        $failingProvider->shouldReceive('charge')->andThrow(new Exception('Gateway failed'));

        $this->mockResolver->shouldReceive('resolve')->andReturn($failingProvider);

        // Assert & Act
        $this->expectException(Exception::class);
        $this->expectExceptionMessageMatches('/All gateways failed/');

        $this->service->purchase(
            [['id' => $product->id, 'quantity' => 1]],
            ['name' => 'Test User', 'email' => 'test@example.com'],
            ['cardNumber' => '5569000000006063', 'cvv' => '010']
        );
    }

    public function test_it_calculates_total_amount_for_multiple_products(): void
    {
        // Arrange
        Gateway::create(['name' => 'Gateway 1', 'is_active' => true, 'priority' => 1]);
        $product1 = Product::create(['name' => 'Product A', 'amount' => 3000]);
        $product2 = Product::create(['name' => 'Product B', 'amount' => 2000]);

        $mockProvider = Mockery::mock(GatewayInterface::class);
        $mockProvider->shouldReceive('charge')
            ->once()
            ->with(8000, Mockery::any(), Mockery::any(), Mockery::any(), Mockery::any()) // 3000*2 + 2000*1 = 8000
            ->andReturn(['id' => 'ext-789', 'status' => 'paid', 'gateway_raw_response' => []]);

        $this->mockResolver->shouldReceive('resolve')->andReturn($mockProvider);

        // Act
        $transaction = $this->service->purchase(
            [
                ['id' => $product1->id, 'quantity' => 2],
                ['id' => $product2->id, 'quantity' => 1],
            ],
            ['name' => 'Test', 'email' => 'test@example.com'],
            ['cardNumber' => '5569000000006063', 'cvv' => '010']
        );

        // Assert
        $this->assertEquals(8000, $transaction->amount);
    }

    public function test_it_refunds_a_paid_transaction(): void
    {
        // Arrange
        $gateway = Gateway::create(['name' => 'Gateway 1', 'is_active' => true, 'priority' => 1]);
        $client = Client::create(['name' => 'Test', 'email' => 'test@example.com']);
        $transaction = Transaction::create([
            'client_id' => $client->id,
            'gateway_id' => $gateway->id,
            'external_id' => 'ext-100',
            'status' => TransactionStatus::PAID,
            'amount' => 5000,
            'card_last_numbers' => '6063',
        ]);

        $mockProvider = Mockery::mock(GatewayInterface::class);
        $mockProvider->shouldReceive('refund')->once()->with('ext-100')->andReturn(true);

        $this->mockResolver->shouldReceive('resolve')->andReturn($mockProvider);

        // Act
        $refunded = $this->service->refund($transaction);

        // Assert
        $this->assertEquals(TransactionStatus::REFUNDED, $refunded->status);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
