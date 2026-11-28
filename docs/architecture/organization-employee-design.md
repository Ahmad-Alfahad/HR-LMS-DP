# Organization & Employee Modules
## Architecture, Implementation and Business Rules

**Project:** HR-TDP  
**Architecture:** Modular Monolith  
**Modules:** Organization, Employee  
**Status:** Core Implementation Completed — Integration Review Pending  
**Database:** PostgreSQL  
**Last Updated:** 2026-11-27

---

# 1. Architectural Overview

يعتمد المشروع على Modular Monolith Architecture، حيث تُقسّم المسؤوليات إلى وحدات مستقلة منطقياً، مع مشاركة قاعدة بيانات PostgreSQL واحدة.

الوحدات المشمولة:

- Organization
- Employee
- Identity

تمثل Organization المصدر المسؤول عن تعريف المؤسسة والهيكل التنظيمي، بينما تعتمد Employee عليها لإنشاء سجلات الموظفين وإدارة ارتباطاتهم التنظيمية.

أما Identity فهي مسؤولة عن حسابات المستخدمين والمصادقة.

## 1.1 Architectural Principles

1. لكل Module مسؤولية واضحة وملكية محددة للبيانات.
2. لا يجوز إنشاء اعتماد دائري بين الوحدات.
3. تبقى قواعد الأعمال داخل Services.
4. Controllers مسؤولة عن استقبال الطلبات وتنسيق الاستجابة فقط.
5. تُستخدم Form Requests للتحقق من المدخلات.
6. تُستخدم API Resources لتنسيق مخرجات API.
7. تُستخدم Database Constraints لحماية سلامة البيانات، خصوصاً في العلاقات والفترات الزمنية.
8. تُستخدم Transactions للعمليات متعددة الخطوات التي تتطلب اتساقاً.
9. لا تُضاف طبقات Repository أو Interfaces دون حاجة فعلية.

---

# 2. Organization Module

مسؤولة عن إدارة المؤسسات والهياكل التنظيمية والمناصب.

الكيانات الأساسية:

- Company
- OrganizationalUnit
- OrganizationalPosition

## 2.1 Company

يمثل المؤسسة المالكة للهيكل التنظيمي.

### Database Structure

| Field | Type / Constraint | Description |
|---|---|---|
| id | Primary Key | Company Identifier |
| name | VARCHAR(150) | Company Name |
| code | VARCHAR(50), UNIQUE | Company Code |
| registration_number | VARCHAR(100), Nullable | Registration Number |
| status | VARCHAR(20) | active / inactive |
| created_at | TIMESTAMPTZ | Creation Timestamp |
| updated_at | TIMESTAMPTZ | Last Update Timestamp |

### Relationships

- Company has many OrganizationalUnits.
- Company has many Holidays.

### Business Rules

1. يجب أن يكون اسم المؤسسة ورمزها موجودين.
2. يجب أن يكون رمز المؤسسة فريداً على مستوى النظام.
3. رقم التسجيل اختياري وغير مفروض عليه التفرد حالياً.
4. لا يجوز حذف مؤسسة مرتبطة ببيانات أخرى.
5. يمكن تعطيل المؤسسة بدلاً من حذفها.
6. تعطيل المؤسسة يمنع العمليات الجديدة التي تتطلب مؤسسة نشطة.
7. لا يجوز إنشاء وحدات تنظيمية أو مناصب أو تعيينات جديدة ضمن مؤسسة غير نشطة.

---

## 2.2 OrganizationalUnit

تمثل أي وحدة ضمن الهيكل التنظيمي للمؤسسة.

أمثلة:

- Branch
- Division
- Department
- Section
- Team

تُستخدم علاقة Parent-Child لبناء هيكل تنظيمي هرمي.

### Database Structure

| Field | Type / Constraint | Description |
|---|---|---|
| id | Primary Key | Unit Identifier |
| company_id | FK → companies.id | Owning Company |
| parent_id | Nullable, Self Reference | Parent Unit |
| name | VARCHAR(150) | Unit Name |
| code | VARCHAR(30) | Unit Code |
| type | VARCHAR(30) | Unit Type |
| status | VARCHAR(20) | active / inactive |
| start_date | DATE | Validity Start Date |
| end_date | Nullable DATE | Validity End Date |
| created_at | TIMESTAMPTZ | Creation Timestamp |
| updated_at | TIMESTAMPTZ | Last Update Timestamp |

