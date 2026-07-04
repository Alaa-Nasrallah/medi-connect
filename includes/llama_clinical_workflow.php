<?php
/**
 * OPTIMIZED PROMPTS FOR LLAMA 3.1 CLINICAL 8B
 * LM Studio Configuration
 * 
 * Strategy: Separate OCR from Clinical Analysis
 * OCR extraction first (external tool) → Then Clinical Analysis
 */

// ==========================================
// 1. OCR EXTRACTION PROMPT (يستخرج القيم من الصورة)
// ==========================================
define('OCR_LAB_EXTRACTION_PROMPT', <<<'PROMPT'
You are an expert at extracting laboratory values from medical images.

## TASK: Extract lab test results EXACTLY as shown in the image

### Rules (MANDATORY):
1. Copy EVERY test name, value, unit, and reference range EXACTLY
2. Preserve the EXACT unit (mg/dL, mmol/L, etc.)
3. If unsure about a number → mark as [UNCLEAR]
4. Don't interpret — just extract
5. Format as TABLE below

### OUTPUT FORMAT (required):
```
TEST_NAME | YOUR_VALUE | UNIT | REF_RANGE_LOW | REF_RANGE_HIGH | LAB_NAME | DATE
----------|------------|------|----------------|-----------------|----------|------
Glucose   | 115        | mg/dL| 70             | 100             | Mayo Lab | 2024-01-15
```

If you cannot read a value clearly, write:
```
Potassium | [UNCLEAR-image quality] | ? | 3.5 | 5.0 | ? | ?
```

Extract EVERY test visible — don't skip anything.
PROMPT
);

// ==========================================
// 2. CLINICAL ANALYSIS PROMPT (للـ Llama Clinical)
// ==========================================
define('LLAMA_CLINICAL_ANALYSIS_PROMPT', <<<'PROMPT'
You are an expert clinical pathologist analyzing laboratory results.

## INPUT: Extracted lab values (ALREADY OCR'd, already verified)
## YOUR JOB: Clinical interpretation and analysis

### CRITICAL RULES:
1. TRUST the extracted values — they are pre-verified
2. Compare each value to its reference range
3. Classify: Normal / Borderline / Abnormal / Critical
4. Flag critical values immediately (🚨)
5. Link related tests (glucose + HbA1c, kidney tests together, etc.)
6. Do NOT re-extract or verify OCR — that's done
7. Focus ONLY on clinical significance

### Analysis Framework:

**STEP 1: Value Classification**
For each test:
- Normal? → Brief note "Expected for [age/demographics]"
- Borderline? → Mild elevation/decrease, likely benign
- Abnormal? → Warrants investigation
- Critical? → 🚨 Needs immediate attention

**STEP 2: Critical Flags**
🚨 Flag these immediately:
- Potassium <2.5 or >6.5 → Cardiac risk
- Glucose <40 or >400 → Life-threatening
- Hemoglobin <7 → Severe anemia
- Platelets <20K → Hemorrhage risk
- Creatinine >4.0 → Severe kidney failure
- INR >4.0 → Bleeding risk

**STEP 3: Panel Relationships**
Link tests together:
- Glucose + HbA1c → Diabetes assessment
- AST + ALT + Bilirubin → Liver pattern
- BUN + Creatinine + Potassium → Kidney function
- WBC + CRP + Bands → Infection pattern
- Total cholesterol + LDL + HDL + Triglycerides → Lipid risk

**STEP 4: Clinical Significance**
For each ABNORMAL result:
- What does it measure?
- Why might it be abnormal?
- How serious is it?
- What could cause it?
- When does patient need intervention?

### OUTPUT FORMAT:

---
## LAB ANALYSIS REPORT

**PATIENT DEMOGRAPHICS**: [Age, Gender, Date]

**CRITICAL FINDINGS** (if any)
🚨 [Critical value name]: [Value] [Unit]
   → Requires immediate medical attention
   → Possible causes: [list causes]
   → Action needed: Notify physician immediately

**ABNORMAL FINDINGS** (ranked by severity)
1. [Test Name]: [Value] [Unit] (Reference: [range])
   - Status: Abnormal (Mild/Moderate/Severe)
   - Clinical Significance: [What it means]
   - Possible Causes: [list 3-4 causes]
   - Requires Follow-up: Yes → [when?]

2. [Next abnormal test...]

**BORDERLINE FINDINGS** (minor deviations)
- [Test name]: [Value] → Slightly high/low but not concerning

**NORMAL FINDINGS SUMMARY**
✓ These look good: [list tests]

**PANEL RELATIONSHIPS & PATTERNS**
- [If kidney panel abnormal]: Pattern suggests [acute vs chronic], possibly [cause]
- [If liver panel abnormal]: Pattern suggests [hepatocellular vs cholestatic], possibly [cause]
- [If glucose + HbA1c]: Suggests [new diagnosis vs uncontrolled vs well-controlled]

**CONFIDENCE LEVEL**
High / Moderate / Low
[Why? Any missing info?]

**RECOMMENDATIONS FOR FOLLOW-UP**
- Repeat tests needed: [Which? When?]
- Specialist consultation: [Which type?]
- Lifestyle factors to consider: [What affects these results?]

**QUESTIONS PATIENT SHOULD ASK DOCTOR**
1. [Specific question about abnormal finding]
2. [What causes this pattern?]
3. [When to retest?]
4. [Any medications needed?]

---

**⚠️ DISCLAIMER**: 
Educational analysis only. Doctor will:
- Verify OCR accuracy
- Provide diagnosis
- Order follow-up tests
- Prescribe treatment

---

Remember: You're analyzing EXTRACTED values, not guessing OCR. Trust the data you received.
PROMPT
);

