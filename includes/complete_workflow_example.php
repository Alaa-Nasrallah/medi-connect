<?php
/**
 * COMPLETE WORKFLOW EXAMPLE
 * من صورة الفحوصات إلى تحليل احترافي
 */

// ============================================
// STEP 1: صور الفحوصات تدخل هون
// ============================================

// استخدم Tesseract أو أي OCR
function extract_lab_from_image($image_path) {
    // مثال: استخراج من صورة
    $extracted = [
        'date' => '2024-01-15',
        'lab_name' => 'Mayo Clinic',
        'tests' => [
            [
                'name' => 'Glucose',
                'value' => 115,
                'unit' => 'mg/dL',
                'ref_low' => 70,
                'ref_high' => 100
            ],
            [
                'name' => 'Potassium',
                'value' => 4.2,
                'unit' => 'mmol/L',
                'ref_low' => 3.5,
                'ref_high' => 5.0
            ],
            [
                'name' => 'Creatinine',
                'value' => 1.2,
                'unit' => 'mg/dL',
                'ref_low' => 0.7,
                'ref_high' => 1.3
            ],
            [
                'name' => 'ALT',
                'value' => 45,
                'unit' => 'U/L',
                'ref_low' => 10,
                'ref_high' => 40
            ],
            [
                'name' => 'AST',
                'value' => 35,
                'unit' => 'U/L',
                'ref_low' => 10,
                'ref_high' => 40
            ],
        ]
    ];
    
    return $extracted;
}

// ============================================
// STEP 2: تحقق من الوحدات والقيم
// ============================================

function validate_lab_extraction($data) {
    $issues = [];
    $warnings = [];
    
    foreach ($data['tests'] as $idx => $test) {
        // تحقق من الوحدات
        if (empty($test['unit'])) {
            $issues[] = "Test #{$idx} ({$test['name']}): Missing unit";
        }
        
        // تحقق من القيم
        if (!is_numeric($test['value'])) {
            $issues[] = "Test #{$idx} ({$test['name']}): Value not numeric";
        }
        
        // تحقق من المدى الفسيولوجي
        if ($test['name'] === 'Glucose' && ($test['value'] < 20 || $test['value'] > 600)) {
            $warnings[] = "Test #{$idx} ({$test['name']}): Value {$test['value']} seems extreme";
        }
    }
    
    return [
        'valid' => count($issues) === 0,
        'issues' => $issues,
        'warnings' => $warnings,
        'ready' => count($issues) === 0
    ];
}

// ============================================
// STEP 3: حول إلى نص نظيف للـ Llama
// ============================================

function format_for_llama($extracted_data, $patient_info = []) {
    $text = "## PATIENT LABORATORY RESULTS\n\n";
    
    $text .= "**Test Date:** " . $extracted_data['date'] . "\n";
    $text .= "**Lab Facility:** " . $extracted_data['lab_name'] . "\n";
    
    if (!empty($patient_info)) {
        $text .= "**Patient Age:** " . ($patient_info['age'] ?? 'Not specified') . "\n";
        $text .= "**Patient Gender:** " . ($patient_info['gender'] ?? 'Not specified') . "\n";
    }
    
    $text .= "\n## TEST RESULTS\n\n";
    $text .= "| Test | Your Value | Unit | Reference Range | Status |\n";
    $text .= "|------|-----------|------|-----------------|--------|\n";
    
    foreach ($extracted_data['tests'] as $test) {
        $ref_range = $test['ref_low'] . " - " . $test['ref_high'];
        
        // Determine status
        if ($test['value'] < $test['ref_low']) {
            $status = "🔵 LOW";
        } elseif ($test['value'] > $test['ref_high']) {
            $status = "🔴 HIGH";
        } else {
            $status = "✅ NORMAL";
        }
        
        $text .= "| {$test['name']} | {$test['value']} | {$test['unit']} | {$ref_range} | {$status} |\n";
    }
    
    return $text;
}

// ============================================
// STEP 4: أرسل إلى Llama Clinical
// ============================================

function send_to_llama_clinical($lab_text, $patient_question = '') {
    // متطلبات LM Studio
    $lm_studio_url = "http://localhost:1234/v1/chat/completions";
    
    $system_prompt = <<<'SYSTEM'
You are an expert clinical pathologist analyzing laboratory results.

CRITICAL RULES:
1. Trust the lab values provided — they are pre-extracted and validated
2. Do NOT try to re-read OCR or correct values
3. Focus ONLY on clinical interpretation
4. Compare each value to its reference range
5. Flag critical values with 🚨
6. Link related tests (glucose + HbA1c, kidney tests, liver tests)
7. Never diagnose — provide educational interpretation only
8. Always recommend doctor consultation

ANALYSIS STRUCTURE:
1. Executive Summary (2-3 sentences)
2. Critical Findings (if any)
3. Important Findings (ranked by severity)
4. System-by-System Analysis
5. Pattern Recognition (linked tests)
6. Follow-Up Recommendations
7. Questions for Doctor
8. Disclaimer
SYSTEM;

    $user_prompt = $lab_text;
    
    if (!empty($patient_question)) {
        $user_prompt .= "\n\n**Patient's Question:** " . $patient_question;
    }
    
    $payload = json_encode([
        "model" => "llama-3.1-8b-instruct-clinical",
        "messages" => [
            [
                "role" => "system",
                "content" => $system_prompt
            ],
            [
                "role" => "user",
                "content" => $user_prompt
            ]
        ],
        "temperature" => 0.3,  // ✅ Low for consistency
        "top_p" => 0.9,
        "max_tokens" => 2000
    ]);
    
    $ch = curl_init($lm_studio_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200) {
        return ['error' => "LM Studio error: HTTP {$http_code}"];
    }
    
    $result = json_decode($response, true);
    
    if (!isset($result['choices'][0]['message']['content'])) {
        return ['error' => 'No response from LM Studio'];
    }
    
    return [
        'success' => true,
        'analysis' => $result['choices'][0]['message']['content']
    ];
}