### Relationships

- Belongs to Company.
- Belongs to another OrganizationalUnit as Parent.
- Has many OrganizationalUnits as Children.
- Has many OrganizationalPositions.

### Database Integrity

- UNIQUE(company_id, code)
- UNIQUE(company_id, id)
- Composite Foreign Key (company_id, parent_id) → organizational_units(company_id, id)
- Foreign Key deletion policy: RESTRICT.

### Business Rules

1. يجب أن تنتمي كل وحدة إلى مؤسسة واحدة.
2. يمكن أن تكون الوحدة جذرية دون Parent.
3. يجب أن ينتمي Parent إلى المؤسسة نفسها.
4. لا يجوز أن تكون الوحدة أباً لنفسها.
5. يجب منع الدورات غير المباشرة في الهيكل التنظيمي.
6. يجب أن يكون رمز الوحدة فريداً داخل المؤسسة.
7. يمكن أن تحتوي الوحدة على وحدات فرعية.
8. يمكن أن تحتوي الوحدة على عدة مناصب تنظيمية.
9. لا يجوز حذف وحدة مرتبطة ببيانات تاريخية أو تشغيلية.
10. يمكن تعطيل الوحدة بدلاً من حذفها.
11. لا يجوز إنشاء تعيينات جديدة ضمن وحدة غير نشطة.
12. يجب أن يكون تاريخ النهاية أكبر من تاريخ البداية عند تحديده.
13. يجب أن تكون الوحدة الأم صالحة وضمن المؤسسة نفسها.
14. يمنع Service تغيير العلاقات بطريقة تؤدي إلى دورة في الهيكل التنظيمي.

### Implementation Notes

- التحقق من انتماء Parent إلى المؤسسة يتم داخل Service.
- التحقق من عدم وجود دورات في الهيكل يتم داخل Service.
- تُستخدم Transactions وRow Locks أثناء عمليات الإنشاء والتعديل.
- بعض قيود CHECK المقترحة على مستوى قاعدة البيانات مؤجلة للمراجعة التكاملية.

---

## 2.3 OrganizationalPosition

يمثل منصباً تنظيمياً تابعاً لوحدة واحدة.

### Database Structure

| Field | Type / Constraint | Description |
|---|---|---|
| id | Primary Key | Position Identifier |
| organizational_unit_id | FK → organizational_units.id | Owning Unit |
| title | VARCHAR(150) | Position Title |
| code | VARCHAR(30) | Position Code |
| description | Nullable TEXT | Description |
| status | VARCHAR(20) | active / inactive |
| created_at | TIMESTAMPTZ | Creation Timestamp |
| updated_at | TIMESTAMPTZ | Last Update Timestamp |

### Relationships

- Belongs to OrganizationalUnit.
- Has many EmployeeAssignments.

### Database Integrity

- UNIQUE(organizational_unit_id, code)
- UNIQUE(organizational_unit_id, id)
- Foreign Key deletion policy: RESTRICT.

### Business Rules

1. يجب أن يتبع كل منصب وحدة تنظيمية واحدة.
2. يمكن للوحدة امتلاك عدة مناصب.
3. يجب أن يكون رمز المنصب فريداً داخل الوحدة.
4. لا يجوز حذف منصب مرتبط بتعيينات تاريخية.
5. يمكن تعطيل المنصب بدلاً من حذفه.
6. لا يجوز إنشاء تعيين جديد على منصب غير نشط.
7. لا يجوز أن يشغل أكثر من موظف المنصب نفسه خلال الفترة الزمنية ذاتها.
8. لا يمكن نقل المنصب إلى وحدة أخرى بعد إنشائه؛ يُنشأ منصب جديد عند الحاجة.

---

# 3. Employee Module

مسؤولة عن إدارة سجلات الموظفين والتعيينات التنظيمية وتاريخها.

