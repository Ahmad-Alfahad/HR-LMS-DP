# HR-TDP
## System Architecture Overview

**Project:** HR-TDP  
**Architecture:** Modular Monolith  
**Framework:** Laravel 13  
**Language:** PHP 8.3  
**Database:** PostgreSQL  
**API Style:** RESTful API  
**API Version:** v1  
**Last Updated:** 2026-11-27

---

# 1. System Overview

HR-TDP is an institutional workforce management and development platform.

The system is designed to manage organizational structures, employee records, attendance, and workforce-related operations through a modular application architecture.

The application follows the Modular Monolith pattern, where business capabilities are separated into independent logical modules while sharing the same Laravel application and PostgreSQL database.

The architecture aims to provide:

- Clear separation of business responsibilities.
- Maintainable module boundaries.
- Consistent API contracts.
- Strong database integrity.
- Testable business logic.
- Support for future functional expansion.

---

# 2. Technology Stack

| Component | Technology |
|---|---|
| Backend Framework | Laravel 13 |
| Programming Language | PHP 8.3 |
| Database | PostgreSQL |
| Authentication | Laravel Fortify |
| API Authentication | Laravel Sanctum |
| Authorization | Spatie Permission (Installed, Integration Deferred) |
| ORM | Laravel Eloquent |
| API Architecture | RESTful API |
| API Versioning | URL-based |
| Testing | PHPUnit / Laravel Testing |
| Dependency Management | Composer |

The frontend is maintained separately from the backend application and communicates through the versioned API.

---

# 3. High-Level Architecture

The application is divided into logical modules:

```text
HR-TDP
│
├── Core
│   └── Shared Application Infrastructure
│
├── Identity
│   └── User Accounts and Authentication
│
├── Organization
│   └── Companies and Organizational Structure
│
├── Employee
│   └── Employee Records and Assignments
│
└── Attendance
    └── Work Schedules and Attendance Management
```

Each module owns its business entities, services, requests, resources, controllers, and routes.

Shared infrastructure belongs to Core or the shared Support layer when appropriate.

---

# 4. Module Responsibilities

## 4.1 Core Module

Provides shared application infrastructure and functionality used by other modules.

It must not become a location for unrelated business logic belonging to individual modules.

## 4.2 Identity Module

Responsible for:

- User accounts.
- Registration and login.
- Authentication.
- API token management.
- Authentication-related operations.

Authentication is implemented using Laravel Fortify and Sanctum.

Current API authentication supports Bearer Tokens.

## 4.3 Organization Module

Responsible for institutional and organizational structure management.

Main entities:

- Company
- OrganizationalUnit
- OrganizationalPosition

The module defines organizational entities and their relationships independently of employee records.

## 4.4 Employee Module

Responsible for:

- Employee records.
- Employee organizational assignments.
- Assignment transfers.
- Historical assignment preservation.

Main entities:

- Employee
- EmployeeAssignment

The module depends on Organization for company, organizational unit, and position references.

## 4.5 Attendance Module

Responsible for workforce attendance management.

Current domain entities:

- WorkSchedule
- EmployeeWorkSchedule
- Holiday
- AttendancePunch
- AttendanceDay
- AttendanceCorrection

The planned attendance input methods include:

- Manual attendance entry.
- Excel import.

Biometric device integration is deferred to a future stage.

The module depends on Employee and Organization for employee and company references.

---

# 5. Module Dependency Direction

The intended dependency direction is:

```text
                 Identity
                    ▲
                    │
                    │
Organization ◄──── Employee
      ▲                │
      │                │
      └──── Attendance ┘
```

More precisely:

| Module | Depends On |
|---|---|
| Core | Shared infrastructure only |
| Identity | Core |
| Organization | Core |
| Employee | Core, Identity, Organization |
| Attendance | Core, Employee, Organization, Identity |

Dependency rules:

