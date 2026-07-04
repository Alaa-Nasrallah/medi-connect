<?php
declare(strict_types=1);

require_once __DIR__ . '/ml-python.php';
require_once __DIR__ . '/ml-cardio-php.php';

/**
 * Pre-trained cardio KNN — patient risk check from their Medi-Connect data.
 */
final class MLCardioService
{
    private const MODEL = __DIR__ . '/../ml/models/cardio_knn.pkl';
    private const META = __DIR__ . '/../ml/models/cardio_meta.json';

    public static function isReady(): bool
    {
        return is_file(self::MODEL) || MLCardioPhp::isReady();
    }

    public static function usesPython(): bool
    {
        return is_file(self::MODEL) && MLPython::isAvailable();
    }

    /** @return array<string, mixed>|null */
    public static function meta(): ?array
    {
        if (!is_file(self::META)) {
            return null;
        }
        $data = json_decode((string) file_get_contents(self::META), true);
        return is_array($data) ? $data : null;
    }

    /** @return array{user: array, readings: array, missing: string[]} */
    public static function gatherPatientContext(mysqli $conn, int $patientId): array
    {
        $user = [];
        $stmt = mysqli_prepare(
            $conn,
            'SELECT gender, age_years, height_cm, weight_kg, cholesterol_level, smoke, alco, active FROM users WHERE user_id = ?'
        );
        mysqli_stmt_bind_param($stmt, 'i', $patientId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $user = $row;
        }
        mysqli_stmt_close($stmt);

        $readings = ['ap_hi' => null, 'ap_lo' => null, 'glucose_mg' => null];

        $stmt = mysqli_prepare(
            $conn,
            "SELECT value1, value2 FROM health_readings WHERE patient_id = ? AND reading_type = 'blood_pressure' ORDER BY reading_id DESC LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, 'i', $patientId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $readings['ap_hi'] = (int) round((float) $row['value1']);
            $readings['ap_lo'] = (int) round((float) $row['value2']);
        }
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare(
            $conn,
            "SELECT value1 FROM health_readings WHERE patient_id = ? AND reading_type = 'glucose' ORDER BY reading_id DESC LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, 'i', $patientId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $readings['glucose_mg'] = (float) $row['value1'];
        }
        mysqli_stmt_close($stmt);

        $missing = [];
        if (empty($user['gender'])) {
            $missing[] = 'gender';
        }
        if (empty($user['age_years'])) {
            $missing[] = 'age_years';
        }
        if (empty($user['height_cm'])) {
            $missing[] = 'height_cm';
        }
        if (empty($user['weight_kg'])) {
            $missing[] = 'weight_kg';
        }
        if ($readings['ap_hi'] === null || $readings['ap_lo'] === null) {
            $missing[] = 'blood_pressure';
        }

        return ['user' => $user, 'readings' => $readings, 'missing' => $missing];
    }