الكيانات الأساسية:

- Employee
- EmployeeAssignment

لا يتضمن النطاق الحالي Employment أو Employee Documents أو غيرها من الكيانات الإضافية.

## 3.1 Employee

يمثل السجل الأساسي للموظف داخل مؤسسة محددة.

### Database Structure

| Field | Type / Constraint | Description |
|---|---|---|
| id | Primary Key | Employee Identifier |
| company_id | FK → companies.id | Owning Company |
| user_id | FK → users.id, UNIQUE | Linked User Account |
| employee_number | VARCHAR(50) | Employee Number |
| first_name | VARCHAR(100) | First Name |
| middle_name | Nullable VARCHAR(100) | Middle Name |
| last_name | VARCHAR(100) | Last Name |
| date_of_birth | Nullable DATE | Date of Birth |
| created_at | TIMESTAMPTZ | Creation Timestamp |
| updated_at | TIMESTAMPTZ | Last Update Timestamp |

### Relationships

- Belongs to Company.
- Belongs to User.
- Has many EmployeeAssignments.
- Has many EmployeeWorkSchedules.

### Database Integrity

- UNIQUE(user_id)
- UNIQUE(company_id, employee_number)
- UNIQUE(company_id, id)
- Foreign Keys use RESTRICT deletion policy.

### Business Rules

1. يجب أن ينتمي كل موظف إلى مؤسسة واحدة.
2. يجب أن يكون لكل موظف حساب User مرتبط به في التنفيذ الحالي.
3. لا يجوز ربط حساب User بأكثر من موظف.
4. يجب أن يكون الرقم الوظيفي فريداً داخل المؤسسة.
5. لا يجوز تغيير company_id بعد إنشاء الموظف.
6. لا يجوز تغيير user_id بعد إنشاء الموظف.
7. يمكن تعديل الرقم الوظيفي والبيانات الشخصية وفق قواعد التحقق.
8. لا يجوز حذف موظف لديه تعيينات أو سجلات مرتبطة.
9. لا يُنشئ النظام حساب User تلقائياً عند إنشاء Employee.
10. لا يُنشئ النظام Employee تلقائياً عند إنشاء User.

### Implementation Decisions

- لا يوجد حقل preferred_name.
- لا يوجد كيان Employment في الإصدار الحالي.
- لا يوجد حذف فعلي للموظف.
- لا توجد علاقة مباشرة بين Employee وبيانات إضافية مؤجلة مثل Education أو Experience.

---

## 3.2 EmployeeAssignment

يمثل ارتباط الموظف بوحدة تنظيمية ومنصب اختياري خلال فترة زمنية محددة.

### Database Structure

| Field | Type / Constraint | Description |
|---|---|---|
| id | Primary Key | Assignment Identifier |
| company_id | FK → companies.id | Owning Company |
| employee_id | Composite FK | Assigned Employee |
| organizational_unit_id | Composite FK | Assigned Unit |
| organizational_position_id | Nullable Composite FK | Assigned Position |
| start_date | DATE | Assignment Start Date |
| end_date | Nullable DATE | Assignment End Date |
| created_at | TIMESTAMPTZ | Creation Timestamp |
| updated_at | TIMESTAMPTZ | Last Update Timestamp |

### Relationships

- Belongs to Employee.
- Belongs to Company.
- Belongs to OrganizationalUnit.
- Belongs to OrganizationalPosition (optional).

### Database Integrity

تُستخدم Composite Foreign Keys لضمان توافق المؤسسة بين السجلات:

1. (company_id, employee_id) → employees(company_id, id)
2. (company_id, organizational_unit_id) → organizational_units(company_id, id)
3. (organizational_unit_id, organizational_position_id) → organizational_positions(organizational_unit_id, id)

تُستخدم أيضاً قيود Exclusion لمنع تداخل الفترات الزمنية.

### Temporal Model

تُمثّل الفترات باستخدام PostgreSQL daterange مع `[)`:

- تاريخ البداية مشمول.
- تاريخ النهاية غير مشمول.
- NULL في end_date تعني فترة مفتوحة حتى المستقبل.