1. Organization must not depend on Employee.
2. Employee may reference Organization entities but must not own them.
3. Attendance may reference Employee and Organization entities but must not redefine them.
4. Identity owns User and authentication logic.
5. Modules must not introduce circular dependencies.
6. Shared functionality should be extracted only when genuinely shared.

---

# 6. Application Structure

The main business modules are located under:

```text
app/
│
├── Modules/
│   │
│   ├── Core/
│   │
│   ├── Identity/
│   │
│   ├── Organization/
│   │
│   ├── Employee/
│   │
│   └── Attendance/
│
├── Providers/
│
└── Support/
```

A module may contain the following components:

```text
ModuleName/
│
├── Database/
│   └── Migrations/
│
├── Models/
│
├── Enums/
│
├── Services/
│
├── Requests/
│
├── Resources/
│
├── Http/
│   └── Controllers/
│       └── Api/
│           └── V1/
│
└── Routes/
    └── Api/
        └── V1/
```

Not every module must contain every directory.

Directories should be created when the corresponding implementation is needed.

Shared application functionality is located under:

```text
app/Support/
```

Examples include:

- API response handling.
- Shared exceptions.
- Shared enums.
- Common application utilities.

---

# 7. Application Request Lifecycle

The typical API request follows this flow:

```text
Client Application
       │
       ▼
   API Routes
       │
       ▼
 Authentication Middleware
       │
       ▼
 Form Request Validation
       │
       ▼
    Controller
       │
       ▼
     Service
       │
       ▼
 Eloquent Models
       │
       ▼
 PostgreSQL Database
       │
       ▼
    API Resource
       │
       ▼
   ApiResponse
       │
       ▼
 Client Application
```

### Component Responsibilities

| Component | Responsibility |
|---|---|
| Routes | Endpoint registration |
| Middleware | Authentication and request filtering |
| Form Requests | Input validation |
| Controllers | HTTP request coordination |
| Services | Business rules and operations |
| Models | Database relationships and persistence |
| API Resources | Response data transformation |
| ApiResponse | Unified response structure |
| Exception Handler | Centralized API error handling |

Business rules must remain inside Services rather than being duplicated across Controllers.

---

# 8. API Architecture

The backend exposes versioned RESTful API endpoints.

Current API prefix:

```text
/api/v1
```

Routes are organized by module and registered through the main API routes file.

Example:

```text
/api/v1/companies
/api/v1/organizational-units
/api/v1/organizational-positions
/api/v1/employees
/api/v1/employees/{employee}/assignments
/api/v1/employees/{employee}/transfer
```

Protected endpoints use Sanctum authentication middleware where required.

## 8.1 Unified API Response

All API responses follow a common structure.

Successful response:

```json
{
    "success": true,
    "message": "Operation completed successfully.",
    "data": {},
    "meta": null,
    "errors": null
}
```

Error response:

```json
{
    "success": false,
    "message": "An error occurred.",
    "data": null,
    "meta": null,
    "errors": null
}
```

Pagination metadata is returned through the `meta` property when applicable.

## 8.2 Exception Handling

API exceptions are handled centrally.

| HTTP Status | Purpose |
|---|---|
| 401 | Unauthenticated |
| 403 | Unauthorized |
| 404 | Resource Not Found |
| 409 | Business Conflict |
| 422 | Validation Error |
| 429 | Rate Limit Exceeded |
| 500 | Internal Server Error |

Shared exceptions are located under:

```text
app/Support/Exceptions/
```

The central exception handler converts supported exceptions into the unified API response contract.

---

# 9. Database Architecture

The application uses a single PostgreSQL database shared across modules.

Each module owns its migrations.

Current migration locations:

```text
app/Modules/
│
├── Core/Database/Migrations/
├── Identity/Database/Migrations/
├── Organization/Database/Migrations/
├── Employee/Database/Migrations/
└── Attendance/Database/Migrations/
```

Migration loading is registered centrally through the application service provider.

## 9.1 Database Integrity Principles

The database uses:

- Primary Keys.
- Foreign Keys.
- Composite Foreign Keys.
- Unique Constraints.
- Indexes.
- Transactions.
- Row-Level Locks.
- PostgreSQL Exclusion Constraints where temporal integrity is required.

Historical data is protected through appropriate foreign key deletion policies, primarily RESTRICT.

PostgreSQL-specific features are used when they provide necessary integrity guarantees.

---

# 10. Authentication and Authorization

## Authentication

Authentication is managed by the Identity module.

Current implementation includes:

- User registration.
- Login.
- Bearer Token issuance.
- Current authenticated user endpoint.
- Logout.
- Token revocation.

Laravel Sanctum protects authenticated API routes.

## Authorization

Spatie Permission is installed.

Final roles, permissions, and Policies integration are deferred until the main business modules are implemented.

Authentication and authorization are separate concerns:

- Authentication establishes the user's identity.
- Authorization determines whether the authenticated user may perform an operation.

---

# 11. Testing Architecture

Testing is organized around modules.

Current test structure:

```text
tests/
│
├── Feature/
│   └── Modules/
│       ├── Identity/
│       ├── Organization/
│       ├── Employee/
│       └── Attendance/
│
└── Unit/
```

Feature tests verify:

- API endpoints.
- Authentication.
- Validation.
- Business rules.
- Database relationships.
- Exception handling.
- Transaction behavior.

Service tests verify domain operations and business rules independently of HTTP request handling.

Database integration tests must use PostgreSQL when validating PostgreSQL-specific constraints.

---

# 12. Documentation Structure

Project documentation is maintained under:

```text
docs/
│
├── architecture/
│   ├── overview.md
│   ├── module-structure.md
│   ├── module-boundaries.md
│   └── organization-employee-design.md
│
├── database/
│   └── database-conventions.md
│
└── decisions/
    └── architecture-decisions.md
```

Documentation responsibilities:

| Document | Purpose |
|---|---|
| overview.md | Overall system architecture |
| module-structure.md | Module directory and component structure |
| module-boundaries.md | Ownership and dependency boundaries |
| organization-employee-design.md | Organization and Employee domain design |
| database-conventions.md | Database design and migration conventions |
| architecture-decisions.md | Architecture Decision Records |

API documentation and Postman collections must also be maintained as implementation progresses.

Documentation should be updated alongside implementation, not postponed until the end of development.

---

# 13. Current Implementation Status

| Module | Status |
|---|---|
| Core | Base Infrastructure |
| Identity | Core Authentication Implemented |
| Organization | Core Implementation Completed |
| Employee | Core Implementation Completed |
| Attendance | Implementation In Progress |

## Completed Capabilities

- Modular application structure.
- Sanctum Bearer Token authentication.
- Company management.
- Organizational unit management.
- Organizational position management.
- Employee management.
- Employee assignment management.
- Historical assignment handling.
- Temporal conflict prevention.
- Unified API response structure.
- Centralized exception handling.
- HTTP exception handling tests.

## Remaining Work

- Complete Attendance module.
- Complete remaining business modules.
- Integrate final authorization policies.
- Complete API and Postman documentation.
- Conduct cross-module integration reviews.
- Review database integrity and concurrency.
- Conduct security and performance reviews.

---

# 14. Architectural Evolution

The architecture is designed to evolve as business requirements become clearer.

Future enhancements may include:

- Advanced authorization.
- Approval workflows.
- Advanced audit history.
- Organizational structure versioning.
- Biometric attendance integration.
- Advanced reporting.
- Caching and performance optimization.
- Additional workforce development capabilities.

These enhancements must be introduced through explicit requirements and documented architectural decisions.

---

# 15. Maintenance Rules

1. Update this document when the overall architecture changes.
2. Update module-specific documentation when module responsibilities or business rules change.
3. Record significant architectural decisions in ADR documentation.
4. Keep implementation status consistent with the actual codebase.
5. Do not document proposed features as implemented.
6. Update API and Postman documentation whenever endpoints or response contracts change.
7. Maintain documentation throughout development.