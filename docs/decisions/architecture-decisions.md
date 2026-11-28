# Architecture Decision Records (ADR)

**Project:** HR-TDP  
**Architecture:** Modular Monolith  
**Database:** PostgreSQL  
**Last Updated:** 2026-11-27

---

# 1. Purpose

تسجل هذه الوثيقة القرارات المعمارية والتقنية المؤثرة في تصميم وتطوير HR-TDP.

يجب أن يحتوي كل قرار على:

- القرار المعتمد.
- الحالة الحالية.
- السياق والمشكلة.
- البدائل التي تمت دراستها.
- أسباب الاختيار.
- الآثار والقيود الناتجة عنه.

لا تستبدل هذه الوثيقة التوثيق التفصيلي للوحدات أو قاعدة البيانات أو API، وإنما تكملها.

---

# 2. Architecture Decisions

## ADR-001: Modular Monolith Architecture

**Status:** Accepted

### Context
يحتاج النظام إلى تقسيم واضح للمسؤوليات مع الحفاظ على بساطة التطوير والنشر في المرحلة الحالية.

### Decision
اعتماد Modular Monolith Architecture، بحيث تكون كل وحدة مستقلة منطقياً داخل التطبيق، مع استخدام قاعدة بيانات مشتركة.

### Alternatives Considered
- Traditional Monolithic Architecture without module boundaries.
- Microservices Architecture.

### Rationale
- تقليل التعقيد التشغيلي.
- سهولة تطوير النظام ونشره.
- الحفاظ على حدود واضحة بين الوحدات.
- إمكانية استخراج خدمات مستقلة مستقبلاً عند وجود حاجة فعلية.

### Consequences
- يجب احترام حدود ملكية البيانات بين الوحدات.
- يجب تجنب الاعتماد الدائري.
- لا يعني الفصل المنطقي وجود قواعد بيانات مستقلة لكل وحدة.

---

## ADR-002: Module Data Ownership

**Status:** Accepted

### Context
تتشارك الوحدات بيانات مترابطة، وقد يؤدي عدم تحديد الملكية إلى تداخل المسؤوليات.

### Decision
كل Module مسؤولة عن تعريف وإدارة الكيانات التابعة لها.

### Current Ownership

| Module | Responsibilities |
|---|---|
| Core | Shared application infrastructure |
| Identity | User accounts and authentication |
| Organization | Companies and organizational structure |
| Employee | Employee records and assignments |
| Attendance | Work schedules and attendance records |

### Consequences
- لا يجوز لوحدة امتلاك منطق أعمال وحدة أخرى.
- يمكن استخدام Models والعلاقات اللازمة للتكامل دون نقل ملكية الكيان.
- يجب أن يكون اتجاه الاعتماد واضحاً.

---

## ADR-003: Database Strategy

**Status:** Accepted

### Context
يحتاج النظام إلى سلامة مرجعية وقيود زمنية قوية، خصوصاً في التعيينات والحضور.

### Decision
اعتماد PostgreSQL كقاعدة بيانات موحدة للنظام.

### Rationale
- دعم Composite Foreign Keys.
- دعم Transactions وRow-Level Locks.
- دعم Range Types.
- دعم GiST Indexes وExclusion Constraints.
- توفير قيود قوية لحماية سلامة البيانات.

### Consequences
- بعض القيود تعتمد على إمكانيات PostgreSQL ولا يمكن نقلها مباشرة إلى قواعد بيانات أخرى.
- يجب اختبار Migrations على PostgreSQL الفعلي.
- يجب توثيق القيود غير التقليدية مثل Exclusion Constraints.

---

## ADR-004: API Versioning

**Status:** Accepted

### Context
قد تتغير واجهات API مع تطور النظام، ويجب تقليل تأثير التغييرات على العملاء الحاليين.

### Decision
استخدام URL-based API Versioning.

### Current Version

`/api/v1`