مثال:

| Assignment | Start Date | End Date |
|---|---|---|
| Assignment A | 2026-01-01 | 2026-06-01 |
| Assignment B | 2026-06-01 | NULL |

هذا الانتقال صالح؛ لأن الفترة الأولى تنتهي عند بداية الفترة الثانية دون تداخل.

### Exclusion Constraints

**Employee Overlap Constraint**

يمنع وجود أكثر من تعيين متداخل للموظف نفسه.

**Position Occupancy Constraint**

يمنع وجود أكثر من موظف يشغل المنصب نفسه خلال الفترة الزمنية ذاتها.

تُستخدم PostgreSQL GiST Exclusion Constraints مع امتداد btree_gist.

### Business Rules

1. يجب أن يرتبط كل تعيين بموظف واحد.
2. يجب أن يرتبط كل تعيين بوحدة تنظيمية واحدة.
3. يمكن أن يرتبط التعيين بمنصب واحد أو دون منصب.
4. لا يجوز أن يمتلك الموظف أكثر من تعيين واحد في أي لحظة.
5. يمكن أن توجد فترات لا يمتلك فيها الموظف تعييناً.
6. عند نقل الموظف، يُغلق التعيين السابق ويُنشأ تعيين جديد.
7. لا يجوز حذف التعيينات التاريخية.
8. لا يجوز تغيير الموظف المرتبط بالتعيين بعد إنشائه.
9. لا يجوز تعديل الوحدة أو المنصب في التعيين التاريخي باعتبار ذلك بديلاً عن إنشاء تعيين جديد.
10. يجب أن يكون تاريخ النهاية أكبر من تاريخ البداية.
11. يجب أن يتبع المنصب الوحدة التنظيمية المحددة في التعيين.
12. يجب أن تكون المؤسسة والوحدة والمنصب صالحة للتعيين وفق قواعد العمل.
13. يجب منع التداخل الزمني على مستوى قاعدة البيانات، وليس الاعتماد على فحص التطبيق وحده.

### Service Responsibilities

يتولى EmployeeAssignmentService:

- إنشاء التعيينات.
- نقل الموظفين بين الوحدات والمناصب.
- التحقق من صلاحية المؤسسة والوحدة والمنصب.
- التحقق من عدم وجود تعيينات متعارضة.
- استخدام Transactions لضمان سلامة عمليات النقل.
- استخدام Row Locks عند الحاجة.
- التعامل مع تعارضات PostgreSQL Exclusion Constraints.

---

# 4. Relationships and Cardinality

| Relationship | Cardinality |
|---|---|
| Company → OrganizationalUnit | 1:N |
| Company → Employee | 1:N |
| Company → EmployeeAssignment | 1:N |
| OrganizationalUnit → OrganizationalUnit | 1:N |
| OrganizationalUnit → OrganizationalPosition | 1:N |
| Employee → EmployeeAssignment | 1:N |
| OrganizationalUnit → EmployeeAssignment | 1:N |
| OrganizationalPosition → EmployeeAssignment | 1:N |
| User → Employee | 1:0..1 |

ملاحظة: علاقة User وEmployee اختيارية من جهة User؛ يمكن وجود حساب مستخدم دون سجل موظف. لكن Employee يتطلب user_id في التنفيذ الحالي.

---

# 5. Module Data Ownership

| Entity | Owner Module |
|---|---|
| Company | Organization |
| OrganizationalUnit | Organization |
| OrganizationalPosition | Organization |
| Employee | Employee |
| EmployeeAssignment | Employee |
| User | Identity |

### Integration Rules

1. Organization لا تعتمد على Employee.
2. Employee تعتمد على Organization للحصول على المؤسسة والوحدات والمناصب.
3. Employee لا تمتلك تعريف الوحدات أو المناصب.
4. Identity مسؤولة عن حسابات المستخدمين والمصادقة.
5. Employee تستخدم User Reference دون امتلاك منطق المصادقة.
6. لا يُسمح بالاعتماد الدائري بين الوحدات.
7. تُحافظ العلاقات على سلامة البيانات باستخدام Foreign Keys المناسبة.