    public static function savePatientVitals(mysqli $conn, int $patientId, array $input): void
    {
        $gender = isset($input['gender']) ? (int) $input['gender'] : null;
        $age = isset($input['age_years']) ? (int) $input['age_years'] : null;
        $height = isset($input['height_cm']) ? (int) $input['height_cm'] : null;
        $weight = isset($input['weight_kg']) ? (int) $input['weight_kg'] : null;
        $smoke = isset($input['smoke']) ? (int) $input['smoke'] : 0;
        $alco = isset($input['alco']) ? (int) $input['alco'] : 0;
        $active = isset($input['active']) ? (int) $input['active'] : 1;

        $stmt = mysqli_prepare(
            $conn,
            'UPDATE users SET gender = ?, age_years = ?, height_cm = ?, weight_kg = ?, smoke = ?, alco = ?, active = ? WHERE user_id = ?'
        );
        mysqli_stmt_bind_param($stmt, 'iiiiiiii', $gender, $age, $height, $weight, $smoke, $alco, $active, $patientId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    public static function mapGlucLevel(?float $mg): int
    {
        if ($mg === null) {
            return 1;
        }
        if ($mg < 100) {
            return 1;
        }
        if ($mg <= 125) {
            return 2;
        }
        return 3;
    }

    /**
     * @param array<string, mixed> $overrides Optional form overrides
     * @return array<string, float|int>
     */
    public static function buildFeatureVector(mysqli $conn, int $patientId, array $overrides = []): array
    {
        $ctx = self::gatherPatientContext($conn, $patientId);
        $user = $ctx['user'];
        $readings = $ctx['readings'];

        $gender = (int) ($overrides['gender'] ?? $user['gender'] ?? 1);
        $ageYears = (int) ($overrides['age_years'] ?? $user['age_years'] ?? 0);
        $height = (int) ($overrides['height_cm'] ?? $user['height_cm'] ?? 0);
        $weight = (int) ($overrides['weight_kg'] ?? $user['weight_kg'] ?? 0);
        $apHi = (int) ($overrides['ap_hi'] ?? $readings['ap_hi'] ?? 0);
        $apLo = (int) ($overrides['ap_lo'] ?? $readings['ap_lo'] ?? 0);
        $glucMg = isset($overrides['glucose_mg']) ? (float) $overrides['glucose_mg'] : $readings['glucose_mg'];
        $bmi = $height > 0 ? round($weight / (($height / 100) ** 2), 2) : 0;

        $smoke = array_key_exists('smoke', $overrides)
            ? (int) $overrides['smoke']
            : (int) ($user['smoke'] ?? 0);
        $alco = array_key_exists('alco', $overrides)
            ? (int) $overrides['alco']
            : (int) ($user['alco'] ?? 0);
        $active = array_key_exists('active', $overrides)
            ? (int) $overrides['active']
            : (int) ($user['active'] ?? 1);

        return [
            'gender' => $gender,
            'height' => $height,
            'weight' => $weight,
            'ap_hi' => $apHi,
            'ap_lo' => $apLo,
            'cholesterol' => 1,
            'gluc' => self::mapGlucLevel($glucMg),
            'smoke' => $smoke,
            'alco' => $alco,
            'active' => $active,
            'age_years' => $ageYears,
            'bmi' => $bmi,
        ];
    }

    /** @return array{success: bool, data?: array, message?: string, missing?: string[]} */
    public static function checkRisk(mysqli $conn, int $patientId, array $overrides = []): array
    {
        if (!self::isReady()) {
            return ['success' => false, 'message' => 'Cardio model is not available on the server.'];
        }

        $sample = self::buildFeatureVector($conn, $patientId, $overrides);

        $ctx = self::gatherPatientContext($conn, $patientId);
        $critical = array_intersect($ctx['missing'], ['blood_pressure']);
        if ($critical !== [] && empty($overrides['ap_hi'])) {
            return [
                'success' => false,
                'message' => 'Add a blood pressure reading in Health Readings first.',
                'missing' => $ctx['missing'],
            ];
        }

        if (MLCardioPhp::isReady()) {
            try {
                $result = MLCardioPhp::predict($sample);
                $meta = self::meta();
                return [
                    'success' => true,
                    'data' => [
                        'result' => $result,
                        'features_used' => $sample,
                        'model_accuracy_pct' => $meta['accuracy_pct'] ?? null,
                        'model_k' => $meta['k'] ?? null,
                        'engine' => 'php',
                    ],
                ];
            } catch (Throwable $e) {
                // fall through to Python if PHP engine fails
            }
        }

        if (self::usesPython()) {
            $py = MLPython::predict(self::MODEL, $sample);
            if (!empty($py['success'])) {
                $meta = self::meta();
                return [
                    'success' => true,
                    'data' => [
                        'result' => $py['data'],
                        'features_used' => $sample,
                        'model_accuracy_pct' => $meta['accuracy_pct'] ?? null,
                        'model_k' => $meta['k'] ?? null,
                        'engine' => 'python',
                    ],
                ];
            }
        }

        return ['success' => false, 'message' => 'Cardio prediction engine is not available.'];
    }
}