### Consequences
- تضاف التغييرات غير المتوافقة مع الإصدارات الحالية إلى إصدار API جديد عند الحاجة.
- لا تُضاف Version جديدة لمجرد إضافة Endpoint متوافق.

---

## ADR-005: Application Layer Responsibilities

**Status:** Accepted

### Context
يجب منع تضخم Controllers وتكرار قواعد الأعمال.

### Decision
اعتماد التقسيم التالي:

| Component | Responsibility |
|---|---|
| Routes | تعريف المسارات |
| Controllers | تنسيق HTTP Requests and Responses |
| Form Requests | Input Validation |
| Services | Business Logic |
| Models | Data Representation and Relationships |
| API Resources | Response Data Transformation |
| Support | Shared Application Utilities |

### Rationale
- فصل المسؤوليات.
- سهولة الاختبار.
- تقليل التكرار.
- إمكانية إعادة استخدام منطق الأعمال.

### Consequences
يجب ألا تتحول Services إلى طبقة عامة تحتوي جميع وظائف النظام؛ بل تكون مسؤولة عن عمليات المجال المرتبطة بها.

---

## ADR-006: No Repository Layer by Default

**Status:** Accepted

### Context
إضافة Repository وInterfaces لكل Model قد تنتج طبقات إضافية دون فائدة عملية.

### Decision
عدم استخدام Repository Pattern أو Interfaces بشكل افتراضي.

يُستخدم Eloquent مباشرة داخل Services.

### Rationale
- تقليل Boilerplate.
- الاستفادة من قدرات Eloquent.
- عدم إنشاء Abstractions لا تحقق حاجة فعلية.

### Reconsideration Conditions
يمكن إعادة تقييم القرار إذا ظهرت حاجة واضحة إلى:
- تعدد مصادر البيانات.
- تبديل آلية التخزين.
- وجود استعلامات معقدة تستحق عزلها.
- وجود Abstraction لها قيمة اختبارية أو معمارية حقيقية.

---

## ADR-007: Authentication Strategy

**Status:** Accepted

### Context
يحتاج النظام إلى مصادقة API تدعم تطبيقات الواجهة الأمامية.

### Decision
استخدام Laravel Fortify لإدارة وظائف المصادقة الخلفية، وLaravel Sanctum لإدارة API Token Authentication.

### Current Implementation
- User Registration.
- Login.
- Bearer Token Issuance.
- Authenticated User Endpoint.
- Logout.
- Token Revocation.

### Deferred
- استكمال تدفقات Two-Factor Authentication.
- Passkeys Integration.
- مراجعة تدفقات المصادقة الإضافية.
- مراجعة سياسات الأمان النهائية.

### Consequences
يجب أن تتم عمليات المصادقة من خلال Identity، دون أن تعيد الوحدات الأخرى تنفيذ منطق المصادقة.

---

## ADR-008: Unified API Response Contract

**Status:** Accepted

### Context
تعدد أشكال استجابات API يجعل التعامل مع الأخطاء والنجاح أكثر تعقيداً في الواجهة الأمامية.

### Decision
اعتماد عقد موحد لجميع استجابات API.

### Success Response

```json
{
    "success": true,
    "message": "Operation completed successfully.",
    "data": {},
    "meta": null,
    "errors": null
}
```

### Error Response

```json
{
    "success": false,
    "message": "An error occurred.",
    "data": null,
    "meta": null,
    "errors": null
}
```

### Consequences
- استخدام ApiResponse لتنسيق الاستجابات.
- استخدام API Resources لتنسيق البيانات.
- توحيد أخطاء HTTP من خلال Exception Handler المركزي.
- عدم كشف تفاصيل SQL أو Stack Traces للعميل.

---

## ADR-009: Centralized Exception Handling

**Status:** Accepted

### Context
توزيع معالجة الاستثناءات داخل Controllers يؤدي إلى تكرار المنطق واختلاف استجابات API.

