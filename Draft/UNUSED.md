# Medi-Connect — Unused / Legacy Code Inventory

> **Purpose:** This file lists code, files, prompts, and endpoints that are **not wired into the current production UI flow**. Unused standalone PHP files were **renamed to `.md`** and moved under **`draft/`** so Apache/PHP will not execute them — source is preserved for later reuse.
>
> **Location:** All paths below are under `draft/` unless noted (e.g. live app files stay at project root).
>
> **Last reviewed:** 2026-06-15  
> **Active Lab AI path:** `patient/lab-rag.php` → `rag/ask.php` → `rag/engine.php`  
> **Active Health AI path:** `patient/ai-assistant.php` → `includes/ai-api.php`  
> **Active Imaging path:** `patient/ai-imaging-analysis.php` → `includes/ai-api.php`

### Restore an archived file

1. Copy or move from `draft/` back to the original folder.
2. Rename `.md` → `.php`.

```powershell
cd c:\wamp64\www\medi-connect
Copy-Item draft\api\health-ask.md api\health-ask.php
```

---

## Archived files (`.php` → `.md`)

These were unused standalone scripts/pages. Content is still PHP inside the `.md` file.

| Archived path | Original role |
|---------------|---------------|
| `api/health-ask.md` | Standalone health chat API |
| `api/lab-analyze.md` | Legacy lab analysis API |
| `api/patient/lab-rag.md` | REST Lab RAG (mobile-ready) |
| `patient/ml-health-predictor.md` | ML predictor UI |
| `patient/ml-predict-handler.md` | ML predictor backend |
| `patient/cardio-check.md` | Cardio KNN JSON API |
| `includes/ml-knn.md` | Generic KNN engine |
| `includes/ml-sample-data.md` | ML demo sample data |
| `includes/ml-cardio-service.md` | Cardio ML service |
| `includes/ml-cardio-php.md` | PHP cardio model inference |
| `includes/ml-python.md` | Python ML subprocess helper |
| `tst.md` | AI smoke test |
| `test-api-call.md` | Manual ai-api test |
| `test-lmstudio.md` | LM Studio test |
| `test-ml.md` | ML test |
| `verify-ai.md` | AI verification |
| `debug-lmstudio.md` | LM Studio debug |
| `lm-studio-setup.md` | LM Studio setup |
| `check-db.md` | DB check |
| `check-imaging.md` | Imaging check |
| `fix-duplicate.md` | One-time duplicate fix |
| `add-image-path-columns.md` | One-time migration |
| `update_passwords.md` | Admin password utility |
| `reset.md` | Reset utility |

---

## Quick reference — what IS used

| Feature | Entry point | Backend |
|---------|-------------|---------|
| Lab RAG | `patient/lab-rag.php` | `rag/ask.php`, `rag/engine.php` |
| General AI chat | `patient/ai-assistant.php`, `doctor/ai-assistant.php` | `includes/ai-api.php` |
| Imaging AI | `patient/ai-imaging-analysis.php` | `includes/ai-api.php` (`explain_imaging`, `imaging_chat`) |
| Mobile REST API | `api/patient/*.php`, `api/doctor/*.php` | Various |

---

## 1. Unused prompts (`includes/enhanced-prompts.php`)

These constants/functions are **defined but not called** by the active RAG pipeline (`rag/engine.php`).

| Symbol | Lines (approx.) | Status | Notes |
|--------|-----------------|--------|-------|
| `RAG_CONTEXT_PROMPT` | ~194 | Unused | RAG uses `RAG_LAB_CLINICAL_PROMPT` instead |
| `build_rag_analysis_prompt()` | ~252 | Unused | No callers anywhere in the project |
| `STRUCTURED_LAB_ANALYSIS_PROMPT` | ~272 | Orphan | Only reached via `generate_quick_analysis_prompt()` → legacy lab API |
| `generate_quick_analysis_prompt()` | ~302 | Orphan | Only used by `generate_professional_lab_analysis()` |

### Partially duplicate health prompts

| Symbol | Used by | Notes |
|--------|---------|-------|
| `HEALTH_ASSISTANT_SYSTEM_PROMPT` | `build_health_assistant_prompt()` → `ollama_call_with_system()` | Only reached from `api/health-ask.md` (archived) |
| `build_health_assistant_prompt()` | `ollama_call_with_system()` | Same as above |
| `build_general_health_system_prompt()` | `ai-api.php`, `api/patient/ai.php`, `api/doctor/ai.php` | **This is the live health assistant prompt** |

### Prompts that ARE used (for contrast)

| Symbol | Used by |
|--------|---------|
| `RAG_LAB_CLINICAL_PROMPT` | `rag/engine.php` → `rag_answer_from_chunks()` |
| `RAG_CLINICAL_BRIEF_PROMPT` | `rag/engine.php` → `rag_clinical_brief_interpretation()` |
| `build_rag_clinical_user_message()` | `rag/engine.php` |
| `IMAGING_ANALYSIS_SYSTEM_PROMPT` | `build_imaging_analysis_prompts()` → imaging flows |
| `STRUCTURED_IMAGING_ANALYSIS_OUTPUT` | Same |
| `build_imaging_analysis_prompts()` | `includes/ai-functions.php` → imaging analysis |
| `LAB_ANALYSIS_SYSTEM_PROMPT` | `ollama_call_with_system('lab')` → legacy lab API only |

