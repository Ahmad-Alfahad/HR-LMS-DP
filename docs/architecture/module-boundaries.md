# Module Boundaries and Dependencies

## 1. Purpose

This document defines the functional boundaries, responsibilities, entity ownership, and dependency relationships between HR-TDP modules.

The objective is to maintain a Modular Monolith architecture with:

- Clear module ownership.
- Explicit dependencies.
- Separation of business responsibilities.
- Controlled cross-module interactions.
- No circular dependencies.
- Independent evolution of business modules.

This document distinguishes between currently implemented responsibilities and planned capabilities.

---

## 2. Core Modules

### 2.1 Core Module

Responsible for shared application infrastructure and cross-cutting capabilities.

Responsibilities include:

- Shared application infrastructure.
- Core database migrations.
- Common application-level abstractions.
- Shared capabilities required by multiple modules.

Core must not own business entities belonging to other modules.

Shared utilities and exceptions that are not specific to a business module may reside under:

```text
app/Support/
```

### 2.2 Identity Module

Responsible for digital identities and authentication.

Current responsibilities:

- User accounts.
- User registration.
- Authentication.
- Access tokens.
- Current authenticated user information.
- Token revocation.

Technology:

- Laravel Fortify for authentication-related backend capabilities.
- Laravel Sanctum for API token authentication.

Planned responsibilities:

- Roles.
- Permissions.
- Role assignments.
- Advanced account access management.
- Additional authentication workflows.

Identity must remain independent of Employee business records for authentication purposes.

### 2.3 Organization Module

Responsible for managing companies and their organizational structures.

Currently implemented entities:

- Company.
- Organizational Unit.
- Organizational Position.

Responsibilities:

- Company management.
- Organizational unit management.
- Organizational hierarchy.
- Organizational position management.
- Company-level organizational data.

The organizational hierarchy is represented through organizational units and their parent-child relationships.

Branches and departments are not currently implemented as independent entities. They may be represented or introduced through future organizational design decisions when business requirements justify them.

Organization must not depend on Employee for managing organizational structures.

### 2.4 Employee Module

Responsible for employee records and organizational assignments.

Currently implemented entities:

- Employee.
- Employee Assignment.

Responsibilities:

- Employee records.
- Employee-to-user association.
- Employee organizational assignments.
- Assignment history.
- Employee assignment transfers.

The current implementation does not include a separate Employment entity.

Potential future capabilities include:

- Employee documents.
- Contact information.
- Education.
- Previous experience.
- Additional employee-related information.

These capabilities must be introduced through explicit design decisions when required.

### 2.5 Attendance Module

Responsible for employee attendance and work-time management.

Current design and implementation scope includes:

- Work schedules.
- Employee work schedule assignments.
- Company-wide holidays.
- Attendance punch records.
- Daily attendance records.
- Attendance corrections.

Current release requirements:

- Manual attendance entry.
- Excel attendance import.

Future integration:

- Biometric attendance devices and other attendance sources.

Attendance depends on employee and organizational information but owns its attendance-specific business rules and records.

---

## 3. Entity Ownership

Each business entity must have one owning module.

| Entity | Owning Module |
|---|---|
| User | Identity |
| Company | Organization |
| Organizational Unit | Organization |
| Organizational Position | Organization |
| Employee | Employee |
| Employee Assignment | Employee |
| Work Schedule | Attendance |
| Employee Work Schedule | Attendance |
| Holiday | Attendance |
| Attendance Punch | Attendance |
| Attendance Day | Attendance |
| Attendance Correction | Attendance |

The owning module is responsible for:

- Entity definition.
- Database migrations.
- Business rules.
- Data integrity.
- Application operations.
- Domain-specific validation.
- API operations where applicable.

Other modules may reference owned entities through explicit relationships and identifiers.

A module must not independently redefine or manage another module's business entities.

---

## 4. Employee and User Relationship

The current implementation establishes a mandatory one-to-one relationship between Employee and User.

Database constraints enforce:

- Every Employee must reference an existing User.
- A User can be associated with at most one Employee.
- An Employee cannot exist without an associated User.

The relationship is implemented through:

```text
employees.user_id
```

with a foreign key to:

```text
users.id
```

and a unique constraint on `user_id`.

Identity remains responsible for authentication and user account management.

Employee remains responsible for employee-specific information.

The existence of a User account does not require the existence of an Employee record.

The Employee module must not take ownership of authentication operations.

---

## 5. Employee and Employment Separation

A separate Employment entity is not part of the current release.

The current Employee model represents the employee record, while Employee Assignment represents the employee's organizational placement over effective periods.

Assignment history is preserved through:

- `start_date`
- `end_date`

The system currently supports assignment transfers without introducing a separate employment lifecycle.