---

# 6. Database Integrity and Deletion Policies

## 6.1 Unique Constraints

| Table | Constraint | Purpose |
|---|---|---|
| companies | UNIQUE(code) | تفرد رمز المؤسسة |
| organizational_units | UNIQUE(company_id, code) | تفرد رمز الوحدة داخل المؤسسة |
| organizational_positions | UNIQUE(organizational_unit_id, code) | تفرد رمز المنصب داخل الوحدة |
| employees | UNIQUE(company_id, employee_number) | تفرد الرقم الوظيفي داخل المؤسسة |
| employees | UNIQUE(user_id) | منع ربط الحساب بأكثر من موظف |
| attendance_days | UNIQUE(company_id, employee_id, attendance_date) | سجل يومي واحد للموظف |

## 6.2 Foreign Key Policies

1. استخدام RESTRICT لحماية البيانات المرتبطة.
2. تجنب Cascade Delete للكيانات ذات الأهمية التاريخية.
3. عدم حذف Employee أو EmployeeAssignment فعلياً في النطاق الحالي.
4. تعطيل الكيانات التنظيمية بدلاً من حذفها عند استخدامها.
5. عدم تغيير العلاقات الأساسية للسجلات التاريخية.

## 6.3 Soft Deletes

لا يُستخدم Soft Deletes تلقائياً لجميع الكيانات.

يُحدد استخدامه وفق متطلبات الاحتفاظ بالبيانات والحاجة التشغيلية.

الحالة التشغيلية للكيان (`status`) مستقلة عن حالة الحذف (`deleted_at`).

---

# 7. API and Application Architecture

تعتمد الوحدتان على RESTful API مع Versioning:

`/api/v1`

### Application Layers

| Layer | Responsibility |
|---|---|
| Routes | تعريف مسارات API |
| Controllers | تنسيق الطلب والاستجابة |
| Form Requests | التحقق من المدخلات |
| Services | تنفيذ قواعد الأعمال |
| Models | تمثيل البيانات والعلاقات |
| API Resources | تنسيق البيانات المرسلة |
| ApiResponse | توحيد استجابات API |

### API Response Contract

استجابة النجاح:

```json
{
    "success": true,
    "message": "Operation completed successfully.",
    "data": {},
    "meta": null,
    "errors": null
}
```

استجابة الخطأ:

```json
{
    "success": false,
    "message": "An error occurred.",
    "data": null,
    "meta": null,
    "errors": null
}
```

### HTTP Error Classification

| HTTP Status | Meaning |
|---|---|
| 401 | Unauthenticated |
| 403 | Forbidden |
| 404 | Resource Not Found |
| 409 | Business Conflict |
| 422 | Validation Error |
| 429 | Too Many Requests |
| 500 | Internal Server Error |

تُدار الاستثناءات المشتركة من خلال Exception Handler المركزي.

يُستخدم:

- ValidationException لأخطاء المدخلات وقواعد التحقق.
- ConflictException للتعارضات التشغيلية وحالات تضارب البيانات.
- QueryException لا تُعرض تفاصيلها الداخلية للعميل.

تُحفظ الاستجابة بنفس عقد API الموحد.

---

# 8. Testing Strategy

تعتمد الاختبارات على Laravel Feature Tests مع RefreshDatabase.

### Organization Module

تشمل الاختبارات:

- Company operations.
- OrganizationalUnit operations.
- OrganizationalPosition operations.
- Validation rules.
- Relationships and company boundaries.
- Authentication requirements.

### Employee Module

تشمل الاختبارات:

- Employee operations.
- EmployeeAssignment creation.
- Employee transfer.
- Employee overlap prevention.
- Position occupancy prevention.
- Company and unit consistency.
- Position and unit consistency.
- Transaction rollback.
- Exception handling.

### Exception Handling Tests

يجب التحقق من:

- ConflictException → HTTP 409.
- ValidationException → HTTP 422.
- AuthenticationException → HTTP 401.

لا تعتبر الاختبارات وحدها بديلاً عن مراجعة قيود قاعدة البيانات أو اختبار التزامن.

