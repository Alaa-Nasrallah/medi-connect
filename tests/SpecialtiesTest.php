<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class SpecialtiesTest extends TestCase
{
    public function testMedicalSpecialtiesListIsNonEmpty(): void
    {
        $list = get_medical_specialties();

        $this->assertNotEmpty($list);
        $this->assertContains('Cardiology', $list);
        $this->assertContains('General Practice', $list);
    }

    public function testRenderSpecialtyOptionsEscapesHtml(): void
    {
        $html = render_specialty_options('Cardiology &amp; Surgery');

        $this->assertStringContainsString('<option value="">Select specialty</option>', $html);
        $this->assertStringContainsString('Cardiology', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function testRenderSpecialtyOptionsMarksSelected(): void
    {
        $html = render_specialty_options('Neurology');

        $this->assertMatchesRegularExpression('/value="Neurology" selected/', $html);
    }
}
