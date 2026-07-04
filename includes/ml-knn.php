<?php
declare(strict_types=1);

/**
 * K-Nearest Neighbors classifier for health CSV datasets.
 * Pure PHP — no Python/sklearn required on the server.
 */
final class MLKNN
{
    private const MIN_ACCURACY = 0.70;
    private const K_CANDIDATES = [3, 5, 7, 9, 11, 13];

    /** @return array{headers: string[], rows: array<int, array<string, float|int|string>>, label: string, features: string[]} */
    public static function parseCsv(string $content, ?string $labelColumn = null): array
    {
        $content = trim(str_replace("\r\n", "\n", $content));
        if ($content === '') {
            throw new InvalidArgumentException('CSV file is empty.');
        }

        $lines = array_values(array_filter(explode("\n", $content), static fn(string $l): bool => trim($l) !== ''));
        if (count($lines) < 10) {
            throw new InvalidArgumentException('CSV needs at least 10 rows (including header) to train KNN.');
        }

        $delimiter = self::detectDelimiter($lines[0]);
        $headers = array_map('trim', str_getcsv($lines[0], $delimiter, '"', '\\'));
        if (count($headers) < 3) {
            throw new InvalidArgumentException('CSV must have a header row and at least 2 feature columns plus a label.');
        }

        $label = $labelColumn ?? self::detectLabelColumn($headers);
        $labelIndex = array_search($label, $headers, true);
        if ($labelIndex === false) {
            throw new InvalidArgumentException("Label column '{$label}' not found in CSV headers.");
        }

        $features = [];
        foreach ($headers as $i => $name) {
            if ($i !== $labelIndex) {
                $features[] = $name;
            }
        }

        $rows = [];
        for ($i = 1, $n = count($lines); $i < $n; $i++) {
            $cells = str_getcsv($lines[$i], $delimiter, '"', '\\');
            if (count($cells) < count($headers)) {
                continue;
            }
            $row = [];
            $valid = true;
            foreach ($headers as $j => $name) {
                $raw = trim((string) ($cells[$j] ?? ''));
                if ($j === $labelIndex) {
                    if ($raw === '' || !is_numeric($raw)) {
                        $valid = false;
                        break;
                    }
                    $row[$name] = (int) $raw;
                } else {
                    if ($raw === '' || !is_numeric($raw)) {
                        $valid = false;
                        break;
                    }
                    $row[$name] = (float) $raw;
                }
            }
            if ($valid) {
                $rows[] = $row;
            }
        }

        if (count($rows) < 20) {
            throw new InvalidArgumentException('Need at least 20 valid numeric rows after parsing the CSV.');
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
            'label' => $label,
            'features' => $features,
        ];
    }

    /**
     * @param array<int, array<string, float|int|string>> $rows
     * @return array{train: array, test: array, split: float}
     */
    public static function trainTestSplit(array $rows, float $ratio = 0.8, int $seed = 42): array
    {
        $copy = $rows;
        mt_srand($seed);
        for ($i = count($copy) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$copy[$i], $copy[$j]] = [$copy[$j], $copy[$i]];
        }

        $splitAt = (int) floor(count($copy) * $ratio);
        $splitAt = max(1, min($splitAt, count($copy) - 1));

