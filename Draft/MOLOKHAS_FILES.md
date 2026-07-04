# Medi-Connect — Molakhas dyal l-files

> **Tari5:** 30/06/2026  
> **Projet:** Plateforme médicale PHP (WAMP) — patients, doctors, facilities, super-admin, AI local (Ollama + LM Studio), RAG lab, ML cardio KNN.

---

## Vue générale

Medi-Connect hiya application web PHP li katgérer:
- **Comptes** (patient, doctor, facility_admin, super_admin)
- **Dossiers médicaux** (lab, imaging, visits, medications, health readings)
- **AI locale** (chat, lab RAG, imaging analysis) bla cloud obligatoire
- **API REST** (`api/`) pour mobile / Flutter
- **ML cardio** (KNN) partiellement intégré f dashboard patient

**~184 fichiers** f projet. L-app live katkhdem men root; l-code l-qdim / test kayn f `Draft/`.

---

## Structure dyal l-dossiers

| Dossier | Chnou fih | Status |
|---------|-----------|--------|
| `/` | Pages publiques: login, register, index, about, forgot/reset password | ✅ Actif |
| `patient/` | Interface patient (12 pages menu + ML fichiers) | ✅ Actif |
| `doctor/` | Interface médecin | ✅ Actif |
| `facility/` | Interface établissement (lab, imaging upload) | ✅ Actif |
| `super-admin/` | Administration globale | ✅ Actif |
| `includes/` | Config, DB, AI, ML, mail, helpers | ✅ Actif |
| `api/` | REST API (auth, patient, doctor, facility, super-admin, public) | ✅ Actif |
| `rag/` | Moteur RAG lab (embeddings + chat) | ✅ Actif |
| `database/` | Migrations SQL canoniques | ✅ Actif |
| `ml/` | Training Python + modèles exportés JSON | 🔧 Dev only |
| `assets/` | CSS + JS | ✅ Actif |
| `scripts/` | `start-ollama.bat` | ✅ Actif |
| `Draft/` | Archives, tests, copies `.md` dyal PHP ma-khdémch | ❌ Ma-kayt-chargech |
| `uploads/` | Fichiers uploadés (si kayn) | ✅ Runtime |

---

## 1. Pages publiques (root)

| File | Chnou fih | Chnou ma-fihch |
|------|-----------|----------------|
| `index.php` | Page d'accueil | — |
| `login.php` | Connexion session PHP | JWT mobile (kayn f `api/auth/`) |
| `register.php` | Inscription | — |
| `about.php` | À propos | — |
| `forgot-password.php` / `reset-password.php` | Reset mot de passe web | — |
| `verify-email.php` | Vérification email | Ma-khdémch ila `MAIL_VERIFICATION_ENABLED=false` |
| `.env` / `.env.example` | Config (DB, Ollama, LM Studio, mail) | Secrets réels f `.env` (ma-t-commitich) |
| `.htaccess` | Rewrite / sécurité Apache | — |

---

## 2. Patient (`patient/`)

### Pages f menu (sidebar) — **actives**

| File | Chnou fih |
|------|-----------|
| `dashboard.php` | Stats + **cardio ML risk card** (appelle `cardio-check.php`) |
| `medical-records.php` | Consultation dossiers |
| `upload-document.php` | Upload documents |
| `health-readings.php` | Tension, glucose, heart rate |
| `medications.php` | Médicaments |
| `appointments.php` | Visites médicales |
| `share-records.php` | Partage avec médecins |
| `book-appointment.php` | Prise de RDV |
| `ai-assistant.php` | Chat AI général → `includes/ai-api.php` |
| `ai-imaging-analysis.php` | Analyse images médicales → `ai-api.php` |
| `lab-rag.php` | **Lab RAG Assistant** → `rag/ask.php` |
| `profile.php` | Profil patient |

### Fichiers patient **ma-menchouch f menu** (orphan / partiel)

| File | Chnou fih | Problème |
|------|-----------|----------|
| `ml-health-predictor.php` | UI KNN (upload CSV) | ❌ Ma-kaynch f sidebar — ma-accessiblech men menu |
| `ml-predict-handler.php` | Backend dyal ml-health-predictor | ❌ Orphan (kaytsenna UI) |
| `cardio-check.php` | API JSON cardio KNN | ⚠️ Kayt-appel **gheir** men `dashboard.php` (ma-page standalone) |
| `lab-analysis.txt` | Ancienne UI lab (texte) | ❌ Legacy, ma-khdémch |
| `includes/sidebar.php` | Menu navigation | Ma-fihch lien ML predictor |

---

## 3. Doctor (`doctor/`)