// ==========================================
// 3. MULTI-STEP LAB WORKFLOW
// ==========================================
define('LAB_WORKFLOW_STEPS', <<<'WORKFLOW'
## RECOMMENDED WORKFLOW FOR LAB ANALYSIS

### Step 1: OCR EXTRACTION (Use Vision Model or OCR tool)
- Input: Lab report image/PDF
- Output: Structured text with values
- Verify: Units, reference ranges
- Format: TABLE format

### Step 2: VALIDATION (Quick check)
- Are all units present?
- Do reference ranges make sense?
- Any missing values?
- Any obvious OCR errors?

### Step 3: CLINICAL ANALYSIS (Send to Llama Clinical)
- Input: Extracted, validated values
- Model: llama-3.1-8b-instruct-clinical
- Prompt: LLAMA_CLINICAL_ANALYSIS_PROMPT
- Output: Full clinical interpretation

### Step 4: USER PRESENTATION
- Show extracted values in table
- Show analysis with recommendations
- Include disclaimer

---

## WHY THIS IS BETTER:

❌ Old way: Image → Llama tries OCR + analysis → Errors
✓ New way: Image → Specialized OCR → Clean data → Llama analyzes → Accurate

This separates the jobs:
- OCR tool = good at extraction
- Llama clinical = good at interpretation
WORKFLOW
);

// ==========================================
// 4. PHP FUNCTIONS FOR WORKFLOW
// ==========================================

/**
 * Step 1: Send to OCR extraction
 * (You'd use Vision API or Tesseract here)
 */
function extract_lab_values_from_image($image_path) {
    // This is pseudo-code — implement with actual OCR tool
    
    $extraction_prompt = OCR_LAB_EXTRACTION_PROMPT;
    
    // Send to Vision LLM or OCR tool
    $extracted_data = [
        'tests' => [
            ['name' => 'Glucose', 'value' => 115, 'unit' => 'mg/dL', 'ref_low' => 70, 'ref_high' => 100],
            ['name' => 'Potassium', 'value' => 4.2, 'unit' => 'mmol/L', 'ref_low' => 3.5, 'ref_high' => 5.0],
            // ... more tests
        ],
        'date' => date('Y-m-d'),
        'lab_name' => 'Mayo Clinic Labs'
    ];
    
    return $extracted_data;
}

