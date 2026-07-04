# Medi-Connect Database — Presentation Script

**Audience:** professors / jury  
**Duration for this part:** ~4–6 minutes  
**Tables:** 22 (grouped into 6 layers — do not list them one by one)

---

## Opening line (say this first)

> “الـ database مقسومة حسب أدوار النظام: مين المستخدم، وين بيتعالج، شو سجلاته الطبية، وكيف بيتواصل مع الطبيب والـ AI.”

Then:

> “عندنا 22 جدول، بس منطقيًا **6 طبقات**. كل طبقة بتخدم جزء من الـ use cases.”

---

## Slide 1 — Overview diagram (most important)

**Title:** Database architecture — 6 logical layers

```mermaid
flowchart TB
  subgraph identity [1_Identity]
    users
  end
  subgraph org [2_Organization]
    facilities
    facility_users
    facility_admins
  end
  subgraph clinical [3_ClinicalData]
    health_readings
    medical_records
    lab_results
    imaging_results
    medications
    medication_usage
  end
  subgraph access [4_AccessAndCare]
    access_permissions
    doctor_patients
    doctor_visits
    doctor_availability
    appointments
  end
  subgraph ai [5_AI_and_RAG]
    ai_conversations
    ai_chat_history
    rag_lab_chunks
    rag_lab_queries
    rag_lab_conversations
    rag_lab_messages
  end
  subgraph ops [6_Operations]
    reports_log
  end
  users --> clinical
  users --> access
  facilities --> clinical
  facilities --> access
  clinical --> ai
```

**Speaker note:** Point at the diagram. Do not read all 22 names.

---

## Slide 2 — Clinical core (zoom-in)

**Title:** Clinical data model

```mermaid
flowchart LR
  medical_records -->|LAB| lab_results
  medical_records -->|Image| imaging_results
  users -->|patient| medical_records
  facilities --> medical_records
  users -->|patient| medications
  medications --> medication_usage
  users -->|patient| health_readings
```

| Table | One-line role |
|--------|----------------|
| `health_readings` | ضغط، نبض، سكر (patient self-tracking) |
| `medical_records` | header للسجل (LAB / Image / Text) |
| `lab_results` / `imaging_results` | تفاصيل + `image_path` للملفات |
| `medications` | أدوية المريض + reminders (`reminder_time`) |
| `medication_usage` | وصف الطبيب (من وصف، أي facility) |

**Key sentence:**

> “`medical_records` هو الـ parent؛ lab و imaging children. هيك منقدر نربط النتيجة بالـ facility والمريض.”

**Images:** files on disk under `uploads/`; DB stores only `image_path`.

---

## Slide 3 — Privacy and appointments

**Title:** Access control and care coordination

| Table | Role |
|--------|------|
| `access_permissions` | المريض بيشارك سجله مع doctor/facility |
| `doctor_patients` | علاقة doctor–patient |
| `doctor_visits` | زيارات وملاحظات سريرية |
| `doctor_availability` | أوقات دوام الطبيب |
| `appointments` | طلب مواعيد (pending / accepted / rejected / rescheduled) |

**Privacy sentence:**

> “ما في doctor بيشوف كل المرضى؛ بس اللي المريض عطاه permission.”

**Appointment flow (optional verbal):**

Patient requests → doctor accepts / rejects / proposes `alt_date` + `alt_time` + `doctor_note`.

---

## Slide 4 — AI and RAG (research focus)

**Title:** AI assistant and lab RAG (patient-scoped)

| Table | Role |
|--------|------|
| `ai_conversations` / `ai_chat_history` | شات المساعد العام (patient / doctor) |
| `rag_lab_chunks` | نصوص lab + embeddings للبحث الدلالي |
| `rag_lab_queries` | log للأسئلة والـ scores |
| `rag_lab_conversations` / `rag_lab_messages` | محادثات RAG مع مصادر (`sources`) |

```mermaid
flowchart LR
  lab_results --> rag_lab_chunks
  rag_lab_chunks -->|retrieve by patient_id| answer
  answer --> rag_lab_messages
```

**Research sentence:**

> “الـ RAG ما بيرد من الإنترنت عشوائي؛ بيسترجع من lab results الخاصة بنفس المريض فقط (scoped by `patient_id`).”

---

## Layers 1, 2, 6 — short verbal notes (no extra slides needed)

### 1) Identity — `users`
- كل الأدوار بنفس الجدول: `patient`, `doctor`, `facility_admin`, `super_admin`
- حقول ML cardio: gender, age_years, height_cm, weight_kg, cholesterol_level, smoke, alco, active
- **Sentence:** “ما عملنا جدول منفصل لكل role؛ الـ `role` column بيفرّق الصلاحيات.”

### 2) Organization — `facilities`, `facility_users`, `facility_admins`
- مستشفى / مختبر / عيادة / صيدلية
- مين admin عالـ facility، ومين patients مرتبطين فيها
- **Sentence:** “هيدا الـ multi-facility model.”

### 6) Operations — `reports_log`
- facility reports: lab / imaging / patients / full
- log: مين ولّد التقرير ومتى

---

## Live scenario (walk the diagram)

Tell this story while pointing at layers:

1. **Patient** يسجّل قراءة ضغط → `health_readings` (Clinical)
2. **Facility** ترفع lab → `medical_records` + `lab_results` (Clinical + Organization)
3. **Patient** يشارك طبيب → `access_permissions` (Access)
4. **Patient** يطلب موعد → `appointments` (Access)
5. **Patient** يسأل عن نتيجة lab → RAG tables (AI)

---

## Expected questions — short answers

**“ليش 22 جدول؟ كتير؟”**  
> “كل جدول بيمثل entity وحدة (normalization). فصلنا lab عن imaging لأن الحقول مختلفة، وفصلنا AI عن clinical data لأن الـ embeddings والـ chat history مش جزء من السجل الطبي الرسمي.”

**“وين الـ security؟”**  
> “`access_permissions` + كل RAG queries مفلترة بـ `patient_id` من الـ session، مش من الـ client.”

**“وين الصور؟”**  
> “الملفات على الديسك بـ `uploads/`؛ بالـ DB بس `image_path`. هيك الـ DB خفيفة والملفات منفصلة.”

**“في جداول زائدة؟”**  
> “شلنا اللي ما بيستخدمهم الكود. الباقي كله مربوط بـ use case واضح.”

---

## Closing sentence (last slide / end of section)

> “الـ schema مصممة حول المريض: بياناته، صلاحيات المشاركة، مسار الرعاية، وطبقات الذكاء الاصطناعي فوق السجل المخبري — بدون خلط المسؤوليات.”

---

## Delivery checklist

- [ ] Start with the **diagram**, not a table list
- [ ] Speak in **layers** (6), not 22 names
- [ ] Use the **patient scenario** while pointing at boxes
- [ ] Spend extra time on **AI/RAG** (research value)
- [ ] Keep Q&A answers to **one or two sentences**

**Source of truth for install:** [`medi_connect_full.sql`](medi_connect_full.sql) (22 tables + data).
