# DDD Folder Structures — PHP Reference

## 1. Single Bounded Context (Small/Medium Project)

```
src/
├── Domain/
│   ├── Model/
│   │   ├── Order/
│   │   │   ├── Order.php               # Aggregate Root
│   │   │   ├── OrderId.php             # Value Object
│   │   │   ├── OrderItem.php           # Entity within aggregate
│   │   │   ├── OrderStatus.php         # Enum
│   │   │   └── Event/
│   │   │       ├── OrderPlaced.php
│   │   │       └── OrderConfirmed.php
│   │   ├── Customer/
│   │   │   ├── Customer.php
│   │   │   ├── CustomerId.php
│   │   │   ├── Email.php
│   │   │   └── CustomerStatus.php
│   │   └── Shared/
│   │       ├── Money.php
│   │       └── Currency.php
│   ├── Repository/
│   │   ├── OrderRepository.php         # Interface
│   │   └── CustomerRepository.php      # Interface
│   ├── Service/
│   │   └── PricingService.php          # Domain Service
│   └── Exception/
│       ├── OrderNotFoundException.php
│       └── InsufficientFundsException.php
│
├── Application/
│   ├── Command/
│   │   ├── PlaceOrder/
│   │   │   ├── PlaceOrderCommand.php
│   │   │   └── PlaceOrderHandler.php
│   │   └── ConfirmOrder/
│   │       ├── ConfirmOrderCommand.php
│   │       └── ConfirmOrderHandler.php
│   ├── Query/
│   │   └── GetOrder/
│   │       ├── GetOrderQuery.php
│   │       ├── GetOrderHandler.php
│   │       └── OrderView.php           # DTO
│   └── EventListener/
│       └── SendOrderConfirmationEmail.php
│
├── Infrastructure/
│   ├── Persistence/
│   │   ├── Doctrine/
│   │   │   ├── DoctrineOrderRepository.php
│   │   │   └── Mapping/
│   │   │       └── Order.orm.xml
│   │   └── Eloquent/ (if Laravel)
│   │       ├── EloquentOrderRepository.php
│   │       └── OrderModel.php          # Eloquent model (infrastructure only)
│   ├── Http/
│   │   ├── Controller/
│   │   │   └── OrderController.php
│   │   └── Request/
│   │       └── PlaceOrderRequest.php
│   └── Messaging/
│       └── LaravelEventBus.php
│
└── Shared/
    └── Domain/
        └── ValueObject/
            └── Money.php
```

---

## 2. Multiple Bounded Contexts (Large Project / Modular Monolith)

```
src/
├── Ordering/                           # Bounded Context
│   ├── Domain/
│   ├── Application/
│   └── Infrastructure/
│
├── Catalog/                            # Bounded Context
│   ├── Domain/
│   ├── Application/
│   └── Infrastructure/
│
├── Identity/                           # Bounded Context
│   ├── Domain/
│   ├── Application/
│   └── Infrastructure/
│
└── Shared/                             # Shared Kernel
    └── Domain/
        ├── ValueObject/
        │   ├── Money.php
        │   └── Email.php
        └── Event/
            └── DomainEvent.php         # Interface
```

---

## 3. Laravel-Specific Structure

```
app/
├── Providers/
│   └── DomainServiceProvider.php       # Binds interfaces to implementations
│
├── Domain/                             # Pure PHP, no Laravel
│   ├── Order/
│   │   ├── Order.php
│   │   ├── OrderId.php
│   │   └── OrderRepository.php         # Interface
│   └── Shared/
│       └── Money.php
│
├── Application/
│   └── Order/
│       ├── PlaceOrderCommand.php
│       └── PlaceOrderHandler.php
│
└── Infrastructure/
    └── Order/
        ├── EloquentOrderRepository.php  # implements OrderRepository
        ├── OrderModel.php               # extends Model (Eloquent)
        └── Mapping/
            └── OrderMapper.php          # converts between Model ↔ Domain Entity

database/
└── migrations/

routes/
└── api.php
```

---

## 4. Symfony-Specific Structure

```
src/
├── Order/
│   ├── Domain/
│   │   ├── Entity/
│   │   │   └── Order.php
│   │   ├── Repository/
│   │   │   └── OrderRepository.php      # Interface
│   │   └── ValueObject/
│   │       └── OrderId.php
│   ├── Application/
│   │   └── Command/
│   │       └── PlaceOrder/
│   │           ├── PlaceOrderCommand.php
│   │           └── PlaceOrderHandler.php # tagged as messenger.message_handler
│   └── Infrastructure/
│       ├── Persistence/
│       │   └── DoctrineOrderRepository.php
│       └── Symfony/
│           └── Mapping/
│               └── Order.xml            # Doctrine XML mapping

config/
└── services.yaml                        # DI config
```

---

## Naming Conventions Summary

| Concept | PHP Class Name Pattern |
|---|---|
| Aggregate Root | `Order`, `Customer`, `Invoice` |
| Entity within aggregate | `OrderItem`, `InvoiceLine` |
| Value Object | `Money`, `Email`, `OrderId`, `Address` |
| Repository Interface | `OrderRepository` (no "I" prefix) |
| Repository Implementation | `DoctrineOrderRepository`, `EloquentOrderRepository` |
| Domain Service | `PricingService`, `ShippingCostCalculator` |
| Application Service | `PlaceOrderService` (or use CQRS handlers) |
| Command | `PlaceOrderCommand`, `ConfirmOrderCommand` |
| Command Handler | `PlaceOrderHandler` |
| Query | `GetOrderQuery`, `ListOrdersQuery` |
| Query Handler | `GetOrderHandler` |
| Domain Event | `OrderPlaced`, `OrderConfirmed` (past tense) |
| Read Model DTO | `OrderView`, `OrderSummary` |
| ACL | `PaymentGatewayAcl`, `LegacyCrmTranslator` |
