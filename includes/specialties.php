<?php

function get_medical_specialties(): array
{
    return [
        'General Practice',
        'Cardiology',
        'Dermatology',
        'Endocrinology',
        'Gastroenterology',
        'Neurology',
        'Obstetrics & Gynecology',
        'Oncology',
        'Ophthalmology',
        'Orthopedics',
        'Pediatrics',
        'Psychiatry',
        'Pulmonology',
        'Radiology',
        'Urology',
    ];
}

function render_specialty_options(?string $selected = null): string
{
    $html = '<option value="">Select specialty</option>';
    foreach (get_medical_specialties() as $specialty) {
        $sel = ($selected === $specialty) ? ' selected' : '';
        $html .= '<option value="' . htmlspecialchars($specialty) . '"' . $sel . '>'
            . htmlspecialchars($specialty) . '</option>';
    }
    return $html;
}
