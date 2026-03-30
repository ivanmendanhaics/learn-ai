# Tactical DDD Patterns — PHP Reference

## Table of Contents
1. [Value Objects](#value-objects)
2. [Entities](#entities)
3. [Aggregates](#aggregates)
4. [Domain Services](#domain-services)
5. [Repository Interface](#repository-interface)
6. [Domain Events](#domain-events)
7. [Factories](#factories)
8. [Specifications](#specifications)

---

## Value Objects

Value Objects are **immutable**, identified by their **values**, not by an ID.

Rules:
- Always `final`
- Use `readonly` properties (PHP 8.1+)
- Implement `equals()` for comparison
- Validate in constructor
- Never mutate — return new instances

```php
// Strongly-typed ID as Value Object
final readonly class OrderId
{
    public function __construct(public readonly string $value)
    {
        if (empty($this->value)) {
            throw new \InvalidArgumentException('OrderId cannot be empty.');
        }
    }

    public static function generate(): self
    {
        return new self(\Ramsey\Uuid\Uuid::uuid4()->toString());
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}

// Email value object
final readonly class Email
{
    public function __construct(public readonly string $value)
    {
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException("Invalid email: {$value}");
        }
    }

    public function domain(): string
    {
        return substr($this->value, strpos($this->value, '@') + 1);
    }

    public function equals(self $other): bool
    {
        return strtolower($this->value) === strtolower($other->value);
    }
}

// Enum-backed Currency
enum Currency: string
{
    case BRL = 'BRL';
    case USD = 'USD';
    case EUR = 'EUR';
}
```

---

## Entities

Entities are identified by a **unique ID**. They have lifecycle and can change state.

Rules:
- Identity is immutable; other state can change via domain methods
- Enforce invariants in every state-changing method
- Use named constructors (`create`, `reconstitute`) instead of `new`
- `reconstitute()` is for rebuilding from persistence (bypasses creation events)

```php
final class Customer
{
    private function __construct(
        private readonly CustomerId $id,
        private Email $email,
        private CustomerName $name,
        private CustomerStatus $status,
        private \DateTimeImmutable $createdAt,
    ) {}

    public static function register(
        CustomerId $id,
        Email $email,
        CustomerName $name,
    ): self {
        return new self(
            id: $id,
            email: $email,
            name: $name,
            status: CustomerStatus::Active,
            createdAt: new \DateTimeImmutable(),
        );
    }

    /** Used by Repository to rebuild from DB without triggering domain events */
    public static function reconstitute(
        CustomerId $id,
        Email $email,
        CustomerName $name,
        CustomerStatus $status,
        \DateTimeImmutable $createdAt,
    ): self {
        return new self($id, $email, $name, $status, $createdAt);
    }

    public function changeEmail(Email $newEmail): void
    {
        if ($this->status === CustomerStatus::Suspended) {
            throw new \DomainException('Suspended customers cannot change email.');
        }
        $this->email = $newEmail;
    }

    public function suspend(): void
    {
        if ($this->status === CustomerStatus::Suspended) {
            throw new \DomainException('Customer is already suspended.');
        }
        $this->status = CustomerStatus::Suspended;
    }

    public function id(): CustomerId { return $this->id; }
    public function email(): Email { return $this->email; }
    public function name(): CustomerName { return $this->name; }
    public function status(): CustomerStatus { return $this->status; }
}
```

---

## Aggregates

Aggregates are clusters of Entities and Value Objects treated as a **single unit**.

Rules:
- One Entity is the **Aggregate Root** (the only entry point)
- External objects reference the root **by ID only**
- All invariants within the aggregate boundary are enforced by the root
- Only the root can be fetched from a Repository

```php
final class Order // Aggregate Root
{
    /** @var OrderItem[] */
    private array $items = [];
    private OrderStatus $status;
    /** @var DomainEvent[] */
    private array $events = [];

    private function __construct(
        private readonly OrderId $id,
        private readonly CustomerId $customerId, // reference by ID, not entity
        private \DateTimeImmutable $placedAt,
    ) {
        $this->status = OrderStatus::Draft;
    }

    public static function place(OrderId $id, CustomerId $customerId): self
    {
        $order = new self($id, $customerId, new \DateTimeImmutable());
        $order->record(new OrderPlaced($id, $customerId));
        return $order;
    }

    public function addItem(ProductId $productId, Money $unitPrice, int $quantity): void
    {
        $this->guard(OrderStatus::Draft, 'add items to');

        if ($quantity <= 0) {
            throw new \DomainException('Quantity must be positive.');
        }

        $this->items[] = new OrderItem($productId, $unitPrice, $quantity);
    }

    public function confirm(): void
    {
        $this->guard(OrderStatus::Draft, 'confirm');

        if (empty($this->items)) {
            throw new \DomainException('Cannot confirm an empty order.');
        }

        $this->status = OrderStatus::Confirmed;
        $this->record(new OrderConfirmed($this->id, $this->total()));
    }

    public function total(): Money
    {
        return array_reduce(
            $this->items,
            fn(Money $carry, OrderItem $item) => $carry->add($item->subtotal()),
            Money::zero(Currency::BRL)
        );
    }

    private function guard(OrderStatus $expected, string $action): void
    {
        if ($this->status !== $expected) {
            throw new \DomainException(
                "Cannot {$action} an order in status {$this->status->value}."
            );
        }
    }

    private function record(DomainEvent $event): void
    {
        $this->events[] = $event;
    }

    public function pullEvents(): array
    {
        $events = $this->events;
        $this->events = [];
        return $events;
    }

    public function id(): OrderId { return $this->id; }
    public function status(): OrderStatus { return $this->status; }
}
```

---

## Domain Services

Use a Domain Service when an operation:
- Involves multiple Aggregates
- Doesn't naturally belong to any single Entity
- Represents a domain concept (not application orchestration)

```php
// Domain Service: pure domain logic, no infrastructure dependency
final class PricingService
{
    public function calculateDiscountedPrice(
        Money $originalPrice,
        CustomerTier $tier,
        Coupon $coupon,
    ): Money {
        $price = $tier->applyDiscount($originalPrice);
        return $coupon->apply($price);
    }
}

// ❌ Wrong: this is Application Service logic (has side effects, talks to repo)
// ✅ Domain Service should be pure computation, no I/O
```

---

## Repository Interface

Repositories abstract persistence. **Only the interface lives in the Domain layer**.

```php
// Domain/Repository/OrderRepository.php
interface OrderRepository
{
    public function findById(OrderId $id): ?Order;

    /** @throws OrderNotFoundException */
    public function get(OrderId $id): Order;

    /** @return Order[] */
    public function findByCustomer(CustomerId $customerId): array;

    public function save(Order $order): void;

    public function delete(Order $order): void;

    public function nextIdentity(): OrderId;
}
```

---

## Domain Events

Domain Events represent something that **happened** in the domain. Past tense names.

```php
// Base interface
interface DomainEvent
{
    public function occurredOn(): \DateTimeImmutable;
    public function eventId(): string;
}

// Concrete event
final readonly class OrderConfirmed implements DomainEvent
{
    public string $eventId;
    public \DateTimeImmutable $occurredOn;

    public function __construct(
        public readonly OrderId $orderId,
        public readonly Money $total,
    ) {
        $this->eventId = \Ramsey\Uuid\Uuid::uuid4()->toString();
        $this->occurredOn = new \DateTimeImmutable();
    }

    public function occurredOn(): \DateTimeImmutable { return $this->occurredOn; }
    public function eventId(): string { return $this->eventId; }
}
```

---

## Factories

Use Factories when object creation is complex or requires domain knowledge.

```php
// Domain Factory — no infrastructure dependency
final class OrderFactory
{
    public function __construct(
        private readonly OrderIdGenerator $idGenerator,
    ) {}

    public function createForCustomer(Customer $customer, array $items): Order
    {
        $order = Order::place(
            $this->idGenerator->next(),
            $customer->id(),
        );

        foreach ($items as $item) {
            $order->addItem($item->productId, $item->unitPrice, $item->quantity);
        }

        return $order;
    }
}
```

---

## Specifications

Specifications encapsulate business rules used for querying or validation.

```php
interface Specification
{
    public function isSatisfiedBy(mixed $candidate): bool;
}

final class EligibleForLoyaltyDiscount implements Specification
{
    public function __construct(private readonly int $minimumOrders = 5) {}

    public function isSatisfiedBy(mixed $customer): bool
    {
        assert($customer instanceof Customer);
        return $customer->completedOrdersCount() >= $this->minimumOrders
            && $customer->status() === CustomerStatus::Active;
    }
}
```
