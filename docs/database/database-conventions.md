# Database Conventions — HR-TDP

## 1. Purpose

This document defines the database design and implementation conventions used in HR-TDP.

The project uses PostgreSQL as its relational database management system.

These conventions aim to ensure:

- Referential integrity.
- Consistent schema design.
- Reliable handling of historical records.
- Data consistency across modules.
- Predictable database behavior.
- Maintainable migrations.

---

## 2. Database Architecture

HR-TDP uses a single PostgreSQL database shared by all application modules.

The application follows a Modular Monolith architecture.

Each module owns its database tables and migrations, but modules may establish explicit foreign-key relationships with tables owned by other modules.

Migration directories:

```text
app/Modules/
├── Core/Database/Migrations/
├── Identity/Database/Migrations/
├── Organization/Database/Migrations/
├── Employee/Database/Migrations/
└── Attendance/Database/Migrations/
```

Migration loading is registered centrally through the application service provider.

---

## 3. Naming Conventions

### 3.1 Tables

- Use plural snake_case names.
- Use descriptive names.
- Avoid ambiguous abbreviations.

Examples:

```text
companies
organizational_units
organizational_positions
employees
employee_assignments
work_schedules
employee_work_schedules
attendance_punches
attendance_days
attendance_corrections
```

### 3.2 Columns

Use snake_case.

Examples:

```text
company_id
employee_id
start_date
end_date
created_at
updated_at
```

### 3.3 Foreign Keys

Foreign-key columns should follow:

```text
referenced_table_singular_id
```

Examples:

```text
company_id
employee_id
organizational_unit_id
work_schedule_id
```

### 3.4 Indexes and Constraints

Use descriptive names that identify the table and constrained columns.

Avoid manually creating redundant indexes when an existing primary-key, unique, or exclusion constraint already provides the required index.

---

## 4. Primary Keys and Foreign Keys

### 4.1 Primary Keys

Use Laravel's standard auto-incrementing numeric primary keys unless a specific requirement justifies another strategy.

### 4.2 Foreign Keys

Foreign keys must be defined explicitly to enforce referential integrity at the database level.

Prefer restrictive deletion behavior for business records:

```php
->restrictOnDelete()
```

The application must not rely exclusively on Eloquent relationships or request validation to preserve referential integrity.

### 4.3 Composite Foreign Keys

Use composite foreign keys when a relationship must preserve a shared tenant or company boundary.

Example:

```text
employees
---------
id
company_id

employee_assignments
--------------------
id
company_id
employee_id
```

The relationship:

```text
employee_assignments(company_id, employee_id)
    REFERENCES employees(company_id, id)
```

ensures that an assignment cannot reference an employee belonging to another company.

Referenced composite columns must have an appropriate unique constraint.

This pattern is used in Employee and Attendance relationships.

---

## 5. Unique Constraints

Unique constraints must reflect the actual business scope of uniqueness.

Examples:

| Entity | Uniqueness Scope |
|---|---|
| Company | `code` is globally unique |
| Organizational Unit | `company_id + code` |
| Organizational Position | `organizational_unit_id + code` |
| Employee | `company_id + employee_number` |
| Employee User | `user_id` is unique |
| Attendance Day | `company_id + employee_id + attendance_date` |

Do not introduce global uniqueness when the business rule only requires uniqueness within a company or organizational unit.

Application-level uniqueness validation should complement, not replace, database constraints.

---

## 6. Data Types

Choose database column types according to the actual data semantics.

Examples:

| Data | Recommended Type |
|---|---|
| Names and codes | VARCHAR |
| Descriptions | TEXT |
| Calendar dates | DATE |
| Time of day | TIME |
| Absolute timestamps | TIMESTAMPTZ |
| Counters and durations in minutes | INTEGER |
| Optional structured collections | JSONB |
| Status values | VARCHAR |

### 6.1 Dates and Timestamps

Use:

- `DATE` for calendar dates without a time component.
- `TIME` for local time-of-day values.
- `TIMESTAMPTZ` for actual points in time.

Attendance events should use timezone-aware timestamps.

Work schedule start and end definitions use local time-of-day values. Their actual scheduled occurrences must be resolved into timestamps using the applicable company timezone.

The company timezone must be explicitly defined before implementing timezone-dependent attendance calculations. Do not assume the server timezone is the company's timezone.

### 6.2 Status Fields and Enums

Use PHP backed enums for application-level status and type definitions.

Store their values in VARCHAR columns rather than PostgreSQL ENUM types.

Example:

```php
enum ActiveStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
```

This approach keeps application code type-safe while allowing status values to evolve through ordinary database migrations.

Database CHECK constraints for enum values may be introduced where they provide meaningful additional protection.

---

## 7. Indexing Strategy

Indexes should support actual query patterns.

Common indexing targets include:

- Foreign-key columns used in filtering or joins.
- Company-scoped queries.
- Status-based filtering.
- Date-range queries.
- Frequently queried combinations of columns.

Composite indexes should follow the expected query access pattern.

Avoid adding indexes indiscriminately because every additional index increases storage requirements and write overhead.

Unique and exclusion constraints may create their own supporting indexes. Review existing indexes before adding duplicates.

---

## 8. Historical Data Preservation

HR-TDP contains business records whose historical accuracy matters.

Examples:

