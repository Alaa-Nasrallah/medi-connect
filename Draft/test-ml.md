<?php
/**
 * ML Test Script
 * Run this in your browser to verify the ML system works correctly.
 * URL: http://localhost/medi-connect/test-ml.php
 */

require_once 'includes/config.php';
// require_once 'includes/ml-functions.php'; // ML feature removed

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>ML Test</title>
<style>
body{font-family:Arial;background:#f5f7fa;padding:30px;}
.pass{color:#388e3c;font-weight:bold;}
.fail{color:#d32f2f;font-weight:bold;}
table{border-collapse:collapse;width:100%;background:#fff;}
th,td{padding:12px;border-bottom:1px solid #eee;text-align:left;}
th{background:#f8f9fa;}
.card{background:#fff;padding:20px;border-radius:10px;margin-bottom:20px;box-shadow:0 2px 10px rgba(0,0,0,0.05);}
h2{color:#2C3E50;border-bottom:2px solid #11998e;padding-bottom:10px;}
</style></head><body>";

echo "<h2>🧪 ML System Test</h2>";

$passed = 0;
$failed = 0;

function test($name, $expected, $actual) {
    global $passed, $failed;
    $ok = $expected === $actual;
    if ($ok) $passed++; else $failed++;
    $status = $ok ? "<span class='pass'>✅ PASS</span>" : "<span class='fail'>❌ FAIL</span>";
    echo "<tr><td>$name</td><td>" . htmlspecialchars((string)$expected) . "</td><td>" . htmlspecialchars((string)$actual) . "</td><td>$status</td></tr>";
}

// Test 1: Blood Pressure Classification
echo "<div class='card'><h3>🩺 Blood Pressure Classification</h3><table><tr><th>Input</th><th>Expected</th><th>Got</th><th>Status</th></tr>";
$r = classify_blood_pressure(115, 75); test("115/75", "Normal", $r['stage']);
$r = classify_blood_pressure(125, 78); test("125/78", "Elevated", $r['stage']);
$r = classify_blood_pressure(135, 82); test("135/82", "Stage 1 Hypertension", $r['stage']);
$r = classify_blood_pressure(150, 95); test("150/95", "Stage 2 Hypertension", $r['stage']);
$r = classify_blood_pressure(190, 120); test("190/120", "Hypertensive Crisis", $r['stage']);
echo "</table></div>";

// Test 2: Glucose Classification
echo "<div class='card'><h3>🩸 Glucose Classification</h3><table><tr><th>Input</th><th>Expected</th><th>Got</th><th>Status</th></tr>";
$r = classify_glucose(85); test("85", "Normal", $r['stage']);
$r = classify_glucose(110); test("110", "Prediabetes", $r['stage']);
$r = classify_glucose(140); test("140", "Diabetes", $r['stage']);
$r = classify_glucose(60); test("60", "Hypoglycemia", $r['stage']);
echo "</table></div>";

// Test 3: Heart Rate Classification
echo "<div class='card'><h3>❤️ Heart Rate Classification</h3><table><tr><th>Input</th><th>Expected</th><th>Got</th><th>Status</th></tr>";
$r = classify_heart_rate(55); test("55", "Bradycardia", $r['stage']);
$r = classify_heart_rate(72); test("72", "Normal", $r['stage']);
$r = classify_heart_rate(115); test("115", "Tachycardia", $r['stage']);
$r = classify_heart_rate(35); test("35", "Severe Bradycardia", $r['stage']);
$r = classify_heart_rate(130); test("130", "Severe Tachycardia", $r['stage']);
echo "</table></div>";

// Test 4: Trend Prediction
echo "<div class='card'><h3>📈 Trend Prediction (Linear Regression)</h3><table><tr><th>Test</th><th>Expected</th><th>Got</th><th>Status</th></tr>";
$readings = [
    ['reading_id' => 1, 'value1' => 120, 'value2' => null],
    ['reading_id' => 2, 'value1' => 125, 'value2' => null],
    ['reading_id' => 3, 'value1' => 130, 'value2' => null],
    ['reading_id' => 4, 'value1' => 135, 'value2' => null],
    ['reading_id' => 5, 'value1' => 140, 'value2' => null],
];
$trend = predict_trend($readings, 'blood_pressure');
test("Slope direction", "increasing", $trend['trend']);
test("Next value ≈ 145", true, abs($trend['next_value'] - 145) < 1);
test("R² = 1.0 (perfect)", true, abs($trend['r_squared'] - 1.0) < 0.01);
echo "</table></div>";

// Test 5: Overall Risk
echo "<div class='card'><h3>⚠️ Overall Risk Scoring</h3><table><tr><th>Test</th><th>Expected</th><th>Got</th><th>Status</th></tr>";
$risk = calculate_overall_risk([
    'blood_pressure' => ['stage' => 'Normal', 'color' => '#388e3c'],
    'glucose' => ['stage' => 'Normal', 'color' => '#388e3c'],
    'heart_rate' => ['stage' => 'Normal', 'color' => '#388e3c']
]);
test("All normal = Low", "Low", $risk['level']);

$risk = calculate_overall_risk([
    'blood_pressure' => ['stage' => 'Hypertensive Crisis', 'color' => '#d32f2f'],
    'glucose' => ['stage' => 'Normal', 'color' => '#388e3c'],
    'heart_rate' => ['stage' => 'Normal', 'color' => '#388e3c']
]);
test("Crisis = Critical", "Critical", $risk['level']);
echo "</table></div>";

// Summary
echo "<div class='card' style='background: " . ($failed == 0 ? "#e8f5e9" : "#ffebee") . "; border-left: 5px solid " . ($failed == 0 ? "#388e3c" : "#d32f2f") . ";'>";
echo "<h3>📊 Test Summary</h3>";
echo "<p><span class='pass'>Passed: $passed</span> | <span class='fail'>Failed: $failed</span></p>";
if ($failed == 0) {
    echo "<p class='pass'>✅ All tests passed! The ML system is working correctly.</p>";
} else {
    echo "<p class='fail'>❌ Some tests failed. Check the results above.</p>";
}
echo "</div>";

echo "<div class='card'><h3>🚀 Next Steps</h3>
<ol>
<li>Open <a href='doctor/ml-verify.php'>ML Verification Page</a> to see guideline sources.</li>
<li>Login as a doctor and go to <a href='doctor/ml-predictions.php'>ML Predictions</a>.</li>
<li>Select a patient with health readings to see their risk report.</li>
<li>Test the API: <code>POST includes/ml-api.php?action=predict&patient_id=4</code></li>
</ol></div>";

echo "</body></html>";

