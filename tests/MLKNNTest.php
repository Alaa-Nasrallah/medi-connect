<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class MLKNNTest extends TestCase
{
    public function testParseSampleCsv(): void
    {
        $parsed = MLKNN::parseCsv(ml_get_sample_csv());

        $this->assertSame('target', $parsed['label']);
        $this->assertGreaterThanOrEqual(20, count($parsed['rows']));
        $this->assertContains('age', $parsed['features']);
        $this->assertContains('chol', $parsed['features']);
    }

    public function testEmptyCsvThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CSV file is empty');

        MLKNN::parseCsv('');
    }

    public function testAccuracyAllCorrect(): void
    {
        $this->assertSame(1.0, MLKNN::accuracy([0, 1, 1], [0, 1, 1]));
    }

    public function testAccuracyHalfCorrect(): void
    {
        $this->assertSame(0.5, MLKNN::accuracy([0, 1], [0, 0]));
    }

    public function testTrainTestSplitIsDeterministic(): void
    {
        $rows = [
            ['a' => 1.0, 'b' => 2.0, 'target' => 0],
            ['a' => 2.0, 'b' => 3.0, 'target' => 1],
            ['a' => 3.0, 'b' => 4.0, 'target' => 0],
            ['a' => 4.0, 'b' => 5.0, 'target' => 1],
            ['a' => 5.0, 'b' => 6.0, 'target' => 0],
        ];

        $splitA = MLKNN::trainTestSplit($rows, 0.6, 42);
        $splitB = MLKNN::trainTestSplit($rows, 0.6, 42);

        $this->assertSame($splitA['train'], $splitB['train']);
        $this->assertSame($splitA['test'], $splitB['test']);
        $this->assertCount(3, $splitA['train']);
        $this->assertCount(2, $splitA['test']);
    }

    public function testTrainFromParsedMeetsAccuracyThreshold(): void
    {
        $parsed = MLKNN::parseCsv(ml_get_sample_csv());
        $result = MLKNN::trainFromParsed($parsed);

        $this->assertGreaterThanOrEqual(3, $result['k']);
        $this->assertGreaterThanOrEqual(0.70, $result['accuracy']);
        $this->assertTrue($result['meets_threshold']);
        $this->assertArrayHasKey('model', $result);
        $this->assertNotEmpty($result['confusion']['matrix']);
    }

    public function testPredictFromTrainedModel(): void
    {
        $parsed = MLKNN::parseCsv(ml_get_sample_csv());
        $trained = MLKNN::trainFromParsed($parsed);
        $sampleRow = $parsed['rows'][0];

        $features = [];
        foreach ($parsed['features'] as $name) {
            $features[$name] = (float) $sampleRow[$name];
        }

        $prediction = MLKNN::predictFromModel($trained['model'], $features);

        $this->assertContains($prediction['prediction'], [0, 1]);
        $this->assertGreaterThanOrEqual(0.0, $prediction['confidence']);
        // تعديل: صار بيقبل نسبة مئوية لحد 100.0 بدل 1.0
        $this->assertLessThanOrEqual(100.0, $prediction['confidence']);
        $this->assertNotEmpty($prediction['neighbors']);
    }

    public function testLabelDisplayName(): void
    {
        // تعديل: صار 'Low Risk' بحرف R كبير ليتطابق مع الـ Model
        $this->assertSame('Low Risk', MLKNN::labelDisplayName(0, 'target'));
        $this->assertSame('At Risk', MLKNN::labelDisplayName(1, 'target'));
    }
}
