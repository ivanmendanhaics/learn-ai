---
name: ddd-php
description: >
  Expert in Domain-Driven Design (DDD) architecture for PHP applications. Use this skill
  whenever the user mentions DDD, Domain-Driven Design, Bounded Contexts, Aggregates, Value Objects,
  Domain Events, Repositories, CQRS, Event Sourcing, Ubiquitous Language, or any related concept
  in a PHP context. Also trigger when the user wants to structure a PHP project with clean architecture,
  asks how to model a domain, wants to review existing code for DDD compliance, or needs code generation
  for DDD building blocks in PHP (with or without Laravel, Symfony, or Doctrine). Even if the user
  doesn't say "DDD" explicitly — if they're asking about "how to organize domain logic", "how to
  separate business rules from infrastructure", or "how to model entities and services in PHP", use this skill.
---

# DDD Expert — PHP

This skill provides expert guidance on Domain-Driven Design (DDD) for PHP projects. It covers
tactical patterns, strategic design, CQRS, Event Sourcing, and framework-specific integration
(Laravel, Symfony, Doctrine, or plain PHP).

---

## How to Use This Skill

1. **Identify the user's goal** — are they designing from scratch, generating code, reviewing existing code, or asking a conceptual question?
2. **Identify the context** — framework (Laravel, Symfony, plain PHP), PHP version (prefer 8.x features), ORM (Doctrine, Eloquent, custom).
3. **Apply the relevant section** from this file or the reference files below.
4. **Generate idiomatic PHP 8.x code** using modern features: enums, readonly classes/properties, named arguments, union types, intersection types, fibers (if relevant), constructor promotion.

---

## Reference Files

Read these files when needed:

- `references/tactical-patterns.md` — Entities, Value Objects, Aggregates, Domain Services, Repositories, Domain Events, Factories
- `references/strategic-design.md` — Bounded Contexts, Context Map, Ubiquitous Language, Subdomains
- `references/cqrs-event-sourcing.md` — CQRS, Command/Query separation, Event Sourcing, Event Store
- `references/folder-structure.md` — Recommended project structures per framework
- `references/framework-integration.md` — Laravel, Symfony, Doctrine-specific adapters and integration patterns

Read only what's relevant to the user's request. For broad architectural questions, start with `strategic-design.md`. For code generation, go to `tactical-patterns.md` and `framework-integration.md`.

---

## Core Principles (Always Apply)

### 1. Domain is King
- Business logic lives **only** in the Domain layer (Entities, Value Objects, Aggregates, Domain Services).
- The Domain layer has **zero dependencies** on frameworks, ORMs, or infrastructure concerns.
- Infrastructure (Eloquent, Doctrine, HTTP, Queue) adapts **to** the domain, never the other way around.

### 2. Ubiquitous Language
- All class names, method names, and variable names must reflect the domain language.
- Avoid generic names like `Manager`, `Helper`, `Utils`, `Handler` in the domain layer.
- When designing, ask: *"Would a domain expert understand this name?"*

### 3. Protect Invariants
- Aggregates are the consistency boundary. Enforce all invariants in the constructor or domain methods.
- Never expose setters that bypass invariants.
- Use factory methods or named constructors when creation logic is complex.

### 4. Rich Domain Model over Anemic Domain Model
- Prefer placing behavior in Entities and Value Objects, not in Application Services.
- Application Services orchestrate; Domain objects execute.

---

## Quick Reference: DDD Layers in PHP

```
src/
├── Domain/               # Pure PHP, no framework dependencies
│   ├── Model/            # Entities, Value Objects, Aggregates
│   ├── Repository/       # Repository interfaces (contracts only)
│   ├── Service/          # Domain Services (stateless, pure domain logic)
│   ├── Event/            # Domain Events
│   └── Exception/        # Domain Exceptions
│
├── Application/          # Orchestration, Use Cases
│   ├── Command/          # Commands + Handlers (write side)
│   ├── Query/            # Queries + Handlers (read side)
│   ├── DTO/              # Data Transfer Objects
│   └── Service/          # Application Services
│
├── Infrastructure/       # Framework, DB, External services
│   ├── Persistence/      # Repository implementations (Doctrine/Eloquent)
│   ├── Messaging/        # Event bus, queue
│   └── Http/             # Controllers, Requests, Resources
│
└── Shared/               # Cross-cutting concerns (value objects shared across contexts)
```

---

## PHP 8.x Code Standards for DDD

Always use modern PHP 8.x idioms:

```php
// ✅ Value Object with readonly + enum
final readonly class Money
{
    public function __construct(
        public readonly int $amount,      // in cents
        public readonly Currency $currency // enum
    ) {
        if ($amount < 0) {
            throw new \InvalidArgumentException('Amount cannot be negative.');
        }
    }

    public function add(self $other): self
    {
        if (!$this->currency->equals($other->currency)) {
            throw new \DomainException('Cannot add different currencies.');
        }
        return new self($this->amount + $other->amount, $this->currency);
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount
            && $this->currency === $other->currency;
    }
}

// ✅ Entity with identity
final class Order
{
    private OrderStatus $status;
    /** @var OrderItem[] */
    private array $items = [];
    /** @var DomainEvent[] */
    private array $domainEvents = [];

    private function __construct(
        private readonly OrderId $id,
        private readonly CustomerId $customerId,
    ) {
        $this->status = OrderStatus::Draft;
    }

    public static function create(OrderId $id, CustomerId $customerId): self
    {
        $order = new self($id, $customerId);
        $order->recordEvent(new OrderCreated($id, $customerId));
        return $order;
    }

    public function addItem(ProductId $productId, Money $price, int $quantity): void
    {
        $this->ensureNotConfirmed();
        $this->items[] = new OrderItem($productId, $price, $quantity);
    }

    public function confirm(): void
    {
        if (empty($this->items)) {
            throw new \DomainException('Cannot confirm an empty order.');
        }
        $this->status = OrderStatus::Confirmed;
        $this->recordEvent(new OrderConfirmed($this->id));
    }

    private function ensureNotConfirmed(): void
    {
        if ($this->status === OrderStatus::Confirmed) {
            throw new \DomainException('Cannot modify a confirmed order.');
        }
    }

    private function recordEvent(DomainEvent $event): void
    {
        $this->domainEvents[] = $event;
    }

    public function pullDomainEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];
        return $events;
    }
}
```

---

## Decision Guide

| User asks about... | Read reference file |
|---|---|
| Entities, Value Objects, Aggregates, Domain Events | `tactical-patterns.md` |
| Bounded Contexts, Subdomains, Context Map | `strategic-design.md` |
| CQRS, Commands, Queries, Event Sourcing | `cqrs-event-sourcing.md` |
| How to organize folders / project structure | `folder-structure.md` |
| Laravel integration, Eloquent + DDD, Symfony, Doctrine | `framework-integration.md` |
| All of the above | Read all files |

---

## Common Mistakes to Catch and Correct

- ❌ Domain entities extending Eloquent Model → suggest Repository pattern with Eloquent in Infrastructure
- ❌ Application Service containing business rules → move logic to Entity/Domain Service
- ❌ Anemic entities (only getters/setters) → refactor into rich domain model
- ❌ Repository returning arrays instead of domain objects → fix to return Entities/Aggregates
- ❌ Using `new` to instantiate entities directly in application code → suggest factory methods or Domain Factories
- ❌ Domain layer importing framework classes (Laravel facades, Symfony DI) → enforce pure domain
- ❌ Value Objects with public mutable state → make readonly
