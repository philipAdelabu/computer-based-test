<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingsSeeder extends Seeder
{
    public function run()
    {
        $settings = [
            [
                'key' => 'school_name',
                'value' => 'CBT System',
                'type' => 'string',
                'group' => 'school',
                'label' => 'School Name',
                'description' => 'The name of your school or institution',
            ],
            [
                'key' => 'school_motto',
                'value' => 'Excellence in Education',
                'type' => 'string',
                'group' => 'school',
                'label' => 'School Motto',
                'description' => 'Your school\'s slogan or motto',
            ],
            [
                'key' => 'school_address',
                'value' => '',
                'type' => 'text',
                'group' => 'school',
                'label' => 'School Address',
                'description' => 'Physical address of the school',
            ],
            [
                'key' => 'school_phone',
                'value' => '',
                'type' => 'string',
                'group' => 'school',
                'label' => 'School Phone',
                'description' => 'Contact phone number',
            ],
            [
                'key' => 'school_email',
                'value' => '',
                'type' => 'string',
                'group' => 'school',
                'label' => 'School Email',
                'description' => 'Contact email address',
            ],
            [
                'key' => 'school_logo',
                'value' => null,
                'type' => 'image',
                'group' => 'school',
                'label' => 'School Logo',
                'description' => 'Upload a logo (PNG, JPG, SVG). Recommended: 200x200px, transparent background',
            ],
            [
                'key' => 'landing_page_title',
                'value' => 'Welcome to Our CBT System',
                'type' => 'string',
                'group' => 'landing',
                'label' => 'Landing Page Title',
                'description' => 'Title displayed on the landing page',
            ],
            [
                'key' => 'landing_page_description',
                'value' => 'A modern computer-based testing platform for schools and institutions.',
                'type' => 'text',
                'group' => 'landing',
                'label' => 'Landing Page Description',
                'description' => 'Brief description shown on the landing page',
            ],
            [
                'key' => 'footer_text',
                'value' => '© ' . date('Y') . ' CBT System. All rights reserved.',
                'type' => 'string',
                'group' => 'general',
                'label' => 'Footer Text',
                'description' => 'Text shown in the footer',
            ],

            // Add these to the array inside database/seeders/SettingsSeeder.php

                [
                    'key' => 'theme_primary',
                    'value' => '#4e73df',
                    'type' => 'color',
                    'group' => 'theme',
                    'label' => 'Primary Color',
                    'description' => 'Main brand color (buttons, navbar, links)',
                ],
                [
                    'key' => 'theme_secondary',
                    'value' => '#1cc88a',
                    'type' => 'color',
                    'group' => 'theme',
                    'label' => 'Secondary Color',
                    'description' => 'Accent color (success, secondary buttons)',
                ],
                [
                    'key' => 'theme_report_header',
                    'value' => '#8b1a1a',
                    'type' => 'color',
                    'group' => 'theme',
                    'label' => 'Report Card Header Color',
                    'description' => 'The dark red banner color on the report card',
                ],
                [
                    'key' => 'theme_report_text',
                    'value' => '#ffffff',
                    'type' => 'color',
                    'group' => 'theme',
                    'label' => 'Report Card Header Text',
                    'description' => 'Text color inside the report card header',
                ],
                [
                    'key' => 'principal_signature',
                    'value' => null,
                    'type' => 'image',
                    'group' => 'school',
                    'label' => 'Principal Signature',
                    'description' => 'Upload the Principal\'s signature image.',
                ],
                [
                    'key' => 'school_stamp',
                    'value' => null,
                    'type' => 'image',
                    'group' => 'school',
                    'label' => 'School Stamp',
                    'description' => 'Upload the official school stamp.',
                ],
                [
                    'key' => 'ca_weight',
                    'value' => '40',
                    'type' => 'number',
                    'group' => 'grading',
                    'label' => 'Continuous Assessment Weight (%)',
                    'description' => 'The percentage weight for Tests/CA (e.g., 30 or 40)',
                ],
                [
                    'key' => 'exam_weight',
                    'value' => '60',
                    'type' => 'number',
                    'group' => 'grading',
                    'label' => 'Exam Weight (%)',
                    'description' => 'The percentage weight for Exams (e.g., 70 or 60)',
                ],
                // In SettingsSeeder.php
                [
                    'key' => 'max_test_slots',
                    'value' => '3',
                    'type' => 'number',
                    'group' => 'grading',
                    'label' => 'Maximum Test Slots',
                    'description' => 'How many tests can contribute to CA (e.g., 3)',
                ],
                [
                    'key' => 'max_exam_slots',
                    'value' => '2',
                    'type' => 'number',
                    'group' => 'grading',
                    'label' => 'Maximum Exam Slots',
                    'description' => 'How many exams can contribute to the final exam (e.g., 2)',
                ],
                
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