---

# 9. Deferred Features

الخصائص التالية خارج نطاق التنفيذ الحالي:

1. Organizational Structure Versioning.
2. Organizational Unit History.
3. Organizational Position History.
4. Employment Records.
5. Employee Documents.
6. Employee Education.
7. Employee Experience.
8. Employee Contact Information.
9. Employee Address.
10. Employee Certifications.
11. Advanced Audit History.
12. Advanced Organizational Hierarchy Rules.

تُضاف هذه الخصائص عند ظهور متطلبات عمل واضحة، مع مراجعة تأثيرها على الوحدات الحالية.

---

# 10. Architectural Decisions

| Decision | Status |
|---|---|
| Modular Monolith | Approved |
| Separate Organization and Employee Modules | Approved |
| Company as Independent Entity | Implemented |
| OrganizationalUnit as Hierarchical Entity | Implemented |
| Branch as OrganizationalUnit Type | Approved |
| Separate OrganizationalPosition Entity | Implemented |
| Employee Separate from User | Implemented |
| Employee requires User Account | Implemented |
| Company-level Employee Ownership | Implemented |
| Employment Entity | Deferred |
| One Assignment per Employee at Any Moment | Implemented |
| Historical Employee Assignments | Implemented |
| PostgreSQL Exclusion Constraints | Implemented |
| Composite Foreign Keys | Implemented |
| Organizational Structure Versioning | Deferred |
| BranchDetails Entity | Deferred |
| Soft Deletes | Deferred |

---

# 11. Implementation Status

## Organization Module

| Component | Status |
|---|---|
| Company Migration | Completed |
| Company Model | Completed |
| Company Service | Completed |
| Company Requests | Completed |
| Company Resource | Completed |
| Company Controller and Routes | Completed |
| Company Tests | Passed |
| OrganizationalUnit Migration | Completed |
| OrganizationalUnit Model | Completed |
| OrganizationalUnit Service | Completed |
| OrganizationalUnit Requests | Completed |
| OrganizationalUnit Resource | Completed |
| OrganizationalUnit Controller and Routes | Completed |
| OrganizationalUnit Tests | Passed |
| OrganizationalPosition Migration | Completed |
| OrganizationalPosition Model | Completed |
| OrganizationalPosition Service | Completed |
| OrganizationalPosition Requests | Completed |
| OrganizationalPosition Resource | Completed |
| OrganizationalPosition Controller and Routes | Completed |
| OrganizationalPosition Tests | Passed |

## Employee Module

| Component | Status |
|---|---|
| Employee Migration | Completed |
| Employee Model | Completed |
| Employee Service | Completed |
| Employee Requests | Completed |
| Employee Resource | Completed |
| Employee Controller and Routes | Completed |
| Employee Tests | Passed |
| EmployeeAssignment Migration | Completed |
| EmployeeAssignment Model | Completed |
| EmployeeAssignment Service | Completed |
| EmployeeAssignment Requests | Completed |
| EmployeeAssignment Resource | Completed |
| EmployeeAssignment Controller and Routes | Completed |
| EmployeeAssignment Service Tests | Passed |
| EmployeeAssignment Controller Tests | Passed |
| Exception Handling Integration Tests | Passed |

## Remaining Work

1. إكمال المراجعة التكاملية للوحدتين.
2. مراجعة الصلاحيات وPolicies بعد إكمال الوحدات.
3. مراجعة التزامن والقيود وقواعد الأعمال.
4. استكمال توثيق API وPostman.
5. مراجعة الأداء والفهارس عند الحاجة.

---

# 12. Final Notes

تمثل هذه الوثيقة التصميم المعتمد والتنفيذ الحالي لوحدتي Organization وEmployee.

يجب تحديثها عند تغيير أي قرار معماري أو قاعدة عمل مؤثرة.

لا يُعتبر أي قرار مؤجل جزءاً من التنفيذ الحالي حتى تتم الموافقة عليه وتنفيذه وتوثيقه بصورة مستقلة.

تظل المراجعة التكاملية النهائية ضرورية قبل اعتبار الوحدتين جاهزتين للإنتاج.