# BeTalent — Multi-Gateway Payment API

A **high-availability payment processing API** built with **Laravel 11** that supports **multiple payment gateways with automatic fallback**.

The system is designed with **clean architecture principles**, focusing on **separation of concerns, extensibility, and reliability** when integrating with external payment providers.

---

# Overview

This API allows systems to process payments through multiple gateways.
If the primary gateway fails, the system automatically attempts the next available gateway based on priority.

Key features:

* Multi-gateway payment orchestration
* Automatic gateway fallback
* Token-based authentication
* Role-based access control
* Refund support
* Modular architecture
* Fully containerized development environment

---

# Tech Stack

| Layer          | Technology                   |
| -------------- | ---------------------------- |
| Backend        | PHP 8.4                      |
| Framework      | Laravel 11                   |
| Authentication | Laravel Sanctum              |
| Database       | MySQL 8.4                    |
| Containers     | Docker + Docker Compose      |
| Testing        | PHPUnit                      |
| Architecture   | Service + Repository Pattern |

---

# Getting Started

## 1. Clone Repository

```bash
git clone <repository-url>
cd betalant-api
```

---

## 2. Start Docker Environment

```bash
docker compose up -d --build
```

Services started:

* Laravel App
* MySQL Database
* Mock Payment Gateways

---

## 3. Run Migrations and Seeders

```bash
docker compose exec laravel.test php artisan migrate:fresh --seed
```

Seeded data:

| Resource   | Data                                              |
| ---------- | ------------------------------------------------- |
| Admin User | [admin@betalent.tech](mailto:admin@betalent.tech) |
| Password   | password                                          |
| Gateways   | Gateway 1 (priority 1), Gateway 2 (priority 2)    |
| Products   | 2 sample products                                 |

---

## 4. Run Tests

```bash
docker compose exec laravel.test php artisan test
```

---

# API Base URL

```
http://localhost/api
```

---

# Authentication

Authentication uses **Laravel Sanctum tokens**.

### Login

**POST /api/login**

```json
{
  "email": "admin@betalent.tech",
  "password": "password"
}
```

Response:

```json
{
  "token": "sanctum-token"
}
```

Use the token in future requests:

```
Authorization: Bearer <token>
```

---

# Checkout Flow

Public endpoint for payment processing.

**POST /api/checkout**

```json
{
  "client": {
    "name": "John Doe",
    "email": "john@example.com"
  },
  "products": [
    { "id": 1, "quantity": 2 },
    { "id": 2, "quantity": 1 }
  ],
  "card": {
    "number": "5569000000006063",
    "cvv": "010"
  }
}
```

Processing steps:

1. Validate request
2. Resolve available gateways
3. Attempt payment with highest priority gateway
4. If it fails → fallback to next gateway
5. Save transaction
6. Return response

---

# Role-Based Access Control

| Role    | Permissions                              |
| ------- | ---------------------------------------- |
| ADMIN   | Full system access                       |
| MANAGER | Users CRUD, Products CRUD                |
| FINANCE | Products, Clients, Transactions, Refunds |
| USER    | Clients and Transactions (read only)     |

---

# API Endpoints

## Gateways (Admin Only)

| Method | Endpoint                    | Description               |
| ------ | --------------------------- | ------------------------- |
| GET    | /api/gateways               | List gateways             |
| PATCH  | /api/gateways/{id}/status   | Enable or disable gateway |
| PATCH  | /api/gateways/{id}/priority | Change gateway priority   |

---

## Users

| Method | Endpoint        | Description |
| ------ | --------------- | ----------- |
| GET    | /api/users      | List users  |
| GET    | /api/users/{id} | Get user    |
| POST   | /api/users      | Create user |
| PATCH  | /api/users/{id} | Update user |
| DELETE | /api/users/{id} | Delete user |

---

## Products

| Method | Endpoint           | Description    |
| ------ | ------------------ | -------------- |
| GET    | /api/products      | List products  |
| GET    | /api/products/{id} | Show product   |
| POST   | /api/products      | Create product |
| PATCH  | /api/products/{id} | Update product |
| DELETE | /api/products/{id} | Delete product |