- Employee assignments.
- Employee work schedule assignments.
- Attendance punch records.
- Daily attendance calculations.
- Attendance corrections.

Historical records should not be silently overwritten when business definitions change.

### 8.1 Effective Dates

Use:

```text
start_date
end_date
```

to represent effective periods where applicable.

The project uses the interval convention:

```text
[start_date, end_date)
```

Meaning:

- The start date is inclusive.
- The end date is exclusive.

An open-ended period uses:

```text
end_date = NULL
```

This convention allows adjacent assignments to meet at the same boundary without overlapping.

### 8.2 Attendance Snapshots

Daily attendance records preserve the schedule information used during calculation.

Fields include:

```text
scheduled_start_at
scheduled_end_at
```

This prevents later schedule changes from silently changing the historical interpretation of an already calculated attendance day.

---

## 9. Database Constraints

Use database constraints to enforce critical invariants that must remain valid regardless of which application code performs a write.

### 9.1 CHECK Constraints

Use CHECK constraints for simple row-level rules where appropriate.

Example:

```sql
CHECK (end_date IS NULL OR end_date > start_date)
```

Some CHECK constraints have already been implemented, while other optional constraints remain deferred for the final database integrity review.

### 9.2 Exclusion Constraints

PostgreSQL exclusion constraints are used to prevent overlapping effective periods.

Employee assignments use a GiST exclusion constraint to prevent overlapping assignments for the same employee.

Organizational position assignments use another exclusion constraint to prevent overlapping occupants of the same position.

Employee work schedule assignments also use an exclusion constraint to prevent overlapping schedule periods for the same employee.

These constraints use PostgreSQL range types and the `btree_gist` extension where required.

Example interval:

```sql
daterange(start_date, end_date, '[)')
```

Open-ended periods use an appropriate infinity boundary.

The database is the final authority for preventing concurrent transactions from creating overlapping periods.

### 9.3 Constraint Error Handling

Expected database conflicts should be translated into controlled application exceptions.

Do not expose raw SQL errors, constraint names, or database internals in API responses.

---

## 10. Transactions and Concurrency

Use database transactions when an operation modifies multiple related records or requires atomic execution.

Examples:

- Employee assignment transfers.
- Work schedule assignment changes.
- Multi-step attendance correction workflows.

Use row-level locking where concurrent operations could violate business rules.

Example:

```php
DB::transaction(function () {
    // Lock and validate affected records.
    // Perform related database changes.
});
```

Application-level checks alone are insufficient for concurrency-sensitive invariants.

Database constraints should provide the final integrity guarantee wherever possible.

---

## 11. Deletion Strategy

Do not use cascading deletion for core HR business records by default.

Prefer restrictive foreign keys and explicit business workflows.

Hard deletion should only be introduced when the business requirements and data-retention rules permit it.

Soft Deletes are not enabled by default.

Historical records should be preserved unless a documented requirement justifies another approach.

---

## 12. JSONB Usage

Use JSONB only when the data represents a flexible structured collection that does not require independent relational management.

Current example:

```text
work_schedules.working_days
```

This field stores ISO weekday numbers:

| Value | Day |
|---|---|
| 1 | Monday |
| 2 | Tuesday |
| 3 | Wednesday |
| 4 | Thursday |
| 5 | Friday |
| 6 | Saturday |
| 7 | Sunday |

The application validates the collection to ensure values are integers, distinct, and within the range 1–7.

Do not use JSONB as a replacement for relational tables when the data requires independent querying, relationships, or integrity constraints.

---

## 13. Migration Conventions

1. Each module owns its migrations.
2. Use descriptive migration names.
3. Define foreign keys and indexes explicitly.
4. Avoid modifying already-applied migrations in shared environments.
5. Introduce schema changes through new migrations.
6. Review migration ordering when cross-module foreign keys exist.
7. Use reversible migrations where practical.
8. Treat PostgreSQL-specific SQL as an explicit database dependency.

Migrations must be reviewed before execution, particularly when they create extensions, exclusion constraints, or modify existing business data.

---

## 14. Current Database Design Decisions

| Decision | Approach |
|---|---|
| Database engine | PostgreSQL |
| Database architecture | Single shared database |
| Primary keys | Numeric auto-incrementing IDs |
| Foreign keys | Explicit relational constraints |
| Tenant/company isolation | Company-scoped relationships and composite foreign keys where required |
| Status representation | PHP backed enums + VARCHAR |
| Effective periods | Inclusive start, exclusive end |
| Historical data | Preserve important historical records |
| Overlap prevention | PostgreSQL exclusion constraints |
| Transaction handling | Database transactions and row-level locks |
| Default deletion behavior | Restrict |
| Soft Deletes | Not enabled by default |
| Flexible structured data | JSONB only when justified |

---

## 15. Deferred Database Review

The following topics require a final database integrity review before the system is considered production-ready:

- Review CHECK constraints and database-level validation of enum values.
- Review all foreign-key deletion and update behaviors.
- Review indexes against actual query patterns.
- Review concurrency behavior across all services.
- Define and enforce company timezone handling.
- Review attendance calculation snapshots and historical consistency.
- Evaluate database backup, recovery, and retention requirements.
- Review PostgreSQL extension deployment requirements.

---

## 16. Current Status

This document describes the database conventions currently adopted by HR-TDP.

It should be updated whenever a database design decision changes or a new convention is introduced.