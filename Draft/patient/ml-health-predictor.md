<?php
session_start();
include '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id = (int) $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'] ?? 'Patient';
$first_name = explode(' ', $patient_name)[0];

// Latest health readings for smart pre-fill hints
$health_hints = ['age' => null, 'trestbps' => null, 'chol' => null, 'thalach' => null];
$hr = mysqli_query($conn, "SELECT reading_type, value1, value2 FROM health_readings WHERE patient_id = $patient_id ORDER BY reading_id DESC LIMIT 20");
if ($hr) {
    $seen = [];
    while ($row = mysqli_fetch_assoc($hr)) {
        $type = $row['reading_type'];
        if (isset($seen[$type])) {
            continue;
        }
        $seen[$type] = true;
        if ($type === 'blood_pressure') {
            $health_hints['trestbps'] = (int) $row['value1'];
        } elseif ($type === 'heart_rate') {
            $health_hints['thalach'] = (int) $row['value1'];
        } elseif ($type === 'glucose') {
            $health_hints['chol'] = (int) $row['value1'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ML Health Predictor - Medi-Connect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        :root {
            --ml-primary: #6366f1;
            --ml-secondary: #8b5cf6;
            --ml-accent: #06b6d4;
            --ml-success: #10b981;
            --ml-danger: #ef4444;
            --ml-warn: #f59e0b;
            --ml-bg: #0f172a;
            --ml-card: rgba(255,255,255,0.97);
        }

        .dashboard-container { display: flex; min-height: 100vh; background: #f0f4ff; }
        .sidebar {
            width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed; height: 100vh; overflow-y: auto; z-index: 10;
        }
        .sidebar-header {
            padding: 25px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .sidebar-header h2 { font-size: 1.3rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.9rem; opacity: 0.9; }
        .sidebar-menu { padding: 20px 0; }
        .menu-item {
            padding: 15px 25px; color: #333; text-decoration: none;
            display: flex; align-items: center; gap: 12px;
            transition: all 0.3s ease; border-left: 3px solid transparent;
        }
        .menu-item:hover, .menu-item.active {
            background: #f0f4ff; color: #4A90E2; border-left-color: #4A90E2;
        }
        .menu-item .icon { font-size: 1.3rem; }

        .main-content { margin-left: 280px; flex: 1; padding: 30px; }

        .ml-hero {
            background: linear-gradient(135deg, #1e1b4b 0%, #312e81 40%, #4c1d95 100%);
            border-radius: 24px; padding: 36px 40px; margin-bottom: 28px;
            color: white; position: relative; overflow: hidden;
            box-shadow: 0 20px 60px rgba(99,102,241,0.35);
        }
        .ml-hero::before {
            content: ''; position: absolute; top: -50%; right: -10%;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(6,182,212,0.3) 0%, transparent 70%);
            animation: pulse-glow 4s ease-in-out infinite;
        }
        @keyframes pulse-glow {
            0%, 100% { transform: scale(1); opacity: 0.6; }
            50% { transform: scale(1.15); opacity: 1; }
        }
        .ml-hero h1 { font-size: 2rem; margin: 0 0 10px; position: relative; }
        .ml-hero p { opacity: 0.9; line-height: 1.6; max-width: 620px; position: relative; margin: 0; }
        .ml-hero-badges { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px; position: relative; }
        .ml-badge {
            background: rgba(255,255,255,0.15); backdrop-filter: blur(8px);
            padding: 6px 14px; border-radius: 999px; font-size: 0.85rem;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .ml-steps {
            display: flex; gap: 8px; margin-bottom: 28px; flex-wrap: wrap;
        }
        .ml-step {
            flex: 1; min-width: 140px; background: white; border-radius: 16px;
            padding: 16px 20px; display: flex; align-items: center; gap: 14px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06); transition: all 0.35s ease;
            border: 2px solid transparent;
        }
        .ml-step.active { border-color: var(--ml-primary); transform: translateY(-2px); }
        .ml-step.done { border-color: var(--ml-success); }
        .ml-step-num {
            width: 36px; height: 36px; border-radius: 50%;
            background: #e2e8f0; color: #64748b;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 0.95rem; flex-shrink: 0;
            transition: all 0.3s;
        }
        .ml-step.active .ml-step-num { background: linear-gradient(135deg, var(--ml-primary), var(--ml-secondary)); color: white; }
        .ml-step.done .ml-step-num { background: var(--ml-success); color: white; }
        .ml-step-text strong { display: block; color: #1e293b; font-size: 0.95rem; }
        .ml-step-text span { color: #64748b; font-size: 0.8rem; }

        .ml-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        @media (max-width: 1100px) { .ml-grid { grid-template-columns: 1fr; } .main-content { margin-left: 0; } .sidebar { display: none; } }

        .ml-card {
            background: var(--ml-card); border-radius: 20px; padding: 28px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.07);
        }
        .ml-card h2 {
            margin: 0 0 6px; color: #1e293b; font-size: 1.25rem;
            display: flex; align-items: center; gap: 10px;
        }
        .ml-card .subtitle { color: #64748b; font-size: 0.9rem; margin-bottom: 22px; }

        .drop-zone {
            border: 2px dashed #c7d2fe; border-radius: 16px; padding: 40px 24px;
            text-align: center; cursor: pointer; transition: all 0.3s ease;
            background: linear-gradient(180deg, #f8faff 0%, #eef2ff 100%);
        }
        .drop-zone:hover, .drop-zone.dragover {
            border-color: var(--ml-primary); background: #eef2ff;
            transform: scale(1.01);
        }
        .drop-zone .dz-icon { font-size: 3rem; margin-bottom: 12px; }
        .drop-zone p { color: #475569; margin: 0 0 6px; }
        .drop-zone small { color: #94a3b8; }
        .drop-zone input { display: none; }

        .ml-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 20px; }
        .ml-btn {
            padding: 12px 22px; border-radius: 12px; border: none; cursor: pointer;
            font-size: 0.95rem; font-weight: 600; transition: all 0.25s ease;
            display: inline-flex; align-items: center; gap: 8px;
        }
        .ml-btn-primary {
            background: linear-gradient(135deg, var(--ml-primary), var(--ml-secondary));
            color: white; box-shadow: 0 4px 15px rgba(99,102,241,0.4);
        }
        .ml-btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(99,102,241,0.5); }
        .ml-btn-primary:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
        .ml-btn-ghost { background: white; color: #475569; border: 2px solid #e2e8f0; }
        .ml-btn-ghost:hover { border-color: var(--ml-primary); color: var(--ml-primary); }

        .file-chip {
            display: none; align-items: center; gap: 10px; margin-top: 16px;
            padding: 12px 16px; background: #ecfdf5; border-radius: 12px;
            border: 1px solid #a7f3d0; color: #065f46;
        }
        .file-chip.visible { display: flex; }

        .k-slider-wrap { margin: 20px 0; }
        .k-slider-wrap label { display: flex; justify-content: space-between; color: #475569; font-weight: 600; margin-bottom: 8px; }
        .k-slider-wrap input[type=range] { width: 100%; accent-color: var(--ml-primary); }

        /* Results panel */
        .results-panel { display: none; }
        .results-panel.visible { display: block; animation: fadeUp 0.5s ease; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }

        .accuracy-ring-wrap { display: flex; align-items: center; gap: 28px; flex-wrap: wrap; margin-bottom: 24px; }
        .accuracy-ring { position: relative; width: 140px; height: 140px; flex-shrink: 0; }
        .accuracy-ring svg { transform: rotate(-90deg); }
        .accuracy-ring .ring-bg { fill: none; stroke: #e2e8f0; stroke-width: 10; }
        .accuracy-ring .ring-fill {
            fill: none; stroke-width: 10; stroke-linecap: round;
            stroke: url(#accGradient); transition: stroke-dashoffset 1.2s ease;
        }
        .accuracy-ring .ring-text {
            position: absolute; inset: 0; display: flex; flex-direction: column;
            align-items: center; justify-content: center;
        }
        .accuracy-ring .ring-text strong { font-size: 1.8rem; color: #1e293b; }
        .accuracy-ring .ring-text span { font-size: 0.8rem; color: #64748b; }

        .metric-cards { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; flex: 1; }
        .metric-card {
            background: #f8fafc; border-radius: 14px; padding: 16px; text-align: center;
        }
        .metric-card .val { font-size: 1.5rem; font-weight: 700; color: #1e293b; }
        .metric-card .lbl { font-size: 0.78rem; color: #64748b; margin-top: 4px; }

        .threshold-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 14px; border-radius: 999px; font-size: 0.85rem; font-weight: 600;
            margin-top: 12px;
        }
        .threshold-badge.pass { background: #d1fae5; color: #065f46; }
        .threshold-badge.fail { background: #fef3c7; color: #92400e; }

        .confusion-grid { margin-top: 20px; }
        .confusion-grid h3 { font-size: 0.95rem; color: #475569; margin-bottom: 12px; }
        .confusion-table { border-collapse: collapse; width: 100%; max-width: 280px; }
        .confusion-table th, .confusion-table td {
            padding: 12px; text-align: center; border-radius: 8px; font-weight: 600;
        }
        .confusion-table th { background: #f1f5f9; color: #64748b; font-size: 0.8rem; }
        .confusion-table td { font-size: 1.1rem; }
        .conf-cell-0 { background: #dbeafe; color: #1e40af; }
        .conf-cell-1 { background: #fee2e2; color: #991b1b; }
        .conf-cell-hit { background: #d1fae5; color: #065f46; }

        /* Predict form */
        .predict-form { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 14px; }
        .predict-field label { display: block; font-size: 0.8rem; font-weight: 600; color: #475569; margin-bottom: 6px; }
        .predict-field input {
            width: 100%; padding: 10px 12px; border: 2px solid #e2e8f0;
            border-radius: 10px; font-size: 0.95rem; transition: border-color 0.2s;
        }
        .predict-field input:focus { outline: none; border-color: var(--ml-primary); }
        .predict-field .hint { font-size: 0.72rem; color: var(--ml-accent); margin-top: 3px; }

        .prediction-result {
            display: none; margin-top: 24px; padding: 24px; border-radius: 16px;
            text-align: center; animation: fadeUp 0.5s ease;
        }
        .prediction-result.visible { display: block; }
        .prediction-result.low-risk {
            background: linear-gradient(135deg, #ecfdf5, #d1fae5);
            border: 2px solid #6ee7b7;
        }
        .prediction-result.at-risk {
            background: linear-gradient(135deg, #fff7ed, #fed7aa);
            border: 2px solid #fdba74;
        }
        .prediction-result .pred-icon { font-size: 3rem; margin-bottom: 8px; }
        .prediction-result h3 { margin: 0 0 6px; font-size: 1.4rem; color: #1e293b; }
        .prediction-result .conf-bar-wrap {
            max-width: 280px; margin: 14px auto 0; background: rgba(0,0,0,0.08);
            border-radius: 999px; height: 8px; overflow: hidden;
        }
        .prediction-result .conf-bar {
            height: 100%; border-radius: 999px;
            background: linear-gradient(90deg, var(--ml-primary), var(--ml-accent));
            transition: width 0.8s ease;
        }

        .loading-overlay {
            display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5);
            z-index: 999; align-items: center; justify-content: center;
            backdrop-filter: blur(4px);
        }
        .loading-overlay.active { display: flex; }
        .loading-box {
            background: white; padding: 32px 40px; border-radius: 20px; text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .loading-spinner {
            width: 48px; height: 48px; border: 4px solid #e2e8f0;
            border-top-color: var(--ml-primary); border-radius: 50%;
            animation: spin 0.8s linear infinite; margin: 0 auto 16px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        .ml-disclaimer {
            margin-top: 24px; padding: 16px 20px; background: #fffbeb;
            border-radius: 12px; border-left: 4px solid var(--ml-warn);
            font-size: 0.85rem; color: #78350f; line-height: 1.5;
        }

        .logout-btn {
            background: #E74C3C; color: white; padding: 10px 20px;
            border-radius: 8px; text-decoration: none;
        }
        .top-bar {
            display: flex; justify-content: flex-end; margin-bottom: 0;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php $patient_active_page = 'ml-health-predictor'; include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="top-bar">
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <section class="ml-hero">
                <h1>🧠 ML Health Predictor</h1>
                <p>Hi <?php echo htmlspecialchars($first_name); ?>! Use <strong>cardio.csv</strong> (course dataset) or your own CSV. Pipeline matches the notebooks: data prep → <code>train_test_split(40%)</code> → <code>StandardScaler</code> → <code>KNN (k=1..27)</code>. Target: <strong>≥ 70%</strong> accuracy.</p>
                <div class="ml-hero-badges">
                    <span class="ml-badge">📁 cardio.csv</span>
                    <span class="ml-badge">🧹 Data Preparation</span>
                    <span class="ml-badge">🎯 sklearn KNN</span>
                    <span class="ml-badge">📈 K vs Accuracy</span>
                </div>
            </section>

            <div class="ml-steps">
                <div class="ml-step active" id="step-1">
                    <div class="ml-step-num">1</div>
                    <div class="ml-step-text"><strong>Upload CSV</strong><span>Your dataset or sample</span></div>
                </div>
                <div class="ml-step" id="step-2">
                    <div class="ml-step-num">2</div>
                    <div class="ml-step-text"><strong>Train KNN</strong><span>Auto-tune k for accuracy</span></div>
                </div>
                <div class="ml-step" id="step-3">
                    <div class="ml-step-num">3</div>
                    <div class="ml-step-text"><strong>Predict</strong><span>Enter your values</span></div>
                </div>
            </div>

            <div class="ml-grid">
                <div class="ml-card" id="upload-card">
                    <h2>📁 Step 1 — Dataset</h2>
                    <p class="subtitle">Upload <code>cardio.csv</code> or any CSV with numeric features + label (<code>cardio</code>, <code>target</code>, <code>Outcome</code>).</p>

                    <div class="drop-zone" id="drop-zone">
                        <div class="dz-icon">📂</div>
                        <p><strong>Drag & drop</strong> your CSV here</p>
                        <small>or click to browse · min 20 rows</small>
                        <input type="file" id="csv-input" accept=".csv,text/csv">
                    </div>

                    <div class="file-chip" id="file-chip">
                        <span>✅</span>
                        <span id="file-name">file.csv</span>
                        <button type="button" class="ml-btn ml-btn-ghost" style="padding:4px 10px;margin-left:auto;font-size:0.8rem" id="clear-file">✕</button>
                    </div>

                    <div class="k-slider-wrap">
                        <label>
                            <span>K neighbors (optional — auto if empty)</span>
                            <span id="k-value">Auto</span>
                        </label>
                        <input type="range" id="k-slider" min="0" max="6" value="0" step="1">
                    </div>

                    <div class="ml-actions">
                        <button type="button" class="ml-btn ml-btn-primary" id="btn-train" disabled>
                            ⚡ Train KNN Model
                        </button>
                        <button type="button" class="ml-btn ml-btn-ghost" id="btn-cardio">
                            ❤️ Use cardio.csv (Course)
                        </button>
                        <button type="button" class="ml-btn ml-btn-ghost" id="btn-sample">
                            📥 Small Sample CSV
                        </button>
                    </div>
                </div>

                <div class="ml-card results-panel" id="results-panel">
                    <h2>📊 Step 2 — Training Results</h2>
                    <p class="subtitle">40% test split · StandardScaler · best k from 1–27 (notebook method)</p>

                    <div id="prep-stats" style="display:none;margin-bottom:18px;padding:14px 16px;background:#f0f9ff;border-radius:12px;font-size:0.85rem;color:#0c4a6e;line-height:1.6"></div>

                    <div class="accuracy-ring-wrap">
                        <div class="accuracy-ring">
                            <svg width="140" height="140" viewBox="0 0 140 140">
                                <defs>
                                    <linearGradient id="accGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                        <stop offset="0%" stop-color="#6366f1"/>
                                        <stop offset="100%" stop-color="#06b6d4"/>
                                    </linearGradient>
                                </defs>
                                <circle class="ring-bg" cx="70" cy="70" r="58"/>
                                <circle class="ring-fill" id="ring-fill" cx="70" cy="70" r="58"
                                    stroke-dasharray="364.4" stroke-dashoffset="364.4"/>
                            </svg>
                            <div class="ring-text">
                                <strong id="acc-pct">—</strong>
                                <span>Accuracy</span>
                            </div>
                        </div>
                        <div class="metric-cards">
                            <div class="metric-card">
                                <div class="val" id="metric-k">—</div>
                                <div class="lbl">Best K</div>
                            </div>
                            <div class="metric-card">
                                <div class="val" id="metric-train">—</div>
                                <div class="lbl">Train rows</div>
                            </div>
                            <div class="metric-card">
                                <div class="val" id="metric-test">—</div>
                                <div class="lbl">Test rows</div>
                            </div>
                        </div>
                    </div>

                    <div id="threshold-badge" class="threshold-badge pass">✓ Meets 70% accuracy target</div>

                    <div class="confusion-grid">
                        <h3>Confusion Matrix (test set)</h3>
                        <table class="confusion-table" id="confusion-table"></table>
                    </div>

                    <div id="k-chart-wrap" style="display:none;margin-top:22px">
                        <h3 style="font-size:0.95rem;color:#475569;margin-bottom:12px">K vs Test Accuracy (like notebook plot)</h3>
                        <canvas id="kChart" height="120"></canvas>
                    </div>
                </div>
            </div>

            <div class="ml-card" id="predict-card" style="margin-top:24px;display:none">
                <h2>🔮 Step 3 — Your Prediction</h2>
                <p class="subtitle">Enter values for each feature. We'll find the K nearest neighbors and vote.</p>

                <form class="predict-form" id="predict-form"></form>

                <div class="ml-actions" style="margin-top:20px">
                    <button type="button" class="ml-btn ml-btn-primary" id="btn-predict">🔮 Run Prediction</button>
                </div>

                <div class="prediction-result" id="prediction-result">
                    <div class="pred-icon" id="pred-icon">—</div>
                    <h3 id="pred-label">—</h3>
                    <p id="pred-detail" style="color:#64748b;margin:0"></p>
                    <div class="conf-bar-wrap"><div class="conf-bar" id="conf-bar" style="width:0%"></div></div>
                </div>
            </div>

            <div class="ml-disclaimer">
                ⚠️ <strong>Educational tool only.</strong> KNN predictions are based on patterns in your uploaded CSV — not a clinical diagnosis.
                Always consult your doctor for medical decisions.
            </div>
        </main>
    </div>

    <div class="loading-overlay" id="loading">
        <div class="loading-box">
            <div class="loading-spinner"></div>
            <div id="loading-text">Training KNN model…</div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    const API = 'ml-predict-handler.php';
    const K_VALUES = [0, 3, 5, 7, 9, 11, 13];
    const healthHints = <?php echo json_encode($health_hints, JSON_UNESCAPED_UNICODE); ?>;

    const HINT_MAP = {
        trestbps: 'trestbps',
        thalach: 'thalach',
        chol: 'chol'
    };

    let selectedFile = null;
    let useSample = false;
    let useCardio = false;
    let trainData = null;
    let kChart = null;

    const dropZone = document.getElementById('drop-zone');
    const csvInput = document.getElementById('csv-input');
    const fileChip = document.getElementById('file-chip');
    const fileName = document.getElementById('file-name');
    const btnTrain = document.getElementById('btn-train');
    const btnSample = document.getElementById('btn-sample');
    const btnCardio = document.getElementById('btn-cardio');
    const kSlider = document.getElementById('k-slider');
    const kValue = document.getElementById('k-value');
    const loading = document.getElementById('loading');

    function setStep(n) {
        [1,2,3].forEach(i => {
            const el = document.getElementById('step-' + i);
            el.classList.remove('active', 'done');
            if (i < n) el.classList.add('done');
            if (i === n) el.classList.add('active');
        });
    }

    function showLoading(text) {
        document.getElementById('loading-text').textContent = text;
        loading.classList.add('active');
    }
    function hideLoading() { loading.classList.remove('active'); }

    function updateTrainBtn() {
        btnTrain.disabled = !(selectedFile || useSample || useCardio);
    }

    dropZone.addEventListener('click', () => csvInput.click());
    dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('dragover'); });
    dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
    dropZone.addEventListener('drop', e => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
        if (e.dataTransfer.files.length) pickFile(e.dataTransfer.files[0]);
    });
    csvInput.addEventListener('change', () => { if (csvInput.files[0]) pickFile(csvInput.files[0]); });

    function pickFile(file) {
        if (!file.name.match(/\.csv$/i) && file.type !== 'text/csv') {
            alert('Please select a .csv file');
            return;
        }
        selectedFile = file;
        useSample = false;
        useCardio = false;
        fileName.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
        fileChip.classList.add('visible');
        updateTrainBtn();
        setStep(1);
    }

    document.getElementById('clear-file').addEventListener('click', () => {
        selectedFile = null;
        useSample = false;
        useCardio = false;
        csvInput.value = '';
        fileChip.classList.remove('visible');
        updateTrainBtn();
    });

    kSlider.addEventListener('input', () => {
        const v = K_VALUES[kSlider.value];
        kValue.textContent = v === 0 ? 'Auto' : 'k = ' + v;
    });

    btnSample.addEventListener('click', () => {
        useSample = true;
        useCardio = false;
        selectedFile = null;
        csvInput.value = '';
        fileName.textContent = 'heart-disease-sample.csv (built-in)';
        fileChip.classList.add('visible');
        updateTrainBtn();
    });

    btnCardio.addEventListener('click', () => {
        useCardio = true;
        useSample = false;
        selectedFile = null;
        csvInput.value = '';
        fileName.textContent = 'cardio.csv — 70k rows (course dataset, sklearn)';
        fileChip.classList.add('visible');
        updateTrainBtn();
    });

    btnTrain.addEventListener('click', async () => {
        const fd = new FormData();
        fd.append('action', 'train');
        const k = K_VALUES[kSlider.value];
        if (k > 0) fd.append('k', k);
        if (useCardio) {
            fd.append('use_cardio', '1');
            showLoading('Preparing cardio.csv & training sklearn KNN…');
        } else if (useSample) {
            fd.append('use_sample', '1');
            showLoading('Training KNN model…');
        } else if (selectedFile) {
            fd.append('csv_file', selectedFile);
            showLoading('Training KNN model…');
        } else return;
        try {
            const res = await fetch(API + '?action=train', { method: 'POST', body: fd });
            const json = await res.json();
            if (!json.success) throw new Error(json.message || 'Training failed');
            trainData = json.data;
            renderResults(trainData);
            buildPredictForm(trainData.feature_names, trainData.class_labels);
            setStep(3);
        } catch (err) {
            alert(err.message);
        } finally {
            hideLoading();
        }
    });

    function renderResults(d) {
        document.getElementById('results-panel').classList.add('visible');
        document.getElementById('predict-card').style.display = 'block';

        const pct = d.accuracy_pct;
        document.getElementById('acc-pct').textContent = pct + '%';
        const circumference = 364.4;
        const offset = circumference - (pct / 100) * circumference;
        document.getElementById('ring-fill').style.strokeDashoffset = offset;

        document.getElementById('metric-k').textContent = d.k;
        document.getElementById('metric-train').textContent = d.train_size;
        document.getElementById('metric-test').textContent = d.test_size;

        const badge = document.getElementById('threshold-badge');
        if (d.meets_threshold) {
            badge.className = 'threshold-badge pass';
            badge.textContent = '✓ Meets 70% accuracy target';
        } else {
            badge.className = 'threshold-badge fail';
            badge.textContent = '⚠ Below 70% — try more rows or a different k';
        }

        const conf = d.confusion;
        const labels = conf.labels;
        const matrix = conf.matrix;
        const classLabels = d.class_labels || {};
        let html = '<tr><th></th>';
        labels.forEach(l => { html += '<th>Pred ' + (classLabels[l] || l) + '</th>'; });
        html += '</tr>';
        matrix.forEach((row, ri) => {
            html += '<tr><th>Actual ' + (classLabels[labels[ri]] || labels[ri]) + '</th>';
            row.forEach((cell, ci) => {
                const cls = ri === ci ? 'conf-cell-hit' : (labels[ci] === 1 ? 'conf-cell-1' : 'conf-cell-0');
                html += '<td class="' + cls + '">' + cell + '</td>';
            });
            html += '</tr>';
        });
        document.getElementById('confusion-table').innerHTML = html;

        if (d.prep_stats) {
            const ps = d.prep_stats;
            const el = document.getElementById('prep-stats');
            el.style.display = 'block';
            el.innerHTML = '<strong>🧹 Data Preparation</strong><br>' +
                'Raw: <b>' + ps.raw_rows + '</b> → Clean: <b>' + ps.clean_rows + '</b>' +
                ' (removed ' + (ps.removed_invalid_bp || 0) + ' invalid BP, ' + (ps.removed_duplicates || 0) + ' duplicates)' +
                (ps.sampled_rows ? '<br>Web training sample: <b>' + ps.sampled_rows + '</b> rows (stratified)' : '');
        }

        if (d.k_scores && d.k_scores.length) {
            document.getElementById('k-chart-wrap').style.display = 'block';
            const labels = d.k_scores.map(x => x.k);
            const values = d.k_scores.map(x => x.accuracy_pct);
            if (kChart) kChart.destroy();
            kChart = new Chart(document.getElementById('kChart'), {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Test Accuracy %',
                        data: values,
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99,102,241,0.1)',
                        tension: 0.3,
                        pointRadius: 3,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: { min: 50, max: 100, title: { display: true, text: 'Accuracy %' } },
                        x: { title: { display: true, text: 'K (neighbors)' } }
                    },
                    plugins: { legend: { display: false } }
                }
            });
        }

        setStep(2);
    }

    function buildPredictForm(features, classLabels) {
        const form = document.getElementById('predict-form');
        form.innerHTML = '';
        const defaults = {
            age_years: 50, gender: 1, height: 170, weight: 70, ap_hi: 120, ap_lo: 80,
            cholesterol: 1, gluc: 1, smoke: 0, alco: 0, active: 1, bmi: 24.2,
            age: 55, sex: 1, cp: 2, trestbps: 130, chol: 250, fbs: 0,
            restecg: 0, thalach: 150, exang: 0, oldpeak: 1.0, slope: 1, ca: 0, thal: 2
        };
        const hints = {
            ap_hi: 'ap_hi', ap_lo: 'ap_lo'
        };
        features.forEach(name => {
            const div = document.createElement('div');
            div.className = 'predict-field';
            let val = defaults[name] ?? 0;
            let hint = '';
            if (healthHints[hints[name]] != null) {
                val = healthHints[hints[name]];
                hint = '<div class="hint">From your health readings</div>';
            } else if (name === 'ap_hi' && healthHints.trestbps) {
                val = healthHints.trestbps;
                hint = '<div class="hint">From BP reading (systolic)</div>';
            }
            div.innerHTML = '<label>' + name + '</label>' +
                '<input type="number" step="any" name="' + name + '" value="' + val + '">' + hint;
            form.appendChild(div);
        });
    }

    document.getElementById('btn-predict').addEventListener('click', async () => {
        const form = document.getElementById('predict-form');
        const sample = {};
        form.querySelectorAll('input').forEach(inp => { sample[inp.name] = parseFloat(inp.value); });

        const fd = new FormData();
        fd.append('action', 'predict');
        fd.append('sample', JSON.stringify(sample));

        showLoading('Running KNN prediction…');
        try {
            const res = await fetch(API + '?action=predict', { method: 'POST', body: fd });
            const json = await res.json();
            if (!json.success) throw new Error(json.message || 'Prediction failed');
            renderPrediction(json.data);
            setStep(3);
        } catch (err) {
            alert(err.message);
        } finally {
            hideLoading();
        }
    });

    function renderPrediction(d) {
        const el = document.getElementById('prediction-result');
        el.classList.add('visible');
        el.classList.toggle('low-risk', !d.is_risk);
        el.classList.toggle('at-risk', d.is_risk);
        document.getElementById('pred-icon').textContent = d.is_risk ? '⚠️' : '✅';
        document.getElementById('pred-label').textContent = d.prediction_label;
        document.getElementById('pred-detail').textContent =
            'KNN vote confidence: ' + d.confidence + '% · Based on ' + (trainData?.k || '?') + ' nearest neighbors';
        document.getElementById('conf-bar').style.width = d.confidence + '%';
    }
    </script>
</body>
</html>
