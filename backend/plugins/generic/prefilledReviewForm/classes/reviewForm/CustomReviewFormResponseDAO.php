<?php

namespace APP\plugins\generic\prefilledReviewForm\classes\reviewForm;

use PKP\reviewForm\ReviewFormResponseDAO;
use Illuminate\Support\Facades\DB;

class CustomReviewFormResponseDAO extends ReviewFormResponseDAO
{
    /**
     * Build prefilled responses for a given review assignment.
     *
     * @param mixed $reviewAssignment ReviewAssignment object (expects getters like getSubmissionId(), getReviewerId(), etc.)
     * @return array<string|int, mixed> Map of current element IDs to response values
     */
    public function getReviewResponsesForPrefilledForm($reviewAssignment)
    {
        // Find the previous review assignment for the same submission + reviewer (largest review_id less than current).
        $previousReviewAssignment = DB::table('review_assignments')
            ->where('submission_id', $reviewAssignment->getSubmissionId())
            ->where('reviewer_id', $reviewAssignment->getReviewerId())
            ->where('review_id', '<', $reviewAssignment->getId())
            ->orderBy('review_id', 'desc')
            ->first();

        if (!$previousReviewAssignment) {
            error_log("No previous review assignment found.");
            return [];
        }

        $previousReviewId = $previousReviewAssignment->review_id;

        // Find the review form ID used in the previous review round.
        $originalReviewFormId = DB::table('review_assignments')
            ->where('review_id', $previousReviewId)
            ->value('review_form_id');

        /**
         * Build a mapping of duplicated element IDs to their original element IDs.
         * This comes from review_form_element_settings:
         * - setting_name = original_element_id
         * - setting_value = original element id
         *
         * Also enure to only grab mappings where the duplicated element belongs
         * to the CURRENT review form id (current round).
         *
         * Result: [newElementId => oldElementId]
         */
        $originalElementMappings = DB::table('review_form_element_settings as rfs')
            ->join('review_form_elements as rfe', 'rfs.review_form_element_id', '=', 'rfe.review_form_element_id')
            ->where('rfs.setting_name', 'original_element_id')
            ->where('rfe.review_form_id', '=', $reviewAssignment->getReviewFormId())
            ->pluck('rfs.setting_value', 'rfs.review_form_element_id');

        /**
         * Fetch the reviewer responses from the previous review_id using the ORIGINAL element IDs.
         * Result: [originalElementId => response_value]
         */
        $originalReviewerResponses = DB::table('review_form_responses')
            ->whereIn('review_form_element_id', $originalElementMappings->values())
            ->where('review_id', $previousReviewId)
            ->pluck('response_value', 'review_form_element_id')
            ->map(function ($value) {
                // Some multi-select responses may be stored as JSON arrays.
                if (is_string($value) && str_starts_with($value, '[')) {
                    return json_decode($value, true);
                }
                // Normalize numeric values to int where possible.
                return is_numeric($value) ? (int) $value : $value;
            });

        /**
         * Fetch author responses saved by the Author Response plugin for the previous review.
         * These may be:
         * - section-level (review_form_element_id is NULL) => key = section_id
         * - inline under a specific element => key = section_id + '_' + review_form_element_id
         */
        $rawAuthorResponses = DB::table('author_form_responses')
            ->where('review_form_id', $originalReviewFormId)
            ->where('review_id', $previousReviewId)
            ->get();

        $authorResponses = [];
        foreach ($rawAuthorResponses as $row) {
            if (!is_null($row->review_form_element_id)) {
                // Inline response under a specific form element.
                $key = $row->section_id . '_' . $row->review_form_element_id;
            } else {
                // Section-level comment.
                $key = $row->section_id;
            }
            $authorResponses[$key] = $row->response_text;
        }

        /**
         * Find duplicated elements that are "Authors Response" comment boxes in the CURRENT form.
         * These are inserted by the slider/author-response workflow and have:
         * - setting_name = question
         * - setting_value = <p>Authors Response</p>
         *
         * Result is a list of element IDs for those boxes.
         */
        $duplicatedAuthorComments = DB::table('review_form_element_settings as rfs')
            ->join('review_form_elements as rfe', 'rfs.review_form_element_id', '=', 'rfe.review_form_element_id')
            ->where('rfs.setting_name', 'question')
            ->where('rfs.setting_value', '<p>Authors Response</p>')
            ->pluck('rfe.review_form_element_id', 'rfs.review_form_element_id');

        /**
         * For those "Authors Response" elements, fetch their sectionDetails (to know which section they belong to).
         *
         * Result: [newElementId => sectionDetailsJson]
         */
        $duplicatedSections = DB::table('review_form_element_settings as rfs')
            ->join('review_form_elements as rfe', 'rfs.review_form_element_id', '=', 'rfe.review_form_element_id')
            ->whereIn('rfs.review_form_element_id', $duplicatedAuthorComments->keys())
            ->where('rfs.setting_name', 'sectionDetails')
            ->where('rfe.review_form_id', $reviewAssignment->getReviewFormId())
            ->pluck('rfs.setting_value', 'rfs.review_form_element_id');

        // Final output: [currentElementId => value]
        $prefilledReviewFormResponses = [];

        /**
         * 1) Prefill reviewer responses:
         * Map: newElementId -> oldElementId -> previous response
         */
        foreach ($originalElementMappings as $newElementId => $originalElementId) {
            if (isset($originalReviewerResponses[$originalElementId])) {
                $responseValue = $originalReviewerResponses[$originalElementId];

                // Defensive decode in case it still arrives as a JSON string.
                if (is_string($responseValue) && str_starts_with($responseValue, '[')) {
                    $responseValue = json_decode($responseValue, true);
                }

                $prefilledReviewFormResponses[$newElementId] = $responseValue;
            }
        }

        /**
         * 2) Prefill author responses into duplicated "Authors Response" boxes.
         *
         * Linking logic:
         * - First try an inline author response using:
         *     sectionId + '_' + linked_original_element_id
         * - Otherwise fallback to section-level author response using:
         *     sectionId
         */
        $duplicatedSectionsArray = $duplicatedSections->toArray();

        $linkedElementMap = DB::table('review_form_element_settings')
            ->whereIn('review_form_element_id', array_keys($duplicatedSectionsArray))
            ->where('setting_name', 'linked_original_element_id')
            ->pluck('setting_value', 'review_form_element_id'); // [new_id => old_id]

        foreach ($duplicatedSections as $newElementId => $sectionJson) {
            $decodedSection = json_decode($sectionJson, true);
            $sectionId = $decodedSection['id'] ?? null;

            // Try mapping by original element ID (inline author response)
            if (isset($linkedElementMap[$newElementId]) && isset($authorResponses[$sectionId . '_' . $linkedElementMap[$newElementId]])) {
                $prefilledReviewFormResponses[$newElementId] = $authorResponses[$sectionId . '_' . $linkedElementMap[$newElementId]];
            }
            // Fallback: section-level author response
            elseif ($sectionId !== null && isset($authorResponses[$sectionId])) {
                $prefilledReviewFormResponses[$newElementId] = $authorResponses[$sectionId];
            }
        }

        return $prefilledReviewFormResponses;
    }
}
