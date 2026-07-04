---
name: DB presentation structure
overview: "هيكل شرح واضح لـ 22 جدول Medi-Connect قدام الدكاترة: 6 مجموعات منطقية، رسمة واحدة، سيناريو، وأسئلة متوقعة — بدون سرد كل جدول لوحده."
todos: []
isProject: false
---

# شرح جداول Medi-Connect بالـ presentation

## الفكرة الأساسية (جملة وحدة تفتح فيها)

> *“الـ database مقسومة حسب أدوار النظام: مين المستخدم، وين بيتعالج، شو سجلاته الطبية، وكيف بيتواصل مع الطبيب والـ AI.”*

ما تعدّي الـ 22 table واحد واحد. الدكاترة بدهم **منطق**، مش قائمة.

---

## رسمة واحدة على سلايد (الأهم)

قسّم الجداول لـ **6 مجموعات** (boxes)، مش 22 اسم:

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

**قول قدامهم:**

> “عندنا 22 جدول، بس منطقيًا 6 طبقات. كل طبقة بتخدم جزء من الـ use cases.”

---

## شو تقول عن كل مجموعة (30–40 ثانية لكل وحدة)

### 1) Identity — `users` (جدول واحد مركزي)
- كل الأدوار بنفس الجدول: patient, doctor, facility_admin, super_admin
- في حقول إضافية للـ ML cardio (gender, age, height, weight…)
- **جملة قوية:** “ما عملنا جدول منفصل لكل role؛ الـ role column بيفرّق الصلاحيات.”

### 2) Organization — facilities + facility_users + facility_admins
- المستشفى/المختبر/الصيدلية
- مين admin عالـ facility، ومين patients مرتبطين فيها
- **جملة:** “هيدا الـ multi-facility model.”

### 3) Clinical data — قلب النظام الطبي
| Table | دورها بجملة |
|--------|-------------|
| `health_readings` | ضغط، نبض، سكر (patient self-tracking) |
| `medical_records` | header للسجل (LAB / Image / Text) |
| `lab_results` / `imaging_results` | تفاصيل + `image_path` للملفات |
| `medications` | أدوية المريض + reminders (`reminder_time`) |
| `medication_usage` | وصف الطبيب (من وصف، أي facility) |

**جملة مهمة:**  
> “`medical_records` هو الـ parent؛ lab و imaging children. هيك منقدر نربط النتيجة بالـ facility والمريض.”

### 4) Access & care coordination
| Table | دورها |
|--------|--------|
| `access_permissions` | المريض بيشارك سجله مع doctor/facility |
| `doctor_patients` | علاقة doctor–patient |
| `doctor_visits` | زيارات وملاحظات سريرية |
| `doctor_availability` | أوقات دوام الطبيب |
| `appointments` | طلب مواعيد (pending/accepted/rejected/rescheduled) |

**جملة privacy:**  
> “ما في doctor بيشوف كل المرضى؛ بس اللي المريض عطاه permission.”

### 5) AI & RAG (الجزء البحثي — ركّز هون قدام الدكاترة)
| Table | دورها |
|--------|--------|
| `ai_conversations` / `ai_chat_history` | شات المساعد العام (patient/doctor) |
| `rag_lab_chunks` | نصوص lab + embeddings للبحث الدلالي |
| `rag_lab_queries` | log للأسئلة والـ scores |
| `rag_lab_conversations` / `rag_lab_messages` | محادثات RAG مع مصادر (sources) |

**جملة بحثية:**  
> “الـ RAG ما بيرد من الإنترنت عشوائي؛ بيسترجع من lab results الخاصة بنفس المريض فقط (scoped by patient_id).”

### 6) Operations — `reports_log`
- facility بتعمل reports (lab/imaging/patients/full)
- بس log مين ولّد التقرير ومتى

---

## سلايدات مقترحة (3–4 بس لهالجزء)

1. **Overview diagram** — الـ 6 مجموعات (الرسمة فوق)
2. **Clinical core** — medical_records → lab/imaging + medications (zoom-in)
3. **Privacy & appointments** — access_permissions + appointments flow
4. **AI/RAG** — chunks → retrieve → answer (مع patient_id isolation)

ما تعمل سلايد فيه 22 اسم بخط صغير.

---

## أسئلة متوقعة من الدكاترة + إجابات قصيرة

**“ليش 22 جدول؟ كتير؟”**  
> “كل جدول بيمثل entity وحدة (normalization). فصلنا lab عن imaging لأن الحقول مختلفة، وفصلنا AI عن clinical data لأن الـ embeddings والـ chat history مش جزء من السجل الطبي الرسمي.”

**“وين الـ security؟”**  
> “`access_permissions` + كل RAG queries مفلترة بـ `patient_id` من الـ session، مش من الـ client.”

**“وين الصور؟”**  
> “الملفات على الديسك بـ `uploads/`؛ بالـ DB بس `image_path`. هيك الـ DB خفيفة والملفات منفصلة.”

**“في جداول زائدة؟”**  
> “شلنا اللي ما بيستخدمهم الكود. الباقي كله مربوط بـ use case واضح.”

---

## جملة ختامية للسلايد

> “الـ schema مصممة حول المريض: بياناته، صلاحيات المشاركة، مسار الرعاية، وطبقات الذكاء الاصطناعي فوق السجل المخبري — بدون خلط المسؤوليات.”

---

## نصيحة عرض (دقيقة)

- ابدأ بالرسمة، مش بالقائمة
- احكي **سيناريو**: مريض يسجّل قراءة → يرفع lab → يشارك طبيب → يسأل RAG
- وأنت بتحكي السيناريو، أشر على المجموعة المعنية بالرسمة
- إذا سألوا عن جدول محدد، عندك الجداول جاهزة بس ما تفتح فيهم العرض

ما في تعديل كود لهالمهمة — بس طريقة شرح.