---

## Clients

| Method | Endpoint          | Description                      |
| ------ | ----------------- | -------------------------------- |
| GET    | /api/clients      | List clients                     |
| GET    | /api/clients/{id} | Client details with transactions |

---

## Transactions

| Method | Endpoint                      | Description         |
| ------ | ----------------------------- | ------------------- |
| GET    | /api/transactions             | List transactions   |
| GET    | /api/transactions/{id}        | Transaction details |
| POST   | /api/transactions/{id}/refund | Refund transaction  |

---

# Architecture

The application follows a **layered architecture** designed to isolate responsibilities and simplify testing.

```mermaid
flowchart TD

Client[HTTP Client] --> Router((API Routes))
Router --> Middleware{Role Middleware}

subgraph HTTP_Layer
Middleware --> Controllers
Controllers --> FormRequests["Form Requests\nValidation"]
Controllers --> Resources["API Resources\nResponse Transformation"]
end

subgraph Service_Layer
Controllers --> PaymentService["Payment Service\nPayment Orchestration"]
PaymentService --> Actions["Action Classes\nProcessPayment, Refund"]
Actions --> GatewayResolver
end

subgraph Gateway_Layer
GatewayResolver --> GatewayInterface
GatewayInterface --> GatewayOneProvider
GatewayInterface --> GatewayTwoProvider
end

subgraph Data_Layer
Controllers --> Repositories["Repositories\nData Access"]
Actions --> Repositories
Repositories --> Models[(Eloquent Models)]
end
```

---

# Payment Processing Sequence

```mermaid
sequenceDiagram

participant Client
participant API
participant PaymentService
participant Gateway1
participant Gateway2
participant Database

Client->>API: POST /checkout
API->>PaymentService: processPayment()

PaymentService->>Gateway1: attemptPayment()

alt Success
Gateway1-->>PaymentService: approved
else Failure
Gateway1-->>PaymentService: failed
PaymentService->>Gateway2: fallback payment
Gateway2-->>PaymentService: approved
end

PaymentService->>Database: save transaction
PaymentService-->>API: return response
API-->>Client: payment result
```

---
# Domain Model
```mermaid
erDiagram

USERS {
int id PK
string name
string email
string password
string role
}

CLIENTS {
int id PK
string name
string email
}

GATEWAYS {
int id PK
string name
boolean is_active
int priority
}

PRODUCTS {
int id PK
string name
int amount
}

TRANSACTIONS {
int id PK
string external_id
string status
int amount
string card_last_numbers
int client_id FK
int gateway_id FK
}

TRANSACTION_PRODUCT {
int transaction_id FK
int product_id FK
int quantity
}

CLIENTS ||--o{ TRANSACTIONS : makes
GATEWAYS ||--o{ TRANSACTIONS : processes
TRANSACTIONS ||--|{ TRANSACTION_PRODUCT : contains
PRODUCTS ||--o{ TRANSACTION_PRODUCT : included_in
```

---

# Adding a New Payment Gateway

The gateway architecture allows easy extension.

Steps:

### 1. Create Gateway Provider

```
app/Gateways/NewGatewayProvider.php
```

Implement:

```php
GatewayInterface
```

---

### 2. Register in GatewayResolver

```
app/Services/GatewayResolver.php
```

Add provider mapping.

---

### 3. Insert Gateway Record

Add a new row in:

```
gateways table
```

Define:

* name
* priority
* is_active

---

# Testing Strategy

Tests cover:

* Payment processing
* Gateway fallback logic
* Refund flows
* API authentication
* Authorization rules

Run tests:

```bash
php artisan test
```

---

# Security Considerations

The system includes:

* Token-based authentication
* Role-based authorization
* Card data masking
* Gateway abstraction layer
* Request validation via Form Requests

Sensitive card data is **never stored in full**.

---

# Project Structure

```
app
├── Actions
├── Gateways
├── Http
│   ├── Controllers
│   ├── Requests
│   └── Resources
├── Models
├── Repositories
├── Services
```