| File | Chnou fih | Chnou ma-fihch |
|------|-----------|----------------|
| `dashboard.php` | Tableau de bord | — |
| `patient-records.php` | Dossiers patients autorisés | — |
| `add-notes.php` | Ajout visites / notes cliniques (`doctor_visits`) | Intégration AI diagnosis |
| `appointments.php` | RDV | — |
| `ai-assistant.php` | Chat AI → `ai-api.php` | Action `diagnosis` ma-m-rabtach f UI |
| `edit_profile.php` / `profile.php` / `view_profile.php` | Profil médecin | — |
| `my-patients.php` | Liste patients | ⚠️ Ma-kaynch f sidebar (fichier kayn) |
| `ai-assistant.txt` | Copie texte notes | ❌ Documentation seulement |

---

## 4. Facility (`facility/`)

| File | Chnou fih |
|------|-----------|
| `dashboard.php` | Dashboard établissement |
| `upload-lab-results.php` | Upload résultats lab |
| `upload-imaging.php` | Upload imaging |
| `manage-records.php` | Gestion dossiers |
| `my-patients.php` | Patients |
| `reports.php` | Rapports |
| `profile.php` | Profil |
| `tstfacilityfullcode` | Dump code | ❌ Archive |

---

## 5. Super Admin (`super-admin/`)

| File | Chnou fih |
|------|-----------|
| `dashboard.php` | Stats globales |
| `manage-users.php` | Utilisateurs |
| `manage-facilities.php` | Établissements |
| `all-records.php` | Tous les dossiers |
| `profile.php` | Profil admin |
| `superfullcode.txt` | Dump | ❌ Archive |

---

## 6. Includes — cœur dyal l-app (`includes/`)

### Config & infrastructure

| File | Chnou fih | Chnou ma-fihch |
|------|-----------|----------------|
| `config.php` | Connexion MySQL, `BASE_URL`, auto-migration schema | — |
| `env.php` | Chargeur `.env` | — |
| `db-schema.php` | Migrations runtime (tables manquantes) | — |
| `mailer.php` | Envoi email SMTP | Ma-khdémch sans config mail |
| `specialties.php` | Liste spécialités médecins | — |
| `doctor-helpers.php` | Helpers médecin | — |

### AI — Ollama (chat général)

| File | Chnou fih | Chnou ma-fihch |
|------|-----------|----------------|
| `ollama-config.php` | Host, model (`qwen2.5:1.5b`), clinical model, timeout | — |
| `ai-functions.php` | `ollama_*`, context patient, chat history, imaging prompts (~1149 lignes) | Fonctions legacy lab (`explain_lab_result`) — dead |
| `ai-api.php` | **Endpoint JSON central** pour frontend AI (~872 lignes) | Actions mortes: `explain_lab`, `lab_chat`, `diagnosis`, `medgamma_analyze`, `lmstudio_analyze` |
| `ai-diagnosis-functions.php` | Suggestions diagnostic | ❌ Ma-kaynch caller f UI |
| `enhanced-prompts.php` | Prompts cliniques v3 (~255 lignes) | Prompts unused: `RAG_CONTEXT_PROMPT`, `build_rag_analysis_prompt()`, `HEALTH_ASSISTANT_SYSTEM_PROMPT` (archived API) |

### AI — LM Studio / MedGemma (vision + clinical)

| File | Chnou fih | Chnou ma-fihch |
|------|-----------|----------------|
| `lmstudio-config.php` | Host port 1234, models | — |
| `lmstudio-functions.php` | Chat LM Studio, lab image analyze (~555 lignes) | `lmstudio_analyze_lab_image()` — dead (legacy lab) |
| `medgamma-config.php` | Config MedGemma | — |
| `medgamma-functions.php` | `medgamma_analyze_imaging()` | ❌ Ma-kaynch frontend caller |

### Fichiers exemple / ma-m-rabtinch

| File | Chnou fih | Status |
|------|-----------|--------|
| `llama_clinical_workflow.php` | Prompts OCR + clinical Llama 3.1 (exemple) | ❌ **Ma-kayt-includech** f projet |
| `complete_workflow_example.php` | Workflow OCR → analyse (démo) | ❌ **Ma-kayt-includech** |

### ML — Cardio KNN

| File | Chnou fih | Status |
|------|-----------|--------|
| `ml-cardio-service.php` | Service cardio (PHP + Python fallback) | ✅ Dashboard |
| `ml-cardio-php.php` | Inférence depuis `ml/models/cardio_php.json` | ✅ |
| `ml-python.php` | Subprocess Python | ✅ Fallback |
| `ml-knn.php` | Moteur KNN générique | ⚠️ Seulement `ml-predict-handler.php` |
| `ml-sample-data.php` | Données démo KNN | ⚠️ Orphan |
| `ml-knn.php` | KNN engine | Partiel |

