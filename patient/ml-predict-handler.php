<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'patient') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

require_once __DIR__ . '/../includes/ml-knn.php';
require_once __DIR__ . '/../includes/ml-sample-data.php';
require_once __DIR__ . '/../includes/ml-python.php';

$patient_id = (int) $_SESSION['user_id'];

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    if ($action === 'sample') {
        echo json_encode([
            'success' => true,
            'data' => [
                'csv' => ml_get_sample_csv(),
                'filename' => 'heart-disease-sample.csv',
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'info') {
        $cardioPath = realpath(__DIR__ . '/../cardio.csv');
        echo json_encode([
            'success' => true,
            'data' => [
                'python_available' => MLPython::isAvailable(),
                'cardio_available' => $cardioPath !== false && is_file($cardioPath),
                'cardio_rows' => $cardioPath ? max(0, count(file($cardioPath)) - 1) : 0,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'train') {
        $k = isset($_POST['k']) && $_POST['k'] !== '' ? (int) $_POST['k'] : null;
        $csvPath = '';
        $engine = 'php';

        if (!empty($_POST['use_cardio'])) {
            $cardio = realpath(__DIR__ . '/../cardio.csv');
            if ($cardio === false || !is_file($cardio)) {
                throw new InvalidArgumentException('cardio.csv not found in project root.');
            }
            $csvPath = $cardio;
            $engine = 'python';
        } elseif (!empty($_FILES['csv_file']['tmp_name']) && is_uploaded_file($_FILES['csv_file']['tmp_name'])) {
            $csvPath = (string) $_FILES['csv_file']['tmp_name'];
            if (MLPython::isAvailable() && MLPython::isCardioCsv($csvPath)) {
                $engine = 'python';
            }
        } elseif (!empty($_POST['use_sample'])) {
            $engine = 'php';
        } else {
            throw new InvalidArgumentException('Please upload a CSV file or choose a dataset.');
        }

        if ($engine === 'python') {
            if (!MLPython::isAvailable()) {
                throw new RuntimeException('Python + scikit-learn required for cardio.csv. Install: pip install scikit-learn pandas numpy joblib');
            }
            $modelPath = MLPython::sessionModelPath($patient_id);
            $py = MLPython::train($csvPath, $modelPath, $k);
            if (empty($py['success'])) {
                throw new RuntimeException((string) ($py['message'] ?? 'Python training failed.'));
            }
            $data = $py['data'];
            $_SESSION['ml_engine'] = 'python';
            $_SESSION['ml_model_path'] = $modelPath;
            unset($_SESSION['ml_model']);
            $_SESSION['ml_meta'] = [
                'engine' => 'python',
                'feature_names' => $data['feature_names'],
                'label_name' => $data['label_name'],
                'accuracy_pct' => $data['accuracy_pct'],
                'k' => $data['k'],
                'rows' => $data['row_count'],
            ];
            echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $csv = !empty($_POST['use_sample']) ? ml_get_sample_csv() : (string) file_get_contents($csvPath);
        if (trim($csv) === '') {
            throw new InvalidArgumentException('Please upload a CSV file or use the sample dataset.');
        }

        $parsed = MLKNN::parseCsv($csv);
        $result = MLKNN::trainFromParsed($parsed, $k);

        $_SESSION['ml_engine'] = 'php';
        $_SESSION['ml_model'] = $result['model'];
        unset($_SESSION['ml_model_path']);
        $_SESSION['ml_meta'] = [
            'engine' => 'php',
            'feature_names' => $result['feature_names'],
            'label_name' => $result['label_name'],
            'accuracy_pct' => $result['accuracy_pct'],
            'k' => $result['k'],
            'rows' => count($parsed['rows']),
        ];

        $classLabels = [];
        foreach (array_keys($result['class_distribution']) as $lbl) {
            $classLabels[(int) $lbl] = MLKNN::labelDisplayName((int) $lbl, $result['label_name']);
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'k' => $result['k'],
                'accuracy' => $result['accuracy'],
                'accuracy_pct' => $result['accuracy_pct'],
                'meets_threshold' => $result['meets_threshold'],
                'min_accuracy_pct' => $result['min_accuracy_pct'],
                'train_size' => $result['train_size'],
                'test_size' => $result['test_size'],
                'confusion' => $result['confusion'],
                'feature_names' => $result['feature_names'],
                'label_name' => $result['label_name'],
                'class_labels' => $classLabels,
                'class_distribution' => $result['class_distribution'],
                'row_count' => count($parsed['rows']),
                'engine' => 'php',
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'predict') {
        $sample = json_decode((string) ($_POST['sample'] ?? '{}'), true);
        if (!is_array($sample)) {
            throw new InvalidArgumentException('Invalid prediction input.');
        }

        if (($_SESSION['ml_engine'] ?? '') === 'python') {
            $modelPath = $_SESSION['ml_model_path'] ?? '';
            if ($modelPath === '' || !is_file($modelPath)) {
                throw new RuntimeException('No trained Python model found. Please train KNN first.');
            }
            $py = MLPython::predict($modelPath, $sample);
            if (empty($py['success'])) {
                throw new RuntimeException((string) ($py['message'] ?? 'Python prediction failed.'));
            }
            echo json_encode(['success' => true, 'data' => $py['data']], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $model = $_SESSION['ml_model'] ?? null;
        if (!is_array($model)) {
            throw new RuntimeException('No trained model found. Please train KNN on your CSV first.');
        }

        $result = MLKNN::predictFromModel($model, $sample);
        $labelName = (string) ($model['label_name'] ?? 'target');
        $display = MLKNN::labelDisplayName((int) $result['prediction'], $labelName);

        echo json_encode([
            'success' => true,
            'data' => [
                'prediction' => $result['prediction'],
                'prediction_label' => $display,
                'confidence' => $result['confidence'],
                'neighbors' => $result['neighbors'],
                'is_risk' => (int) $result['prediction'] === 1,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'status') {
        $meta = $_SESSION['ml_meta'] ?? null;
        echo json_encode([
            'success' => true,
            'data' => [
                'trained' => is_array($_SESSION['ml_model'] ?? null),
                'meta' => $meta,
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    throw new InvalidArgumentException('Unknown action.');
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