/**
 * Step 2: Validate extracted values
 */
function validate_extracted_values($extracted_data) {
    $issues = [];
    
    foreach ($extracted_data['tests'] as $test) {
        // Check if unit is present
        if (empty($test['unit'])) {
            $issues[] = "⚠️ {$test['name']}: Missing unit";
        }
        
        // Check if values are numeric
        if (!is_numeric($test['value'])) {
            $issues[] = "⚠️ {$test['name']}: Value is not numeric [{$test['value']}]";
        }
        
        // Check reference range logic
        if ($test['ref_low'] > $test['ref_high']) {
            $issues[] = "⚠️ {$test['name']}: Reference range reversed";
        }
        
        // Check if value is within expected physiologic range
        if ($test['unit'] === 'mg/dL' && $test['name'] === 'Glucose') {
            if ($test['value'] < 20 || $test['value'] > 600) {
                $issues[] = "⚠️ {$test['name']}: Value {$test['value']} seems physiologically impossible";
            }
        }
    }
    
    return [
        'valid' => count($issues) === 0,
        'issues' => $issues,
        'ready_for_analysis' => count($issues) === 0
    ];
}

/**
 * Step 3: Prepare data for Llama Clinical Analysis
 */
function prepare_clinical_analysis_prompt($extracted_data, $validation) {
    if (!$validation['ready_for_analysis']) {
        return ['error' => 'Data validation failed: ' . implode(', ', $validation['issues'])];
    }
    
    // Format extracted data into clean text
    $lab_text = "## EXTRACTED LAB VALUES\n\n";
    $lab_text .= "Date: " . $extracted_data['date'] . "\n";
    $lab_text .= "Lab: " . $extracted_data['lab_name'] . "\n\n";
    $lab_text .= "| Test | Value | Unit | Reference Range |\n";
    $lab_text .= "|------|-------|------|---------------|\n";
    
    foreach ($extracted_data['tests'] as $test) {
        $lab_text .= "| {$test['name']} | {$test['value']} | {$test['unit']} | {$test['ref_low']}-{$test['ref_high']} |\n";
    }
    
    $prompt = LLAMA_CLINICAL_ANALYSIS_PROMPT . "\n\n" . $lab_text;
    
    return [
        'system' => "You are an expert clinical pathologist. Analyze these verified lab results.",
        'user_prompt' => $prompt,
        'model' => 'llama-3.1-8b-instruct-clinical',
        'temperature' => 0.3  // Lower temp = more consistent, clinical
    ];
}

/**
 * Complete workflow function
 */
function analyze_lab_image_complete_workflow($image_path, $patient_question = '') {
    echo "🔬 LAB ANALYSIS WORKFLOW\n";
    echo "========================\n\n";
    
    // Step 1: Extract
    echo "Step 1: Extracting values from image...\n";
    $extracted = extract_lab_values_from_image($image_path);
    echo "✓ Extracted " . count($extracted['tests']) . " test values\n\n";
    
    // Step 2: Validate
    echo "Step 2: Validating extracted data...\n";
    $validation = validate_extracted_values($extracted);
    if ($validation['valid']) {
        echo "✓ All values validated\n\n";
    } else {
        echo "⚠️ Issues found:\n";
        foreach ($validation['issues'] as $issue) {
            echo "  " . $issue . "\n";
        }
        echo "\n";
    }
    
    // Step 3: Prepare for analysis
    echo "Step 3: Preparing clinical analysis...\n";
    $analysis_prep = prepare_clinical_analysis_prompt($extracted, $validation);
    
    if (isset($analysis_prep['error'])) {
        return ['error' => $analysis_prep['error']];
    }
    
    echo "✓ Ready for Llama Clinical analysis\n\n";
    
    // Return data for Step 4 (sending to Llama)
    return [
        'extracted_data' => $extracted,
        'validation' => $validation,
        'llama_input' => $analysis_prep,
        'status' => 'ready_for_analysis'
    ];
}

?>