### Decision
اعتماد Exception Handler مركزي لمعالجة استثناءات API وتحويلها إلى الاستجابة الموحدة.

### Exception Classification

| Exception | HTTP Status | Usage |
|---|---:|---|
| AuthenticationException | 401 | Authentication Required |
| AuthorizationException | 403 | Permission Denied |
| NotFoundHttpException | 404 | Resource Not Found |
| ModelNotFoundException | 404 | Model Not Found |
| ValidationException | 422 | Invalid Input or Validation Rules |
| ConflictException | 409 | Business or State Conflict |
| TooManyRequestsHttpException | 429 | Rate Limit Exceeded |
| Unexpected Exceptions | 500 | Internal Server Error |

### ConflictException

يوضع الاستثناء المشترك في:

`app/Support/Exceptions/ConflictException.php`

يُستخدم عندما تكون العملية غير صالحة بسبب حالة النظام الحالية أو تعارض مع عملية أخرى، وليس لمجرد وجود مدخل غير صحيح.

أمثلة:
- وجود تعيين متداخل للموظف.
- إشغال المنصب خلال الفترة المطلوبة.
- محاولة نقل موظف دون تعيين حالي.
- محاولة تنفيذ عملية لا تُحدث أي تغيير فعلي عند اشتراط وجود تغيير.

### ValidationException

يُستخدم عندما تكون المدخلات غير صالحة أو لا تحقق قواعد التحقق الخاصة بالعملية.

### Database Exceptions

- لا تُعرض تفاصيل SQL للعميل.
- لا يتم تحويل جميع QueryException إلى ConflictException.
- تتم معالجة PostgreSQL constraint violations المعروفة بصورة محددة.
- يجب الحفاظ على تسجيل الأخطاء داخلياً لأغراض التشخيص.

### Verification

تم اختبار تحويل:
- ConflictException إلى HTTP 409.
- ValidationException إلى HTTP 422.

من خلال Feature Tests على مستوى HTTP.

---

## ADR-010: Database Integrity over Application-Only Validation

**Status:** Accepted

### Context
قد تحدث عمليات متزامنة تؤدي إلى تجاوز فحوصات التطبيق التقليدية.

### Decision
استخدام Database Constraints لحماية قواعد البيانات الحرجة، مع الاحتفاظ بالتحقق داخل Services لتقديم أخطاء مفهومة.

### Applied Techniques
- Foreign Keys.
- Composite Foreign Keys.
- Unique Constraints.
- Exclusion Constraints.
- Transactions.
- Row-Level Locks.

### Rationale
لا يمكن الاعتماد على فحص التطبيق وحده لضمان عدم حدوث تعارضات عند تنفيذ طلبين متزامنين.

### Consequences
يجب أن تكون قواعد الأعمال الحرجة محمية على مستوى التطبيق وقاعدة البيانات عندما تسمح طبيعة القاعدة بذلك.

---

## ADR-011: Historical Data Preservation

**Status:** Accepted

### Context
تحتوي المنصة على بيانات تاريخية لا يجوز أن يؤدي تعديل الكيانات الحالية إلى إفساد معناها التاريخي.

### Decision
اعتماد سياسة المحافظة على السجلات التاريخية.

### Rules
- استخدام RESTRICT في العلاقات التي تتطلب المحافظة على البيانات.
- عدم حذف التعيينات التاريخية.
- عدم استخدام Cascade Delete بشكل افتراضي.
- إنشاء سجل جديد عند حدوث تغيير تاريخي بدلاً من تعديل السجل السابق بطريقة تفقد التاريخ.

### Consequences
قد تتطلب بعض التغييرات إنشاء كيانات جديدة بدلاً من تعديل الكيانات الحالية.

---

## ADR-012: No Soft Deletes by Default

**Status:** Accepted

### Context
Soft Deletes قد تضيف تعقيداً إلى الاستعلامات والعلاقات دون وجود حاجة موحدة لجميع الكيانات.

