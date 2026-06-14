<?php

namespace APP\plugins\generic\authorResponse\migration;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PKP\migration\Migration;

/**
 * Schema for author responses (used by AuthorFormResponseDAO).
 */
class InstallAuthorFormResponsesTable extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('author_form_responses')) {
            return;
        }

        Schema::create('author_form_responses', function (Blueprint $table) {
            $table->bigIncrements('author_response_id');
            $table->unsignedBigInteger('review_form_id');
            $table->unsignedBigInteger('review_id');
            $table->unsignedBigInteger('submission_id');
            $table->unsignedBigInteger('section_id');
            $table->unsignedBigInteger('review_form_element_id')->nullable();
            $table->longText('response_text');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('author_form_responses');
    }
}