---

## 7. RAG Lab (`rag/`)

| File | Chnou fih | Chnou ma-fihch |
|------|-----------|----------------|
| `engine.php` | **Moteur principal** (~3110 lignes): schema, embeddings Ollama, cosine search, chat LM Studio, OCR vision, conversations | — |
| `ask.php` | Endpoint JSON: `ask`, `history`, `list_conversations`, `delete_conversation`, `reindex` | — |
| `config.php` | Config RAG (backend, timeout, tokens) | — |
| `.htaccess` | Protection | — |

**Flow actif:** `patient/lab-rag.php` → `rag/ask.php` → `rag/engine.php`

**Tables créées:** `rag_lab_chunks`, `rag_lab_queries`, `rag_lab_conversations`, `rag_lab_messages`

**Ma-kaynch:** endpoint REST mobile (`api/patient/lab-rag.php`) — archived f `Draft/`

---

## 8. API REST (`api/`)

| Dossier | Chnou fih |
|---------|-----------|
| `_bootstrap.php` | Auth token, CORS, JSON |
| `auth/` | login, register, forgot/reset password |
| `patient/` | dashboard, records, AI, appointments, visits, medications, health-readings, permissions, pharmacies, facilities, profile |
| `doctor/` | dashboard, patients, visits, appointments, AI, profile, availability, facilities, upload-results, patient-records |
| `facility/` | dashboard, patients, lab-results, imaging, records, reports, profile |
| `super-admin/` | dashboard, users, facilities, records, profile |
| `public/` | doctors list, doctor profile (sans auth) |
| `home.php` | Home API |

**Ma-kaynch f api/ live (archived f Draft):**
- `api/health-ask.php` → `Draft/api/health-ask.md`
- `api/lab-analyze.php` → `Draft/api/lab-analyze.md`
- `api/patient/lab-rag.php` → `Draft/api/patient/lab-rag.md`

---

## 9. Database (`database/`)

| File | Chnou fih |
|------|-----------|
| `001_schema.sql` | **Schema canonique** (users, facilities, lab_results, imaging, visits, permissions, AI chat tables…) |
| `002_seed_dev.sql` | Données dev |
| `003_upgrade_existing.sql` | Upgrade legacy |
| `004_ml_user_fields.sql` | Champs ML pour users |
| `migrate.php` | Runner migrations |
| `upgrade_legacy.php` | Upgrade one-shot |

**Tables principales:** `users`, `facilities`, `medical_records`, `lab_results`, `imaging_results`, `medications`, `doctor_visits`, `access_permissions`, `appointments`, `health_readings`, + tables RAG + AI chat.

**Duplicates (ma-kayt-sta3mlouch men migrate):** `Draft/database.sql`, `Draft/mediconnectproject.sql`

---

## 10. ML / Data Science (`ml/` + `cardio.csv`)

| File | Chnou fih | Status |
|------|-----------|--------|
| `cardio.csv` | Dataset entraînement (~70000 lignes) | 🔧 Training only |
| `ml/cardio_knn.py` | Script entraînement KNN | 🔧 Dev |
| `ml/export_php_model.py` | Export modèle vers PHP JSON | 🔧 Dev |
| `ml/requirements.txt` | Dépendances Python | 🔧 Dev |
| `ml/models/cardio_php.json` | Modèle inférence PHP | ✅ Runtime |
| `ml/models/cardio_meta.json` | Métadonnées modèle | ✅ Runtime |

**Ma-kaynch f production UI:** page `ml-health-predictor.php` (KNN upload CSV) — fichier kayn walakin ma-menchouch f menu.

---

## 11. Draft (`Draft/`) — archives

**Ma-kayt-chargech men l-app.** Contient:

- `UNUSED.md` — inventaire détaillé code mort (référence complète)
- `README.md` — explication dossier Draft
- Copies `.md` dyal PHP archivés (rename `.md` → `.php` bach t-restaurih)
- Notebooks Jupyter (KNN use case)
- Scripts test: `tst.md`, `test-lmstudio.md`, `verify-ai.md`, `check-db.md`…
- Dumps code: `tstpatientfullcode.md`, `tstdoctorfullcode..md`

**⚠️ Doublons:** bzaf dyal fichiers kaynin **live** f root **w** copies f Draft (ex: `ml-cardio-service`, `cardio-check`). Live = `.php` f root; Draft = backup `.md`.

---

## 12. AI — chnou khdém w chnou la

### ✅ Chemins actifs (production UI)

