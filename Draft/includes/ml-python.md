<?php
declare(strict_types=1);

/**
 * Bridge to Python/sklearn KNN pipeline (course notebooks).
 */
final class MLPython
{
    private const PYTHON = 'python';
    private const SCRIPT = __DIR__ . '/../ml/cardio_knn.py';

    public static function isAvailable(): bool
    {
        if (!is_file(self::SCRIPT)) {
            return false;
        }
        $out = [];
        $code = 0;
        @exec(self::PYTHON . ' -c "import sklearn, pandas, numpy, joblib" 2>&1', $out, $code);
        return $code === 0;
    }

    public static function isCardioCsv(string $csvPath): bool
    {
        $handle = fopen($csvPath, 'rb');
        if ($handle === false) {
            return false;
        }
        $header = fgets($handle);
        fclose($handle);
        if ($header === false) {
            return false;
        }
        $cols = array_map('trim', str_getcsv(strtolower($header), ',', '"', '\\'));
        return in_array('cardio', $cols, true);
    }

    /** @return array{success: bool, data?: array, message?: string} */
    public static function train(string $csvPath, string $modelOut, ?int $k = null): array
    {
        $cmd = sprintf(
            '%s %s train --csv %s --model-out %s --max-rows 8000%s 2>&1',
            self::PYTHON,
            escapeshellarg(self::SCRIPT),
            escapeshellarg($csvPath),
            escapeshellarg($modelOut),
            $k !== null && $k > 0 ? ' --k ' . (int) $k : ''
        );

        $output = shell_exec($cmd);
        if ($output === null || trim($output) === '') {
            return ['success' => false, 'message' => 'Python training produced no output.'];
        }

        $json = json_decode(trim($output), true);
        if (!is_array($json)) {
            return ['success' => false, 'message' => 'Invalid Python response: ' . substr($output, 0, 300)];
        }

        return $json;
    }

    /** @return array{success: bool, data?: array, message?: string} */
    public static function predict(string $modelPath, array $sample): array
    {
        $sampleJson = json_encode($sample, JSON_UNESCAPED_UNICODE);
        $cmd = sprintf(
            '%s %s predict --model %s --sample %s 2>&1',
            self::PYTHON,
            escapeshellarg(self::SCRIPT),
            escapeshellarg($modelPath),
            escapeshellarg($sampleJson)
        );

        $output = shell_exec($cmd);
        if ($output === null || trim($output) === '') {
            return ['success' => false, 'message' => 'Python prediction produced no output.'];
        }

        $json = json_decode(trim($output), true);
        if (!is_array($json)) {
            return ['success' => false, 'message' => 'Invalid Python response: ' . substr($output, 0, 300)];
        }

        return $json;
    }

    public static function sessionModelPath(int $patientId): string
    {
        $sid = session_id();
        $dir = __DIR__ . '/../uploads/ml_models';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir . '/p' . $patientId . '_' . preg_replace('/[^a-zA-Z0-9]/', '', $sid) . '.pkl';
    }
}
