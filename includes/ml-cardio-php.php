<?php
declare(strict_types=1);

/**
 * Pure-PHP cardio KNN predict using pre-exported model JSON (no Python/exec).
 */
final class MLCardioPhp
{
    private const MODEL_JSON = __DIR__ . '/../ml/models/cardio_php.json';
    private static ?array $cached = null;

    public static function isReady(): bool
    {
        return is_file(self::MODEL_JSON);
    }

    /** @return array<string, mixed> */
    private static function load(): array
    {
        if (self::$cached !== null) {
            return self::$cached;
        }
        $raw = file_get_contents(self::MODEL_JSON);
        if ($raw === false) {
            throw new RuntimeException('Cardio PHP model file not found.');
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            throw new RuntimeException('Invalid cardio PHP model JSON.');
        }
        self::$cached = $data;
        return $data;
    }

    /** @param array<string, float|int> $sample */
    public static function predict(array $sample): array
    {
        $model = self::load();
        $features = $model['feature_names'];
        $k = (int) $model['k'];
        $means = $model['scaler_mean'];
        $scales = $model['scaler_scale'];
        $X_train = $model['X_train'];
        $y_train = $model['y_train'];

        $vec = [];
        foreach ($features as $i => $name) {
            if (!isset($sample[$name])) {
                throw new InvalidArgumentException("Missing feature: {$name}");
            }
            $val = (float) $sample[$name];
            $scale = (float) ($scales[$i] ?? 1.0);
            if (abs($scale) < 1e-9) {
                $scale = 1.0;
            }
            $vec[] = ($val - (float) $means[$i]) / $scale;
        }

        $distances = [];
        foreach ($X_train as $idx => $trainRow) {
            $sum = 0.0;
            foreach ($vec as $j => $v) {
                $d = $v - (float) $trainRow[$j];
                $sum += $d * $d;
            }
            $distances[] = ['i' => $idx, 'd' => sqrt($sum)];
        }
        usort($distances, static fn(array $a, array $b): int => $a['d'] <=> $b['d']);

        $votes = [];
        $neighbors = [];
        $limit = min($k, count($distances));
        for ($i = 0; $i < $limit; $i++) {
            $nb = $distances[$i];
            $lbl = (int) $y_train[$nb['i']];
            $key = (string) $lbl;
            $votes[$key] = ($votes[$key] ?? 0) + 1;
            $neighbors[] = ['label' => $lbl, 'distance' => round($nb['d'], 4)];
        }
        arsort($votes);
        $winner = (int) array_key_first($votes);
        $confidence = round(($votes[(string) $winner] / $limit) * 100, 1);

        $labels = [0 => 'No Cardio Disease', 1 => 'Cardio Disease Risk'];
        return [
            'prediction' => $winner,
            'prediction_label' => $labels[$winner] ?? ('Class ' . $winner),
            'confidence' => $confidence,
            'neighbors' => $neighbors,
            'is_risk' => $winner === 1,
        ];
    }
}
