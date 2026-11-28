# Module Structure — HR-TDP

## 1. Purpose

This document defines the internal directory structure of the HR-TDP Modular Monolith.

Its purpose is to:
- Establish clear organization rules for module code.
- Maintain separation of responsibilities.
- Prevent uncontrolled dependencies between modules.
- Provide a consistent structure for future development.

The documented structure reflects the current project directories. Not every directory is necessarily populated or actively used.

---

## 2. Root Structure

Application modules are located under:

```text
app/Modules/
├── Core/
├── Identity/
├── Organization/
├── Employee/
└── Attendance/
```

Each module owns its domain-specific implementation, including models, services, HTTP components, routes, and database migrations where applicable.

Shared infrastructure and cross-module utilities belong in:

```text
app/Support/
```

---

## 3. Module Structures

### 3.1 Core

```text
Core/
├── Database/
│   └── Migrations/
└── Providers/
```

Responsibilities:

- Shared application infrastructure.
- Core database migrations.
- Module-level service providers where required.

Core should not contain business logic that belongs to a specific business module.

### 3.2 Identity

```text
Identity/
├── Actions/
│   └── Fortify/
├── Database/
│   └── Migrations/
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       └── V1/
│   └── Requests/
│       └── Api/
│           └── V1/
├── Models/
├── Providers/
└── Routes/
    └── Api/
        └── V1/
```

Responsibilities:

- User identity and authentication.
- Authentication-related Fortify actions.
- Identity-related models and migrations.
- Authentication API endpoints.
- Authentication request validation.
- Identity-specific service providers.

### 3.3 Organization

```text
Organization/
├── Database/
│   └── Migrations/
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       └── V1/
│   ├── Requests/
│   └── Resources/
├── Models/
├── Providers/
├── Routes/
│   └── Api/
│       └── V1/
└── Services/
```

Responsibilities:

- Company management.
- Organizational unit management.
- Organizational position management.
- Organization-related business rules.
- Organization API endpoints and resources.

### 3.4 Employee

```text
Employee/
├── Actions/
├── Database/
│   └── Migrations/
├── Exceptions/
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       └── V1/
│   ├── Requests/
│   └── Resources/
├── Models/
├── Policies/
├── Providers/
├── Routes/
│   └── Api/
│       └── V1/
└── Services/
```

Responsibilities:

- Employee records and employee-related information.
- Employee assignment management.
- Employee-specific business rules.
- Employee API endpoints.
- Employee-specific exceptions and authorization policies where required.

### 3.5 Attendance

```text
Attendance/
├── Database/
│   └── Migrations/
├── Enums/
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       └── V1/
│   ├── Requests/
│   └── Resources/
├── Models/
├── Routes/
│   └── Api/
│       └── V1/
└── Services/
```

Responsibilities:

- Work schedule management.
- Employee work schedule assignments.
- Company-wide holidays.
- Attendance punch records.
- Daily attendance calculations.
- Attendance correction workflows.
- Manual attendance entry and Excel import.
- Future integration with biometric attendance sources.

---

## 4. Directory Responsibilities

| Directory | Responsibility |
|---|---|
| `Actions/` | Encapsulates specific application operations or workflows when they warrant a dedicated action class. |
| `Database/Migrations/` | Contains database migrations owned by the module. |
| `Enums/` | Contains module-specific backed enums and domain constants. |
| `Exceptions/` | Contains module-specific exceptions when shared exceptions are insufficient. |
| `Http/Controllers/` | Handles HTTP requests and coordinates application services. |
| `Http/Requests/` | Contains request validation and authorization logic. |
| `Http/Resources/` | Transforms models and data into API response representations. |
| `Models/` | Contains Eloquent models and their relationships. |
| `Policies/` | Contains resource-level authorization rules. |
| `Providers/` | Contains module-specific service providers and registration logic. |
| `Routes/` | Contains module-specific route definitions. |
| `Services/` | Contains application and business operations that coordinate domain behavior. |

Directories should be introduced when there is an actual implementation need. Empty directories should not be created merely to make every module look identical.

---

## 5. Naming and Organization Rules

### 5.1 Module Ownership

Every business component must have a clearly defined owning module.

Examples:

- `Employee` owns employee records and assignments.
- `Organization` owns companies and organizational structures.
- `Attendance` owns attendance records and work schedules.
- `Identity` owns users and authentication.

A module should not directly manage another module's database tables or duplicate its models.

### 5.2 HTTP Layer

Controllers should remain thin.

Their responsibilities are limited to:

1. Receiving HTTP requests.
2. Obtaining validated input.
3. Invoking the appropriate service or action.
4. Returning standardized API responses.

Business rules should not be implemented directly inside controllers.

### 5.3 Services and Actions

Use Services for business operations that coordinate multiple steps or require reusable application logic.

Use Actions for isolated operations or workflows when a dedicated action class improves clarity and maintainability.

Do not create both a Service and an Action for the same operation without a clear responsibility boundary.

### 5.4 Request Validation

Use Form Request classes for request validation.

Request classes should validate incoming data and handle request-level authorization when applicable.

Business-state validation and domain conflicts belong in the appropriate application or domain operation.

### 5.5 API Resources

Use API Resources to control the representation of models and relationships exposed through the API.

Avoid returning Eloquent models directly from controllers when a dedicated resource is appropriate.

### 5.6 Exceptions

Shared exceptions belong in:

```text
app/Support/Exceptions/
```

Module-specific exceptions belong in:

```text
app/Modules/{Module}/Exceptions/
```

Do not create custom exception classes for every validation or business error.

### 5.7 Database Migrations

Each module owns its migrations:

```text
app/Modules/{Module}/Database/Migrations/
```

Migration loading is registered centrally through the application service provider.

Database changes must respect module ownership and cross-module foreign-key relationships.

---

## 6. API Versioning

API routes are organized by version:

```text
Routes/
└── Api/
    └── V1/
        └── api.php
```

Controllers follow the corresponding namespace:

```text
Http/
└── Controllers/
    └── Api/
        └── V1/
```

The current API base path is:

```text
/api/v1
```

New API versions should be introduced without unnecessarily breaking existing clients.

---

## 7. Shared Code

Shared infrastructure belongs under:

```text
app/Support/
```

Examples include:

- API response helpers.
- Shared exceptions.
- Shared enums.
- Common utilities.

Shared code must remain genuinely reusable. Business-specific logic should stay inside its owning module.

---

## 8. Dependency Rules

The intended module dependencies are:

```text
Employee ───────> Identity
Employee ───────> Organization

Attendance ─────> Employee
Attendance ─────> Organization
Attendance ─────> Identity

All Modules ────> Shared Core / Support
```

Rules:

1. Modules should depend only on capabilities they actually require.
2. A module must not modify another module's internal implementation directly.
3. Cross-module relationships should be explicit.
4. Shared functionality should be extracted only when it is genuinely shared.
5. Avoid circular dependencies between modules.

---

## 9. Evolution of Module Structure

The current directory structure is not a requirement to create every listed directory in every module.

When a module grows, its internal structure may evolve according to its responsibilities.

Any structural change that affects module boundaries, dependencies, or architectural conventions should be documented in the architecture decision records.

---

## 10. Current Status

| Module | Status |
|---|---|
| Core | Base infrastructure established |
| Identity | Basic authentication implemented |
| Organization | Core entities implemented |
| Employee | Core employee and assignment operations implemented |
| Attendance | Initial implementation in progress |

This document should be updated whenever the module structure changes significantly.