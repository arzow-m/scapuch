<?php

namespace APP\plugins\generic\authorResponse\classes;

use PKP\db\DAO;

/**
 * DAO for the `author_form_responses` table.
 *
 * Handles CRUD-style operations for author responses
 * submitted against reviewer forms.
 */
class AuthorFormResponseDAO extends DAO
{
    /**
     * Retrieve all author responses.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $result = $this->retrieve('SELECT * FROM author_form_responses');

        $responses = [];
        foreach ($result as $row) {
            $responses[] = $this->mapRowToResponse((array) $row);
        }

        return $responses;
    }

    /**
     * Get a single author response by:
     * - review assignment ID
     * - review form ID
     * - section ID
     */
    public function getResponse(int $reviewId, int $reviewFormId, int $sectionId): ?array
    {
        $result = $this->retrieve(
            'SELECT * FROM author_form_responses 
             WHERE review_id = ? AND review_form_id = ? AND section_id = ?',
            [$reviewId, $reviewFormId, $sectionId]
        );

        $row = $result->current();

        return $row ? $this->mapRowToResponse((array) $row) : null;
    }

    /**
     * Get a response by review assignment ID and submission ID.
     * Mainly used to check whether a response exists.
     */
    public function getResponseByReviewAssignment(int $reviewId, int $submissionId): ?array
    {
        $result = $this->retrieve(
            'SELECT * FROM author_form_responses 
             WHERE review_id = ? AND submission_id = ? 
             LIMIT 1',
            [$reviewId, $submissionId]
        );

        $row = $result->current();

        return $row ? $this->mapRowToResponse((array) $row) : null;
    }

    /**
     * Insert a new author response or update an existing one.
     *
     * If a matching row already exists (same review/form/section/element),
     * it updates the response_text. Otherwise, it inserts a new record.
     */
    public function saveOrUpdateResponse(
        int $reviewId,
        int $reviewFormId,
        int $submissionId,
        int $sectionId,
        string $responseText,
        ?int $reviewFormElementId = null
    ): void {
        // Build WHERE condition depending on whether element-level response is used.
        $elementCondition = $reviewFormElementId === null
            ? 'review_form_element_id IS NULL'
            : 'review_form_element_id = ?';

        $params = $reviewFormElementId === null
            ? [$reviewId, $reviewFormId, $sectionId]
            : [$reviewId, $reviewFormId, $sectionId, $reviewFormElementId];

        $existingRow = $this->retrieve(
            "SELECT * FROM author_form_responses
             WHERE review_id = ? 
               AND review_form_id = ? 
               AND section_id = ? 
               AND $elementCondition",
            $params
        )->current();

        if ($existingRow) {
            // Update existing response
            $updateParams = $reviewFormElementId === null
                ? [$responseText, $reviewId, $reviewFormId, $sectionId]
                : [$responseText, $reviewId, $reviewFormId, $sectionId, $reviewFormElementId];

            $this->update(
                "UPDATE author_form_responses 
                 SET response_text = ?, updated_at = NOW()
                 WHERE review_id = ? 
                   AND review_form_id = ? 
                   AND section_id = ? 
                   AND $elementCondition",
                $updateParams
            );
        } else {
            // Insert new response
            $this->update(
                'INSERT INTO author_form_responses
                 (review_form_id, review_id, submission_id, section_id, review_form_element_id, response_text, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())',
                [
                    $reviewFormId,
                    $reviewId,
                    $submissionId,
                    $sectionId,
                    $reviewFormElementId,
                    $responseText
                ]
            );
        }
    }

    /**
     * Check if any response exists for a given review assignment + submission.
     */
    public function hasResponse(int $reviewId, int $submissionId): bool
    {
        $result = $this->retrieve(
            'SELECT COUNT(*) AS total_count 
             FROM author_form_responses 
             WHERE review_id = ? AND submission_id = ?',
            [$reviewId, $submissionId]
        );

        $row = $result->current();

        return $row && isset($row->total_count) && (int) $row->total_count > 0;
    }

    /**
     * Get all responses for a given review assignment and submission.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getResponsesByReviewAssignment(int $reviewAssignmentId, int $submissionId): array
    {
        $result = $this->retrieve(
            'SELECT * FROM author_form_responses 
             WHERE review_id = ? AND submission_id = ?',
            [$reviewAssignmentId, $submissionId]
        );

        $responses = [];
        foreach ($result as $row) {
            $responses[] = $this->mapRowToResponse((array) $row);
        }

        return $responses;
    }

    /**
     * Convert a DB row into a structured associative array.
     */
    protected function mapRowToResponse(array $row): array
    {
        return [
            'author_response_id'      => $row['author_response_id'],
            'review_form_id'          => $row['review_form_id'],
            'review_id'               => $row['review_id'],
            'submission_id'           => $row['submission_id'],
            'section_id'              => $row['section_id'],
            'review_form_element_id'  => $row['review_form_element_id'],
            'response_text'           => $row['response_text'],
            'created_at'              => $row['created_at'],
            'updated_at'              => $row['updated_at'],
        ];
    }
}
