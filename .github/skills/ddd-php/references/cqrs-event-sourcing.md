# CQRS + Event Sourcing — PHP Reference

## Table of Contents
1. [CQRS Overview](#cqrs-overview)
2. [Commands and Handlers](#commands-and-handlers)
3. [Queries and Handlers](#queries-and-handlers)
4. [Command Bus](#command-bus)
5. [Event Sourcing](#event-sourcing)
6. [Event Store](#event-store)
7. [Projections / Read Models](#projections--read-models)

---

## CQRS Overview

CQRS = Command Query Responsibility Segregation.

- **Write side**: Commands mutate state → returns `void` (or just an ID)
- **Read side**: Queries return data → never mutate state

```
HTTP Request
    │
    ├─ POST /orders ──► CommandBus ──► CreateOrderHandler ──► Order::place() ──► Repository::save()
    │                                                                           └─► EventBus (dispatch Domain Events)
    │
    └─ GET /orders/123 ──► QueryBus ──► GetOrderHandler ──► ReadModel (optimized DTO / raw SQL)
```

---

## Commands and Handlers

### Command (intent to change state)

```php
// Application/Command/PlaceOrder/PlaceOrderCommand.php
final readonly class PlaceOrderCommand
{
    public function __construct(
        public readonly string $customerId,
        public readonly array  $items,    // [{productId, quantity, unitPrice}]
    ) {}
}
```

### Command Handler (orchestrates the use case)

```php
// Application/Command/PlaceOrder/PlaceOrderHandler.php
final class PlaceOrderHandler
{
    public function __construct(
        private readonly OrderRepository  $orders,
        private readonly CustomerRepository $customers,
        private readonly EventBus         $eventBus,
    ) {}

    public function handle(PlaceOrderCommand $command): OrderId
    {
        $customer = $this->customers->get(
            CustomerId::fromString($command->customerId)
        );

        $orderId = $this->orders->nextIdentity();
        $order   = Order::place($orderId, $customer->id());

        foreach ($command->items as $item) {
            $order->addItem(
                ProductId::fromString($item['productId']),
                new Money($item['unitPrice'], Currency::BRL),
                $item['quantity'],
            );
        }

        $this->orders->save($order);

        foreach ($order->pullEvents() as $event) {
            $this->eventBus->dispatch($event);
        }

        return $orderId;
    }
}
```

---

## Queries and Handlers

Queries read from a **separate, optimized read model** (can use raw SQL, Eloquent, Redis, etc.).

```php
// Application/Query/GetOrder/GetOrderQuery.php
final readonly class GetOrderQuery
{
    public function __construct(public readonly string $orderId) {}
}

// Application/Query/GetOrder/OrderView.php  (DTO, not a domain object)
final readonly class OrderView
{
    public function __construct(
        public readonly string $id,
        public readonly string $customerId,
        public readonly string $status,
        public readonly int    $totalCents,
        public readonly array  $items,
    ) {}
}

// Application/Query/GetOrder/GetOrderHandler.php
final class GetOrderHandler
{
    public function __construct(
        private readonly OrderReadModelRepository $readModels,
    ) {}

    public function handle(GetOrderQuery $query): ?OrderView
    {
        return $this->readModels->findById($query->orderId);
    }
}
```

---

## Command Bus

A simple Command Bus implementation (or use Symfony Messenger / Laravel Bus):

```php
// Application/Bus/CommandBus.php (interface in Application layer)
interface CommandBus
{
    public function dispatch(object $command): mixed;
}

// Infrastructure/Bus/SynchronousCommandBus.php
final class SynchronousCommandBus implements CommandBus
{
    /** @param array<string, callable> $handlers */
    public function __construct(private array $handlers) {}

    public function dispatch(object $command): mixed
    {
        $class = $command::class;
        if (!isset($this->handlers[$class])) {
            throw new \RuntimeException("No handler registered for {$class}");
        }
        return ($this->handlers[$class])($command);
    }
}

// With Laravel — use built-in Bus:
// Bus::dispatch(new PlaceOrderCommand(...));

// With Symfony Messenger:
// $bus->dispatch(new PlaceOrderCommand(...));
```

---

## Event Sourcing

Instead of storing current state, store **a sequence of Domain Events**. State is rebuilt by replaying events.

When to use:
- Audit trail is critical (finance, healthcare, legal)
- You need time-travel / replay
- Complex domain transitions

```php
// Event-sourced Aggregate
final class BankAccount
{
    private Money $balance;
    private bool $open = true;
    /** @var DomainEvent[] */
    private array $pendingEvents = [];

    private function __construct(private readonly AccountId $id) {}

    // ---- Commands (public API) ----

    public static function open(AccountId $id, Money $initialDeposit): self
    {
        $account = new self($id);
        $account->apply(new AccountOpened($id, $initialDeposit));
        return $account;
    }

    public function deposit(Money $amount): void
    {
        if (!$this->open) throw new \DomainException('Account is closed.');
        $this->apply(new MoneyDeposited($this->id, $amount));
    }

    public function withdraw(Money $amount): void
    {
        if (!$this->open) throw new \DomainException('Account is closed.');
        if ($this->balance->amount < $amount->amount) {
            throw new \DomainException('Insufficient funds.');
        }
        $this->apply(new MoneyWithdrawn($this->id, $amount));
    }

    // ---- Event application (state transitions) ----

    private function apply(DomainEvent $event): void
    {
        $this->when($event);
        $this->pendingEvents[] = $event;
    }

    private function when(DomainEvent $event): void
    {
        match(true) {
            $event instanceof AccountOpened   => $this->whenOpened($event),
            $event instanceof MoneyDeposited  => $this->whenDeposited($event),
            $event instanceof MoneyWithdrawn  => $this->whenWithdrawn($event),
            default => throw new \UnexpectedValueException('Unknown event: '.$event::class),
        };
    }

    private function whenOpened(AccountOpened $event): void
    {
        $this->balance = $event->initialDeposit;
        $this->open = true;
    }

    private function whenDeposited(MoneyDeposited $event): void
    {
        $this->balance = $this->balance->add($event->amount);
    }

    private function whenWithdrawn(MoneyWithdrawn $event): void
    {
        $this->balance = $this->balance->subtract($event->amount);
    }

    // ---- Reconstitution from Event Store ----

    public static function reconstituteFromEvents(array $events): self
    {
        if (empty($events)) throw new \InvalidArgumentException('No events to reconstitute from.');
        $account = new self($events[0]->accountId);
        foreach ($events as $event) {
            $account->when($event);
        }
        return $account;
    }

    public function pullPendingEvents(): array
    {
        $events = $this->pendingEvents;
        $this->pendingEvents = [];
        return $events;
    }
}
```

---

## Event Store

```php
// Domain/Repository/EventStore.php
interface EventStore
{
    public function append(string $streamId, array $events, int $expectedVersion): void;

    /** @return DomainEvent[] */
    public function load(string $streamId): array;

    /** @return DomainEvent[] */
    public function loadFromVersion(string $streamId, int $fromVersion): array;
}

// Infrastructure/Persistence/DoctrineEventStore.php
final class DoctrineEventStore implements EventStore
{
    public function __construct(
        private readonly Connection $connection,
        private readonly EventSerializer $serializer,
    ) {}

    public function append(string $streamId, array $events, int $expectedVersion): void
    {
        $this->connection->transactional(function () use ($streamId, $events, $expectedVersion) {
            $current = $this->currentVersion($streamId);
            if ($current !== $expectedVersion) {
                throw new OptimisticConcurrencyException($streamId, $expectedVersion, $current);
            }

            foreach ($events as $i => $event) {
                $this->connection->insert('event_store', [
                    'stream_id'  => $streamId,
                    'version'    => $expectedVersion + $i + 1,
                    'event_type' => $event::class,
                    'payload'    => $this->serializer->serialize($event),
                    'occurred_on'=> $event->occurredOn()->format(\DateTimeInterface::ATOM),
                ]);
            }
        });
    }

    public function load(string $streamId): array
    {
        return $this->loadFromVersion($streamId, 0);
    }

    public function loadFromVersion(string $streamId, int $fromVersion): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM event_store WHERE stream_id = ? AND version > ? ORDER BY version ASC',
            [$streamId, $fromVersion]
        );

        return array_map(
            fn(array $row) => $this->serializer->deserialize($row['event_type'], $row['payload']),
            $rows
        );
    }
}
```

---

## Projections / Read Models

Projections listen to Domain Events and build optimized read models.

```php
// Infrastructure/Projection/OrderSummaryProjection.php
final class OrderSummaryProjection
{
    public function __construct(private readonly Connection $connection) {}

    public function onOrderPlaced(OrderPlaced $event): void
    {
        $this->connection->insert('order_summaries', [
            'id'          => (string) $event->orderId,
            'customer_id' => (string) $event->customerId,
            'status'      => 'draft',
            'total_cents' => 0,
            'placed_at'   => $event->occurredOn()->format('Y-m-d H:i:s'),
        ]);
    }

    public function onOrderConfirmed(OrderConfirmed $event): void
    {
        $this->connection->update('order_summaries',
            ['status' => 'confirmed', 'total_cents' => $event->total->amount],
            ['id' => (string) $event->orderId]
        );
    }
}
```
