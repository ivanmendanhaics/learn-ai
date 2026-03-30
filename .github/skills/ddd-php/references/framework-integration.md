# Framework Integration — DDD + PHP Reference

## Table of Contents
1. [Laravel + DDD](#laravel--ddd)
2. [Symfony + DDD](#symfony--ddd)
3. [Doctrine ORM Integration](#doctrine-orm-integration)
4. [Testing DDD Code](#testing-ddd-code)

---

## Laravel + DDD

### The Core Problem: Eloquent vs Domain Entities

Eloquent models are ActiveRecord — they couple database schema to business logic. In DDD, we keep them separate.

**Pattern: Eloquent as Infrastructure adapter**

```php
// Infrastructure/Persistence/Eloquent/OrderModel.php
// This is an Eloquent model — infrastructure concern only
final class OrderModel extends \Illuminate\Database\Eloquent\Model
{
    protected $table = 'orders';
    protected $guarded = [];

    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrderItemModel::class, 'order_id');
    }
}

// Infrastructure/Persistence/Eloquent/EloquentOrderRepository.php
final class EloquentOrderRepository implements OrderRepository
{
    public function findById(OrderId $id): ?Order
    {
        $model = OrderModel::with('items')->find((string) $id);
        return $model ? $this->toDomain($model) : null;
    }

    public function get(OrderId $id): Order
    {
        return $this->findById($id)
            ?? throw new OrderNotFoundException((string) $id);
    }

    public function save(Order $order): void
    {
        $data = $this->toPersistence($order);
        OrderModel::updateOrCreate(['id' => $data['id']], $data['attributes']);
        // handle items persistence...
    }

    public function nextIdentity(): OrderId
    {
        return OrderId::generate();
    }

    private function toDomain(OrderModel $model): Order
    {
        return Order::reconstitute(
            id: OrderId::fromString($model->id),
            customerId: CustomerId::fromString($model->customer_id),
            status: OrderStatus::from($model->status),
            items: $model->items->map(fn($i) => OrderItem::reconstitute(
                ProductId::fromString($i->product_id),
                new Money($i->unit_price_cents, Currency::BRL),
                $i->quantity,
            ))->all(),
            placedAt: new \DateTimeImmutable($model->placed_at),
        );
    }

    private function toPersistence(Order $order): array
    {
        return [
            'id' => (string) $order->id(),
            'attributes' => [
                'customer_id' => (string) $order->customerId(),
                'status'      => $order->status()->value,
                'placed_at'   => $order->placedAt()->format('Y-m-d H:i:s'),
            ],
        ];
    }
}
```

### Service Provider Bindings

```php
// app/Providers/DomainServiceProvider.php
final class DomainServiceProvider extends \Illuminate\Support\ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OrderRepository::class, EloquentOrderRepository::class);
        $this->app->bind(CustomerRepository::class, EloquentCustomerRepository::class);
        $this->app->singleton(EventBus::class, LaravelEventBus::class);
    }
}
```

### Command Bus with Laravel

```php
// Using Laravel's built-in Bus for CQRS Commands
// app/Application/Command/PlaceOrder/PlaceOrderHandler.php
// Add the attribute for autodiscovery (Laravel 11+):
#[\Illuminate\Bus\Dispatchable]
final class PlaceOrderHandler implements \Illuminate\Contracts\Queue\ShouldQueue { ... }

// In controller:
\Illuminate\Support\Facades\Bus::dispatch(new PlaceOrderCommand(...));
```

### Domain Events with Laravel

```php
// Dispatch domain events after saving:
final class EloquentOrderRepository implements OrderRepository
{
    public function __construct(private readonly \Illuminate\Contracts\Events\Dispatcher $events) {}

    public function save(Order $order): void
    {
        // ... persist ...
        foreach ($order->pullEvents() as $event) {
            $this->events->dispatch($event);
        }
    }
}
```

---

## Symfony + DDD

### Service Container Binding

```yaml
# config/services.yaml
services:
    App\Domain\Repository\OrderRepository:
        alias: App\Infrastructure\Persistence\Doctrine\DoctrineOrderRepository

    App\Application\Command\PlaceOrder\PlaceOrderHandler:
        tags:
            - { name: messenger.message_handler }
```

### Symfony Messenger for CQRS

```php
// Command is a plain PHP class
final readonly class PlaceOrderCommand { ... }

// Handler tagged as messenger.message_handler
final class PlaceOrderHandler
{
    public function __invoke(PlaceOrderCommand $command): void
    {
        // handle...
    }
}

// config/packages/messenger.yaml
framework:
    messenger:
        buses:
            command.bus:
                middleware:
                    - doctrine_transaction
            query.bus: ~
        routing:
            App\Application\Command\PlaceOrder\PlaceOrderCommand: command.bus
```

### Controller (thin, delegates to bus)

```php
// Infrastructure/Http/Controller/OrderController.php
final class OrderController extends \Symfony\Bundle\FrameworkBundle\Controller\AbstractController
{
    public function place(
        PlaceOrderRequest $request,
        \Symfony\Component\Messenger\MessageBusInterface $bus,
    ): \Symfony\Component\HttpFoundation\JsonResponse {
        $command = new PlaceOrderCommand(
            customerId: $request->customerId(),
            items: $request->items(),
        );
        $bus->dispatch($command);
        return $this->json(['message' => 'Order placed'], 202);
    }
}
```

---

## Doctrine ORM Integration

### Mapping Domain Entities (XML approach — keeps domain class clean)

```xml
<!-- Infrastructure/Persistence/Doctrine/Mapping/Order.orm.xml -->
<doctrine-mapping>
    <entity name="App\Domain\Model\Order\Order" table="orders">
        <id name="id" type="order_id" column="id"/>
        <field name="customerId" type="customer_id" column="customer_id"/>
        <field name="status" type="string" column="status" length="50"/>
        <field name="placedAt" type="datetime_immutable" column="placed_at"/>
        <one-to-many field="items" target-entity="OrderItem" mapped-by="order"
                     cascade="all" orphan-removal="true"/>
    </entity>
</doctrine-mapping>
```

### Custom Types for Value Objects

```php
// Infrastructure/Persistence/Doctrine/Type/OrderIdType.php
use Doctrine\DBAL\Types\Type;

final class OrderIdType extends Type
{
    public function getSQLDeclaration(array $fieldDeclaration, \Doctrine\DBAL\Platforms\AbstractPlatform $platform): string
    {
        return 'VARCHAR(36)';
    }

    public function convertToPHPValue(mixed $value, \Doctrine\DBAL\Platforms\AbstractPlatform $platform): ?OrderId
    {
        return $value ? OrderId::fromString($value) : null;
    }

    public function convertToDatabaseValue(mixed $value, \Doctrine\DBAL\Platforms\AbstractPlatform $platform): ?string
    {
        return $value instanceof OrderId ? (string) $value : $value;
    }

    public function getName(): string { return 'order_id'; }
}
```

### Doctrine Repository Implementation

```php
final class DoctrineOrderRepository implements OrderRepository
{
    public function __construct(
        private readonly \Doctrine\ORM\EntityManagerInterface $em,
    ) {}

    public function findById(OrderId $id): ?Order
    {
        return $this->em->find(Order::class, $id);
    }

    public function get(OrderId $id): Order
    {
        return $this->findById($id)
            ?? throw new OrderNotFoundException((string) $id);
    }

    public function save(Order $order): void
    {
        $this->em->persist($order);
        $this->em->flush();
    }

    public function nextIdentity(): OrderId
    {
        return OrderId::generate();
    }
}
```

---

## Testing DDD Code

### Unit Test: Domain Entity (no framework needed)

```php
// tests/Unit/Domain/Model/Order/OrderTest.php
final class OrderTest extends \PHPUnit\Framework\TestCase
{
    public function test_order_can_be_placed(): void
    {
        $order = Order::place(OrderId::generate(), CustomerId::generate());
        $this->assertEquals(OrderStatus::Draft, $order->status());
    }

    public function test_order_cannot_confirm_without_items(): void
    {
        $order = Order::place(OrderId::generate(), CustomerId::generate());
        $this->expectException(\DomainException::class);
        $order->confirm();
    }

    public function test_domain_event_is_recorded_on_placement(): void
    {
        $order = Order::place(OrderId::generate(), CustomerId::generate());
        $events = $order->pullEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(OrderPlaced::class, $events[0]);
    }
}
```

### Integration Test: Repository (using in-memory fake)

```php
// tests/Unit/Application/InMemoryOrderRepository.php
final class InMemoryOrderRepository implements OrderRepository
{
    private array $storage = [];

    public function findById(OrderId $id): ?Order
    {
        return $this->storage[(string) $id] ?? null;
    }

    public function get(OrderId $id): Order
    {
        return $this->findById($id) ?? throw new OrderNotFoundException((string) $id);
    }

    public function save(Order $order): void
    {
        $this->storage[(string) $order->id()] = $order;
    }

    public function nextIdentity(): OrderId
    {
        return OrderId::generate();
    }
}

// Test using in-memory repository
final class PlaceOrderHandlerTest extends \PHPUnit\Framework\TestCase
{
    public function test_places_order_successfully(): void
    {
        $orders    = new InMemoryOrderRepository();
        $customers = new InMemoryCustomerRepository();
        $eventBus  = new SpyEventBus();

        $customer = Customer::register(
            CustomerId::generate(),
            new Email('john@example.com'),
            new CustomerName('John Doe'),
        );
        $customers->save($customer);

        $handler = new PlaceOrderHandler($orders, $customers, $eventBus);
        $orderId = $handler->handle(new PlaceOrderCommand(
            customerId: (string) $customer->id(),
            items: [
                ['productId' => 'prod-1', 'quantity' => 2, 'unitPrice' => 5000],
            ],
        ));

        $this->assertNotNull($orders->findById($orderId));
        $this->assertCount(1, $eventBus->dispatchedEvents());
    }
}
```