### Inline prompt (not in enhanced-prompts.php)

| Location | Purpose |
|----------|---------|
| `rag/engine.php` ~line 2380 | Vision OCR prompt for lab report images |

---

## 2. Orphan API endpoints (archived as `.md`)

No page or JS `fetch()` in the live UI references these.

| File | What it does | Why unused |
|------|--------------|------------|
| `api/health-ask.md` | Health chat via `ollama_call_with_system()` | No frontend link; superseded by `includes/ai-api.php` |
| `api/lab-analyze.md` | Lab analysis via `generate_professional_lab_analysis()` | No frontend link; superseded by Lab RAG |
| `api/patient/lab-rag.md` | REST wrapper around `rag/engine.php` | Prepared for mobile/API clients; web uses `rag/ask.php` directly |

---

## 3. Legacy lab AI (replaced by Lab RAG)

Still present in `includes/ai-api.php` and `includes/ai-functions.php` but **no live page calls them**.

| Piece | Location | Status |
|-------|----------|--------|
| `explain_lab` action | `includes/ai-api.php` | Dead — no UI caller |
| `lab_chat` action | `includes/ai-api.php` | Dead — no UI caller |
| `explain_lab_result()` | `includes/ai-functions.php` | Only called from dead actions above |
| `lmstudio_analyze_lab_image()` | `includes/lmstudio-functions.php` | Called from dead `lab_chat` / `api/patient/ai.php` lab_chat |
| `LabAnalyzer` class | `assets/js/ai-chat.js` | Defined but **never instantiated** (`new LabAnalyzer()` nowhere) |
| `lab_chat` action | `api/patient/ai.php` | Mobile API only; no app wired |

**Old lab UI references (archived in markdown only):**

- `patient/lab-analysis.txt`
- `patient/aicode.md` (sections referencing `lab_chat`)
- `patient/tstpatientfullcode.md`

---

## 4. Unused `ai-api.php` actions

| Action | Status | Notes |
|--------|--------|-------|
| `medgamma_analyze` | No frontend caller | Handler exists; imaging page uses `explain_imaging` / `imaging_chat` |
| `lmstudio_analyze` | No frontend caller | Same |
| `diagnosis` | No frontend caller | `handleDiagnosis()` + `get_ai_diagnosis_suggestions()` exist; doctor UI mentions it in text only |
| `explain_lab` | Dead | See section 3 |
| `lab_chat` | Dead | See section 3 |

### Still active in `ai-api.php`

- `chat` (general assistant)
- `history`, `list_conversations`, `delete_conversation`, `clear_history`
- `explain_imaging`, `imaging_chat`

---

## 5. Orphan ML pages & duplicate ML stacks (archived as `.md`)

Neither page was linked from `patient/includes/sidebar.php`. All related PHP files were renamed to `.md`.

| File | Role |
|------|------|
| `patient/ml-health-predictor.md` | KNN health predictor UI (CSV upload) |
| `patient/ml-predict-handler.md` | Backend for ml-health-predictor |
| `patient/cardio-check.md` | JSON API for cardio KNN |
| `includes/ml-knn.md` | Generic KNN engine |
| `includes/ml-cardio-service.md` | Cardio-specific ML service |
| `includes/ml-cardio-php.md` | PHP inference from `ml/models/cardio_php.json` |
| `includes/ml-python.md` | Shell out to Python |
| `includes/ml-sample-data.md` | Sample data for KNN demo |

**Training / model files (dev-only, not runtime UI):**

- `ml/cardio_knn.py`
- `ml/export_php_model.py`
- `ml/requirements.txt`
- `ml/models/cardio_meta.json`
- `ml/models/cardio_php.json`
- `cardio.csv`
- `Data Preparation Use Case - Complete Solution.ipynb`
- `Chapters 4&5 - Building, Training, and Evaluation of Machine Learning Models - KNN Use Case - Spring 2026 (2).ipynb`

---

## 6. Dev / test / one-off scripts

Archived PHP scripts are now `.md`. Batch helper unchanged.

| File | Purpose |
|------|---------|
| `tst.md` | Smoke test for `ai-functions.php` and prompts |
| `test-api-call.md` | Manual `ai-api.php` test |
| `test-lmstudio.md` | LM Studio connectivity test |
| `test-ml.md` | ML test (references removed `ml-functions.php`) |
| `verify-ai.md` | AI verification script |
| `debug-lmstudio.md` | LM Studio debug |
| `lm-studio-setup.md` | Setup helper |
| `check-db.md` | DB check |
| `check-imaging.md` | Imaging check |
| `fix-duplicate.md` | One-time fix for duplicate `explain_lab_result` |
| `add-image-path-columns.md` | One-time DB migration |
| `update_passwords.md` | Admin password utility |
| `reset.md` | Reset utility |
| `scripts/start-ollama.bat` | Start Ollama on Windows (still active) |