```
Patient AI Chat:     ai-assistant.php  →  includes/ai-api.php  (action=chat)
Doctor AI Chat:      ai-assistant.php  →  includes/ai-api.php  (action=chat)
Imaging AI:          ai-imaging-analysis.php  →  ai-api.php  (explain_imaging, imaging_chat)
Lab RAG:             lab-rag.php  →  rag/ask.php  →  rag/engine.php
Cardio ML:           dashboard.php  →  cardio-check.php  →  ml-cardio-service.php
Mobile AI:           api/patient/ai.php, api/doctor/ai.php
```

### ❌ Ma-m-rabtach / dead code

| Composant | Fin |
|-----------|-----|
| `explain_lab`, `lab_chat` | Legacy lab AI (remplacé par RAG) |
| `diagnosis` action | Backend kayn, UI doctor ma-kat-postich |
| `medgamma_analyze`, `lmstudio_analyze` | Handlers kaynin, ma-caller |
| `api/health-ask`, `api/lab-analyze` | Archived → Draft |
| `ml-health-predictor.php` | Fichier kayn, menu ma-fihch |
| `llama_clinical_workflow.php` | Exemple standalone |
| `complete_workflow_example.php` | Démo standalone |
| Prompts: `RAG_CONTEXT_PROMPT`, `build_rag_analysis_prompt()` | Defined, never called |
| `LabAnalyzer` class f `assets/js/ai-chat.js` | Defined, never instantiated |

### Services externes requis

| Service | Usage | Config |
|---------|-------|--------|
| **Ollama** (port 11434) | Chat général, embeddings RAG | `OLLAMA_*` f `.env` |
| **LM Studio** (port 1234) | MedGemma vision, clinical Llama 3.1 | `LMSTUDIO_*`, `MEDGAMMA_*` |
| **MySQL** | Toutes données | `DB_*` f `.env` |
| **Python** (optionnel) | Fallback ML cardio | `ml-python.php` |

---

## 13. Assets & scripts

| File | Chnou fih |
|------|-----------|
| `assets/css/style.css` | Styles app (patient/doctor) |
| `assets/css/public.css` | Styles pages publiques |
| `assets/js/main.js` | JS général |
| `assets/js/ai-chat.js` | Chat UI + `LabAnalyzer` (unused class) |
| `scripts/start-ollama.bat` | Démarre Ollama Windows |

---

## 14. Résumé rapide — chnou kayn w chnou naqes

### ✅ Kayn w khdém

- Auth web + API
- CRUD dossiers médicaux (patient, doctor, facility)
- AI chat patient/doctor (Ollama)
- Lab RAG avec citations (Ollama embeddings + LM Studio clinical)
- Imaging analysis (MedGemma via LM Studio)
- Cardio risk f dashboard (KNN)
- Migrations DB automatiques
- API mobile complète (sauf lab-rag REST)

### ⚠️ Kayn walakin ma-m-kammlach / orphan

- `ml-health-predictor.php` — UI KNN ma-f menu
- `doctor/my-patients.php` — ma-f sidebar
- Doublons live + Draft pour ML files
- Actions mortes f `ai-api.php`

### ❌ Ma-kaynch / ma-khdémch

- Lab analysis ancien (`explain_lab`, `lab_chat`)
- Diagnostic AI doctor (backend only)
- REST `api/patient/lab-rag.php` (archived)
- Email verification (si désactivé)
- Intégration Tesseract OCR native (exemple seulement f `complete_workflow_example.php`)
- Tests automatisés (PHPUnit, etc.)
- README principal f root (gheir `Draft/` docs)

---

## 15. Fichiers li 3ndek ma7loulin daba f IDE

| File | Lignes | Rôle |
|------|--------|------|
| `includes/ai-api.php` | ~872 | Endpoint JSON AI — switch actions chat/history/imaging/legacy |
| `includes/ollama-config.php` | 35 | Config Ollama depuis `.env` |
| `includes/ai-functions.php` | ~1149 | Fonctions Ollama + context patient |
| `includes/enhanced-prompts.php` | ~255 | Prompts système cliniques |
| `includes/lmstudio-functions.php` | ~555 | LM Studio API |
| `rag/engine.php` | ~3110 | Moteur RAG complet |
| `doctor/add-notes.php` | 258 | Formulaire ajout visites/notes |
| `cardio.csv` | ~70002 | Dataset ML entraînement |

---

## Références

- Inventaire détaillé code mort: [`Draft/UNUSED.md`](Draft/UNUSED.md)
- Archives: [`Draft/README.md`](Draft/README.md)
- Config exemple: [`.env.example`](.env.example)

---

*Had l-molakhas t-genera men analyse statique dyal structure, sidebars, grep callers, w headers dyal fichiers. Ila zedti page jdida wla mobile client, 7fed had fichier.*