### Decision
عدم تفعيل Soft Deletes تلقائياً لجميع Models.

يُحدد استخدامها لكل كيان بناءً على متطلبات العمل والاحتفاظ بالبيانات.

### Consequences
- حالة status مستقلة عن deleted_at.
- لا يُضاف deleted_at دون مبرر.
- يجب عدم استخدام Soft Deletes بديلاً عن سياسات الاحتفاظ بالسجلات التاريخية.

---

## ADR-013: PHP Backed Enums and Database Representation

**Status:** Accepted

### Context
تحتاج قيم الحالات والأنواع إلى تعريف واضح وثابت داخل التطبيق.

### Decision
استخدام PHP Backed Enums مع تخزين القيم في أعمدة نصية داخل قاعدة البيانات.

### Rationale
- وضوح القيم داخل التطبيق.
- سهولة استخدام Enums في Models وValidation.
- تجنب الارتباط المباشر بتعريف PostgreSQL ENUM عند الحاجة إلى تعديل القيم.

### Consequences
يجب أن تتطابق قيم Enums مع القيم المقبولة في قاعدة البيانات.

يمكن مراجعة إضافة CHECK Constraints في مرحلة المراجعة التكاملية.

---

## ADR-014: Testing Strategy

**Status:** Accepted

### Context
يحتاج النظام إلى التحقق من قواعد الأعمال والتكامل بين الطبقات.

### Decision
استخدام Laravel Feature Tests للتحقق من العمليات الأساسية وسلوك HTTP.

### Testing Scope
- Service Business Rules.
- HTTP Endpoints.
- Authentication.
- Validation.
- Exception Handling.
- Database Constraints.
- Transaction Rollbacks.
- Relationships and Data Integrity.

### Consequences
لا يُعتبر نجاح اختبارات Services وحده كافياً للتحقق من سلوك API؛ يجب اختبار الاستجابة النهائية عبر HTTP.

---

# 3. Deferred Architectural Decisions

القرارات التالية لم تُعتمد نهائياً أو أُجّلت:

| Topic | Status | Notes |
|---|---|---|
| Authorization Policies | Deferred | تُراجع بعد إكمال الوحدات |
| Spatie Permission Integration | Deferred | الصلاحيات النهائية لم تُعتمد |
| Localization | Deferred | توحيد رسائل API لاحقاً |
| Advanced Audit Architecture | Deferred | حسب متطلبات التدقيق |
| Microservices Extraction | Deferred | لا توجد حاجة حالية |
| Repository Abstraction | Not Planned | يعاد تقييمه عند الحاجة |
| Advanced Caching Strategy | Deferred | بعد ظهور متطلبات الأداء |
| Advanced Event Architecture | Deferred | وفق حالات الاستخدام |
| Advanced Exception Logging | Pending Review | ضمن مراجعة التشغيل والإنتاج |

---

# 4. Decision Maintenance

1. يجب توثيق القرارات المعمارية المؤثرة فور اعتمادها.
2. يجب عدم تعديل قرار قديم بصمت إذا تغيرت أسبابه أو آثاره.
3. عند استبدال قرار، يُحدّث Status القرار القديم ويُضاف قرار جديد يوضح سبب التغيير.
4. يجب أن تتوافق هذه الوثيقة مع التنفيذ الفعلي.
5. التفاصيل الخاصة بكل Module توثّق في ملفات Architecture الخاصة بها.
6. تفاصيل الجداول والقيود توثّق في Database Documentation.
7. تفاصيل API توثّق في API Documentation وPostman.

---

# 5. Review Status

**Last Review:** 2026-11-27

القرارات المسجلة تمثل الأساس المعماري الحالي للمشروع.

تبقى بعض القرارات بحاجة إلى مراجعة تكاملية عند اكتمال جميع الوحدات، خصوصاً:

- Authorization and Permissions.
- Database Integrity.
- Concurrency.
- API Security.
- Performance.
- Logging and Monitoring.