A dedicated Employment entity may be considered in the future if the business requires multiple employment periods, re-employment workflows, or independent employment contracts.

Such an addition requires a separate architectural decision and database design review.

---

## 6. Organizational Position and Job Title

Organizational Position represents a defined position within the organizational hierarchy.

Examples:

- Head of Engineering Department.
- Human Resources Manager.
- Finance Supervisor.

A Job Title describes the professional nature or classification of work performed.

Examples:

- Software Engineer.
- Accountant.
- HR Specialist.

These concepts are semantically different.

The current implementation includes OrganizationalPosition but does not introduce a separate Job Title entity.

If job classification becomes a business requirement, it should be modeled explicitly rather than overloading OrganizationalPosition.

---

## 7. Attendance and Employee Relationship

Attendance owns attendance records and attendance-related business operations.

Employee owns employee identity and organizational assignment information.

Attendance references Employee through explicit foreign keys.

Examples:

```text
attendance_punches.employee_id
attendance_days.employee_id
employee_work_schedules.employee_id
```

The Attendance module must not modify employee profile information or manage employee assignments.

It may use employee and organizational information to validate attendance operations and determine applicable schedules.

Historical attendance calculations must preserve the schedule information used at calculation time.

---

## 8. Module Dependency Rules

The intended module dependencies are:

```text
Employee ───────> Identity
Employee ───────> Organization

Attendance ─────> Employee
Attendance ─────> Organization
Attendance ─────> Identity

All Modules ────> Core / Shared Support
```

Dependency explanations:

| Dependent Module | Dependency | Reason |
|---|---|---|
| Employee | Identity | Associate employee records with user accounts. |
| Employee | Organization | Associate employees with companies and organizational structures. |
| Attendance | Employee | Identify employees and their organizational assignments. |
| Attendance | Organization | Reference companies and organizational information. |
| Attendance | Identity | Reference users who record punches or request/review corrections. |

### Dependency Restrictions

1. Organization must not depend on Employee.
2. Identity must not depend on Employee for authentication.
3. Employee must not own or modify Identity account data.
4. Attendance must not own or modify Employee records.
5. A module must not directly modify another module's internal business state.
6. Circular dependencies are prohibited.
7. Shared infrastructure must not become a location for unrelated business logic.

Cross-module interactions should use explicit application services, well-defined contracts, or controlled Eloquent relationships where appropriate.

The use of a shared database does not remove the need for module boundaries.

---

## 9. Database Ownership and Cross-Module Relationships

All modules share one PostgreSQL database.

Each module owns its tables and migrations.

Cross-module foreign keys are permitted when they enforce legitimate business relationships.

Examples:

- Employee references Identity's users table.
- Employee references Organization's companies table.
- Employee Assignment references organizational units and positions.
- Attendance references employees, companies, and users.

Composite foreign keys are used where necessary to enforce company-level consistency.

Database constraints must not be treated as a substitute for module ownership or application-level business rules.

---

## 10. Current Implementation vs. Future Scope

The following capabilities are not considered implemented merely because they appear in the broader business vision.

| Capability | Current Status |
|---|---|
| User authentication | Implemented |
| API token authentication | Implemented |
| Role and permission management | Deferred |
| Company management | Implemented |
| Organizational units | Implemented |
| Organizational positions | Implemented |
| Employee records | Implemented |
| Employee assignments and transfers | Implemented |
| Separate Employment entity | Removed from current release |
| Employee documents | Future scope |
| Education and previous experience | Future scope |
| Work schedules | Initial implementation |
| Employee work schedule assignments | In progress |
| Company-wide holidays | Initial implementation |
| Attendance punches | Planned implementation |
| Daily attendance calculations | Planned implementation |
| Attendance corrections | Planned implementation |
| Manual attendance entry | Required in current release |
| Excel attendance import | Required in current release |
| Biometric integration | Deferred |

---

## 11. Architectural Change Management

Changes to module boundaries must be reviewed before implementation.

Examples of changes requiring architectural review:

- Moving an entity between modules.
- Introducing a new cross-module dependency.
- Adding a new shared abstraction.
- Introducing a new module.
- Changing ownership of business operations.
- Introducing a new entity that changes existing business relationships.

Significant architectural changes must be recorded in:

```text
docs/decisions/architecture-decisions.md
```

Detailed entity and database changes must also be reflected in the relevant database documentation.

---

## 12. Current Architectural Status

HR-TDP currently follows a Modular Monolith architecture with five application modules:

- Core.
- Identity.
- Organization.
- Employee.
- Attendance.

The module boundaries are established at the architectural level.

Some modules are implemented, while Attendance and advanced access-management capabilities remain under development.

Final integration and architecture validation will be performed after the core module implementations are complete.