---

## 7. Documentation / code dumps (not executed)

Backup copies of pages or notes — not loaded by PHP.

| File | Contents |
|------|----------|
| `patient/tstpatientfullcode.md` | Full patient page code snapshot |
| `patient/aicode.md` | AI-related code notes |
| `patient/lab-analysis.txt` | Old lab analysis UI (pre-RAG) |
| `doctor/tstdoctorfullcode..md` | Doctor pages snapshot |
| `doctor/ai-assistant.txt` | Doctor AI assistant copy |
| `facility/tstfacilityfullcode` | Facility pages snapshot |
| `dashbordfullcodes.txt` | Dashboard code dump |
| `super-admin/superfullcode.txt` | Super-admin snapshot |
| `FIXES_SUMMARY.md` | Past fix notes |

---

## 8. Duplicate SQL / config artifacts

| File | Notes |
|------|-------|
| `database/001_schema.sql` | **Canonical** schema (used by `database/migrate.php`) |
| `database/002_seed_dev.sql` | Dev seed data |
| `database/003_upgrade_existing.sql` | Upgrade script |
| `database.sql` | Extra dump — not referenced by migrate |
| `mediconnectproject.sql` | Extra dump — not referenced by migrate |

---

## 9. Duplicate RAG entry points

| Endpoint | Used by | Notes |
|----------|---------|-------|
| `rag/ask.php` | `patient/lab-rag.php` | **Active** web endpoint |
| `api/patient/lab-rag.md` | Archived | Same engine; REST shape for future mobile app |

---

## 10. Functions worth knowing (defined but rarely / never hit)

| Function | File | Reachability |
|----------|------|--------------|
| `build_rag_analysis_prompt()` | `enhanced-prompts.php` | Never called |
| `generate_professional_lab_analysis()` | `ai-functions.php` | Only `api/lab-analyze.md` (archived) |
| `ollama_call_with_system()` | `ai-functions.php` | `api/health-ask.md`, `generate_professional_lab_analysis()` |
| `get_ai_diagnosis_suggestions()` | `ai-diagnosis-functions.php` | Only `ai-api.php` `diagnosis` action (no UI) |
| `medgamma_analyze_imaging()` | `medgamma-functions.php` | `ai-api.php` `medgamma_analyze` (no UI) |

---

## 11. How to re-enable something

### Lab analysis (old non-RAG way)

1. Add UI that calls `includes/ai-api.php` with `action=explain_lab` or `action=lab_chat`
2. Or rename `api/lab-analyze.md` → `api/lab-analyze.php` and wire a page to it
3. Uses `LAB_ANALYSIS_SYSTEM_PROMPT` / `STRUCTURED_LAB_ANALYSIS_PROMPT`

### Lab RAG via REST API

1. Rename `api/patient/lab-rag.md` → `api/patient/lab-rag.php`
2. Point mobile app to that endpoint (same actions as `rag/ask.php`)
3. Requires `api/_bootstrap.php` auth token/session

### Health assistant via standalone API

1. Rename `api/health-ask.md` → `api/health-ask.php`
2. POST with `message` + optional `conversation_id`
3. Uses `HEALTH_ASSISTANT_SYSTEM_PROMPT` (not `build_general_health_system_prompt`)

### ML health predictor

1. Rename `patient/ml-health-predictor.md` and `patient/ml-predict-handler.md` back to `.php`
2. Rename `includes/ml-knn.md`, `includes/ml-sample-data.md`, `includes/ml-python.md` back to `.php`
3. Add to `patient/includes/sidebar.php`:
   ```php
   ['id' => 'ml-health-predictor', 'href' => 'ml-health-predictor.php', 'icon' => '🧠', 'label' => 'ML Health Predictor'],
   ```
4. For cardio: rename `patient/cardio-check.md` + `includes/ml-cardio-*.md` back to `.php`

### Differential diagnosis (doctor)

1. Add UI in `doctor/ai-assistant.php` that POSTs `action=diagnosis` + `symptoms` to `ai-api.php`
2. Backend already implements `handleDiagnosis()`

### Unused RAG context prompt

1. In `rag/engine.php` → `rag_answer_from_chunks()`, replace or supplement `RAG_LAB_CLINICAL_PROMPT` with output from `build_rag_analysis_prompt($context, $question)`

---

## 12. Suggested tags when searching

```bash
# Archived endpoints (.md)
api/health-ask.md
api/lab-analyze.md
api/patient/lab-rag.md

# Legacy lab in ai-api (still .php — dead actions only)
explain_lab
lab_chat

# Unused prompt symbols (inside enhanced-prompts.php)
RAG_CONTEXT_PROMPT
build_rag_analysis_prompt

# Archived ML (.md)
patient/ml-health-predictor.md
patient/cardio-check.md
```

---

*This inventory was generated from static analysis of includes, grep for callers, and sidebar/menu wiring. If you add a new page or mobile client, update this file.*
