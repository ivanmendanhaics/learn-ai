# Strategic DDD — PHP Reference

## Table of Contents
1. [Subdomains](#subdomains)
2. [Bounded Contexts](#bounded-contexts)
3. [Ubiquitous Language](#ubiquitous-language)
4. [Context Map Patterns](#context-map-patterns)
5. [Anti-Corruption Layer (ACL)](#anti-corruption-layer)
6. [Shared Kernel](#shared-kernel)

---

## Subdomains

| Type | Description | PHP/Architecture approach |
|---|---|---|
| **Core Domain** | Your competitive advantage. Invest most here. | Full DDD tactical patterns, rich model |
| **Supporting Subdomain** | Necessary but not unique. Can be outsourced. | Simplified DDD or Transaction Script |
| **Generic Subdomain** | Commodity (auth, billing, email). Buy or use SaaS. | Third-party lib or service, minimal custom code |

Example:
- E-commerce: Pricing/Recommendation = Core; Inventory = Supporting; Authentication = Generic

---

## Bounded Contexts

A Bounded Context defines the **explicit boundary** within which a domain model is valid and consistent.

```
src/
├── Ordering/           ← Bounded Context: Order Management
│   ├── Domain/
│   ├── Application/
│   └── Infrastructure/
│
├── Catalog/            ← Bounded Context: Product Catalog
│   ├── Domain/
│   ├── Application/
│   └── Infrastructure/
│
├── Identity/           ← Bounded Context: Authentication/Users
│   ├── Domain/
│   ├── Application/
│   └── Infrastructure/
│
└── Shared/             ← Cross-context shared kernel (use sparingly)
    └── Domain/
```

**Key rule**: The same word can mean different things in different contexts.
- `Customer` in Ordering context ≠ `Customer` in CRM context
- `Product` in Catalog ≠ `Product` in Inventory

---

## Ubiquitous Language

A shared language between developers and domain experts, used consistently in code.

**Process:**
1. Work with domain experts to identify terms
2. Build a glossary per Bounded Context
3. Enforce the language in all class/method names

**Example glossary (Ordering context):**
```
Order        — A customer's intent to purchase items
Cart         — (does NOT exist in Ordering context; that's Catalog)
Place        — verb for creating an Order (not "create" or "submit")
Confirm      — transition from Draft to Confirmed
Fulfillment  — the process of delivering a confirmed order
```

**Code must reflect the glossary:**
```php
// ✅ Uses ubiquitous language
$order = Order::place($orderId, $customerId);
$order->confirm();

// ❌ Generic, doesn't reflect domain language
$order = new Order();
$order->setStatus('confirmed');
$order->save();
```

---

## Context Map Patterns

How two Bounded Contexts relate to each other:

### Upstream/Downstream
- **Upstream (U)**: Provides data/events. Changes propagate downstream.
- **Downstream (D)**: Consumes. Must adapt to upstream changes.

### Relationship Patterns

**Open Host Service (OHS) + Published Language (PL)**
```php
// Upstream exposes a stable API contract (e.g., REST, event schema)
// Downstream consumes it through an ACL

// Catalog context publishes:
final readonly class ProductPublishedEvent
{
    public function __construct(
        public readonly string $productId,
        public readonly string $name,
        public readonly float $price,
    ) {}
}
```

**Customer-Supplier**
- Supplier (upstream) builds what the customer needs
- Formalized through planned integration sprints

**Conformist**
- Downstream simply adopts upstream model as-is (no ACL)
- Used when upstream is external and there's no power to negotiate (e.g., payment gateway)

**Partnership**
- Two contexts evolve together, coordinating changes mutually

**Separate Ways**
- Contexts are fully independent with no integration

---

## Anti-Corruption Layer (ACL)

Protects your domain model from external or legacy systems.

```php
// External payment gateway returns this:
// { "trans_id": "...", "status_code": 200, "amt": 9999, "curr": "BRL" }

// ACL: translates external model → your domain model
final class PaymentGatewayAcl
{
    public function toPaymentConfirmed(array $gatewayResponse): PaymentConfirmed
    {
        if ($gatewayResponse['status_code'] !== 200) {
            throw new PaymentFailedException($gatewayResponse['error_msg'] ?? 'Unknown error');
        }

        return new PaymentConfirmed(
            transactionId: TransactionId::fromString($gatewayResponse['trans_id']),
            amount: new Money(
                amount: (int) $gatewayResponse['amt'],
                currency: Currency::from($gatewayResponse['curr']),
            ),
        );
    }
}

// Application Service uses only domain objects, never the raw gateway response
final class ProcessPaymentService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly PaymentGatewayAcl $acl,
        private readonly OrderRepository $orders,
    ) {}

    public function execute(ProcessPaymentCommand $command): void
    {
        $order = $this->orders->get(OrderId::fromString($command->orderId));
        $rawResponse = $this->gateway->charge($command->amount, $command->token);
        $confirmed = $this->acl->toPaymentConfirmed($rawResponse);
        $order->markAsPaid($confirmed->transactionId);
        $this->orders->save($order);
    }
}
```

---

## Shared Kernel

A small, explicitly shared piece of the domain model between two contexts.

Rules:
- **Use sparingly** — coupling between contexts is dangerous
- Changes require coordination between both teams/contexts
- Good candidates: shared value objects (Money, DateRange, Address), common interfaces (DomainEvent)

```php
// Shared/Domain/ValueObject/Money.php
// Used by both Ordering and Finance contexts
// Any change requires agreement from both context owners

namespace App\Shared\Domain\ValueObject;

final readonly class Money { /* ... */ }
```