        return [
            'train' => array_slice($copy, 0, $splitAt),
            'test' => array_slice($copy, $splitAt),
            'split' => $ratio,
        ];
    }

    /**
     * @param array<int, array<string, float|int|string>> $train
     * @param array<int, array<string, float|int|string>> $test
     * @param string[] $features
     * @return array{trainX: float[][], testX: float[][], mins: float[], maxs: float[]}
     */
    public static function normalize(array $train, array $test, array $features): array
    {
        $mins = [];
        $maxs = [];
        foreach ($features as $f) {
            $vals = array_map(static fn(array $r): float => (float) $r[$f], $train);
            $mins[$f] = min($vals);
            $maxs[$f] = max($vals);
            if ($maxs[$f] - $mins[$f] < 1e-9) {
                $maxs[$f] = $mins[$f] + 1.0;
            }
        }

        $norm = static function (array $rows) use ($features, $mins, $maxs): array {
            $out = [];
            foreach ($rows as $row) {
                $vec = [];
                foreach ($features as $f) {
                    $vec[] = ((float) $row[$f] - $mins[$f]) / ($maxs[$f] - $mins[$f]);
                }
                $out[] = $vec;
            }
            return $out;
        };

        return [
            'trainX' => $norm($train),
            'testX' => $norm($test),
            'mins' => array_values($mins),
            'maxs' => array_values($maxs),
        ];
    }

    /** @param float[][] $X */
    public static function normalizeSample(array $sample, array $mins, array $maxs): array
    {
        $out = [];
        foreach ($sample as $i => $val) {
            $range = $maxs[$i] - $mins[$i];
            if ($range < 1e-9) {
                $range = 1.0;
            }
            $out[] = ((float) $val - $mins[$i]) / $range;
        }
        return $out;
    }

    /**
     * @param float[][] $X_train
     * @param int[]|float[] $y_train
     * @param float[][] $X_test
     * @param int[]|float[] $y_test
     * @return array{k: int, accuracy: float, predictions: array, confusion: array, meets_threshold: bool}
     */
    public static function findBestK(
        array $X_train,
        array $y_train,
        array $X_test,
        array $y_test,
        ?int $fixedK = null
    ): array {
        $candidates = $fixedK !== null ? [$fixedK] : self::K_CANDIDATES;
        $best = null;

        foreach ($candidates as $k) {
            if ($k > count($X_train)) {
                continue;
            }
            $preds = self::predictBatch($X_train, $y_train, $X_test, $k);
            $acc = self::accuracy($y_test, $preds);
            $conf = self::confusionMatrix($y_test, $preds);
            $entry = [
                'k' => $k,
                'accuracy' => $acc,
                'predictions' => $preds,
                'confusion' => $conf,
                'meets_threshold' => $acc >= self::MIN_ACCURACY,
            ];
            if ($best === null
                || ($entry['meets_threshold'] && !$best['meets_threshold'])
                || ($entry['meets_threshold'] === $best['meets_threshold'] && $acc > $best['accuracy'])
            ) {
                $best = $entry;
            }
        }

        if ($best === null) {
            throw new RuntimeException('Could not train KNN — not enough data for the chosen k values.');
        }

        return $best;
    }

    /**
     * @param float[][] $X_train
     * @param int[]|float[] $y_train
     * @param float[][] $X_query
     */
    public static function predictBatch(array $X_train, array $y_train, array $X_query, int $k): array
    {
        $preds = [];
        foreach ($X_query as $x) {
            $preds[] = self::predictOne($X_train, $y_train, $x, $k);
        }
        return $preds;
    }

    /**
     * @param float[][] $X_train
     * @param int[]|float[] $y_train
     * @param float[] $x
     */
    public static function predictOne(array $X_train, array $y_train, array $x, int $k): int|float
    {
        $distances = [];
        foreach ($X_train as $i => $trainRow) {
            $distances[] = ['i' => $i, 'd' => self::euclidean($x, $trainRow)];
        }
        usort($distances, static fn(array $a, array $b): int => $a['d'] <=> $b['d']);

        $votes = [];
        $limit = min($k, count($distances));
        for ($i = 0; $i < $limit; $i++) {
            $label = $y_train[$distances[$i]['i']];
            $key = (string) $label;
            $votes[$key] = ($votes[$key] ?? 0) + 1;
        }
        arsort($votes);
        return (int) array_key_first($votes);
    }

    /**
     * @param int[]|float[] $y_true
     * @param int[]|float[] $y_pred
     */
    public static function accuracy(array $y_true, array $y_pred): float
    {
        $n = count($y_true);
        if ($n === 0) {
            return 0.0;
        }
        $correct = 0;
        for ($i = 0; $i < $n; $i++) {
            if ((string) $y_true[$i] === (string) $y_pred[$i]) {
                $correct++;
            }
        }
        return round($correct / $n, 4);
    }

    /**
     * @param int[]|float[] $y_true
     * @param int[]|float[] $y_pred
     * @return array{labels: int[], matrix: int[][]}
     */
    public static function confusionMatrix(array $y_true, array $y_pred): array
    {
        $labels = array_values(array_unique(array_map('intval', array_merge($y_true, $y_pred))));
        sort($labels);
        $size = count($labels);
        $index = array_flip($labels);
        $matrix = array_fill(0, $size, array_fill(0, $size, 0));

        for ($i = 0, $n = count($y_true); $i < $n; $i++) {
            $r = $index[(int) $y_true[$i]] ?? 0;
            $c = $index[(int) $y_pred[$i]] ?? 0;
            $matrix[$r][$c]++;
        }

        return ['labels' => $labels, 'matrix' => $matrix];
    }

    /**
     * Full training pipeline from parsed CSV data.
     *
     * @param array{rows: array, label: string, features: string[]} $parsed
     */
    public static function trainFromParsed(array $parsed, ?int $k = null): array
    {
        $split = self::trainTestSplit($parsed['rows']);
        $norm = self::normalize($split['train'], $split['test'], $parsed['features']);

        $y_train = array_map(static fn(array $r) => (int) $r[$parsed['label']], $split['train']);
        $y_test = array_map(static fn(array $r) => (int) $r[$parsed['label']], $split['test']);

        $result = self::findBestK($norm['trainX'], $y_train, $norm['testX'], $y_test, $k);

        $classCounts = [];
        foreach ($parsed['rows'] as $row) {
            $lbl = (int) $row[$parsed['label']];
            $classCounts[$lbl] = ($classCounts[$lbl] ?? 0) + 1;
        }

        return [
            'k' => $result['k'],
            'accuracy' => $result['accuracy'],
            'accuracy_pct' => round($result['accuracy'] * 100, 1),
            'meets_threshold' => $result['meets_threshold'],
            'min_accuracy_pct' => self::MIN_ACCURACY * 100,
            'train_size' => count($split['train']),
            'test_size' => count($split['test']),
            'confusion' => $result['confusion'],
            'feature_names' => $parsed['features'],
            'label_name' => $parsed['label'],
            'class_distribution' => $classCounts,
            'model' => [
                'k' => $result['k'],
                'feature_names' => $parsed['features'],
                'label_name' => $parsed['label'],
                'mins' => $norm['mins'],
                'maxs' => $norm['maxs'],
                'X_train' => $norm['trainX'],
                'y_train' => $y_train,
            ],
        ];
    }

    /**
     * @param array $model Stored model from trainFromParsed
     * @param array<string, float> $sample Feature name => value
     * @return array{prediction: int, confidence: float, neighbors: array}
     */
    public static function predictFromModel(array $model, array $sample): array
    {
        $vec = [];
        foreach ($model['feature_names'] as $i => $name) {
            if (!isset($sample[$name]) || !is_numeric($sample[$name])) {
                throw new InvalidArgumentException("Missing or invalid value for feature: {$name}");
            }
            $vec[] = (float) $sample[$name];
        }

        $xNorm = self::normalizeSample($vec, $model['mins'], $model['maxs']);
        $k = (int) $model['k'];

        $distances = [];
        foreach ($model['X_train'] as $i => $trainRow) {
            $distances[] = [
                'index' => $i,
                'distance' => self::euclidean($xNorm, $trainRow),
                'label' => (int) $model['y_train'][$i],
            ];
        }
        usort($distances, static fn(array $a, array $b): int => $a['distance'] <=> $b['distance']);

        $votes = [];
        $neighbors = [];
        $limit = min($k, count($distances));
        for ($i = 0; $i < $limit; $i++) {
            $nb = $distances[$i];
            $key = (string) $nb['label'];
            $votes[$key] = ($votes[$key] ?? 0) + 1;
            $neighbors[] = [
                'label' => $nb['label'],
                'distance' => round($nb['distance'], 4),
            ];
        }
        arsort($votes);
        $winner = (int) array_key_first($votes);
        $confidence = round(($votes[(string) $winner] / $limit) * 100, 1);

        return [
            'prediction' => $winner,
            'confidence' => $confidence,
            'neighbors' => $neighbors,
        ];
    }

    public static function labelDisplayName(int $label, string $labelColumn): string
    {
        if (strtolower($labelColumn) === 'cardio') {
            return $label === 0 ? 'No Cardio Disease' : 'Cardio Disease Risk';
        }
        if (in_array(strtolower($labelColumn), ['target', 'heart_disease', 'disease', 'outcome'], true)) {
            return $label === 0 ? 'Low Risk' : 'At Risk';
        }
        return 'Class ' . $label;
    }

    private static function detectDelimiter(string $line): string
    {
        $candidates = [',', ';', "\t"];
        $best = ',';
        $bestCount = 0;
        foreach ($candidates as $d) {
            $count = count(str_getcsv($line, $d, '"', '\\'));
            if ($count > $bestCount) {
                $bestCount = $count;
                $best = $d;
            }
        }
        return $best;
    }

    /** @param string[] $headers */
    private static function detectLabelColumn(array $headers): string
    {
        $preferred = ['target', 'label', 'outcome', 'class', 'heart_disease', 'disease', 'diagnosis'];
        foreach ($preferred as $name) {
            foreach ($headers as $h) {
                if (strtolower($h) === $name) {
                    return $h;
                }
            }
        }
        return $headers[count($headers) - 1];
    }

    /** @param float[] $a @param float[] $b */
    private static function euclidean(array $a, array $b): float
    {
        $sum = 0.0;
        $n = count($a);
        for ($i = 0; $i < $n; $i++) {
            $diff = $a[$i] - $b[$i];
            $sum += $diff * $diff;
        }
        return sqrt($sum);
    }
}