// ============================================
// STEP 5: عرض النتيجة للمستخدم
// ============================================

function display_analysis_result($extracted, $validation, $analysis) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; max-width: 900px; margin: 20px auto; }
            .container { background: #f5f5f5; padding: 20px; border-radius: 8px; }
            .header { background: #007bff; color: white; padding: 15px; border-radius: 5px; }
            .results-table { width: 100%; margin: 20px 0; border-collapse: collapse; }
            .results-table td, .results-table th { 
                padding: 10px; 
                border: 1px solid #ddd; 
                text-align: left; 
            }
            .results-table th { background: #f0f0f0; font-weight: bold; }
            .analysis { 
                background: white; 
                padding: 20px; 
                border-radius: 5px;
                margin-top: 20px;
                line-height: 1.6;
            }
            .critical { color: #d32f2f; font-weight: bold; }
            .warning { color: #f57c00; font-weight: bold; }
            .normal { color: #388e3c; font-weight: bold; }
            .disclaimer {
                background: #fff3cd;
                padding: 15px;
                border-left: 4px solid #ffc107;
                margin-top: 20px;
                font-size: 0.9em;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🏥 Lab Results Analysis</h1>
                <p>Date: <?php echo $extracted['date']; ?> | Lab: <?php echo $extracted['lab_name']; ?></p>
            </div>
            
            <h2>📊 Extracted Values</h2>
            <table class="results-table">
                <tr>
                    <th>Test</th>
                    <th>Your Value</th>
                    <th>Unit</th>
                    <th>Reference Range</th>
                    <th>Status</th>
                </tr>
                <?php foreach ($extracted['tests'] as $test): ?>
                    <?php
                    $status_class = 'normal';
                    $status_text = '✅ Normal';
                    if ($test['value'] < $test['ref_low']) {
                        $status_class = 'warning';
                        $status_text = '🔵 Low';
                    } elseif ($test['value'] > $test['ref_high']) {
                        $status_class = 'critical';
                        $status_text = '🔴 High';
                    }
                    ?>
                    <tr>
                        <td><strong><?php echo $test['name']; ?></strong></td>
                        <td><?php echo $test['value']; ?></td>
                        <td><?php echo $test['unit']; ?></td>
                        <td><?php echo $test['ref_low'] . " - " . $test['ref_high']; ?></td>
                        <td class="<?php echo $status_class; ?>"><?php echo $status_text; ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            
            <h2>📋 Clinical Analysis</h2>
            <div class="analysis">
                <?php echo nl2br(htmlspecialchars($analysis['analysis'])); ?>
            </div>
            
            <div class="disclaimer">
                <strong>⚠️ Important Disclaimer:</strong><br>
                This is an educational AI analysis based on extracted lab values. 
                It does not replace your doctor's professional judgment. 
                Always consult with your healthcare provider for diagnosis and treatment decisions.
            </div>
        </div>
    </body>
    </html>
    <?php
}

// ============================================
// الـ MAIN WORKFLOW
// ============================================

// استخدام:
if ($_FILES['lab_image'] ?? false) {
    echo "🔬 Processing lab image...\n";
    
    // Step 1: OCR
    $extracted = extract_lab_from_image($_FILES['lab_image']['tmp_name']);
    echo "✓ Extracted " . count($extracted['tests']) . " tests\n";
    
    // Step 2: Validate
    $validation = validate_lab_extraction($extracted);
    if (!$validation['valid']) {
        echo "❌ Validation issues:\n";
        foreach ($validation['issues'] as $issue) {
            echo "  - $issue\n";
        }
        exit;
    }
    echo "✓ Validation passed\n";
    
    // Step 3: Format
    $lab_text = format_for_llama($extracted, [
        'age' => $_POST['age'] ?? null,
        'gender' => $_POST['gender'] ?? null
    ]);
    
    // Step 4: Analyze
    $question = $_POST['question'] ?? '';
    $analysis = send_to_llama_clinical($lab_text, $question);
    
    if (isset($analysis['error'])) {
        echo "❌ Error: " . $analysis['error'];
        exit;
    }
    
    echo "✓ Analysis complete\n";
    
    // Step 5: Display
    display_analysis_result($extracted, $validation, $analysis);
}

?>
