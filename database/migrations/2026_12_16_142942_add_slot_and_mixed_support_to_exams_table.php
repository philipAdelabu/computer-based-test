<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('exams', function (Blueprint $table) {
            // For Test A/B/C and Exam slots
            $table->string('assessment_slot')->nullable()->after('assessment_type');
            // e.g., 'test_a', 'test_b', 'test_c', 'exam'

            // Allow mixed theory + objective in a single assessment
            $table->boolean('allow_mixed_questions')->default(false)->after('exam_mode');

            // Intended maximum mark for this slot (e.g., 10 for Test A, 15 for Test B)
            $table->integer('default_marks')->nullable()->after('assessment_slot');

            $table->integer('slot_number')->nullable()->after('assessment_slot');
        });
    }

    public function down()
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn(['assessment_slot', 'allow_mixed_questions', 'default_marks', 'slot_number']);
        });
    }
};