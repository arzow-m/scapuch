<?php

namespace APP\plugins\generic\prefilledReviewForm\classes\reviewForm;

use PKP\reviewForm\ReviewForm;

class CustomReviewForm extends ReviewForm
{
    /**
     * Get loadedReviewFormId.
     *
     * @return int
     */
    public function getLoadedReviewFormId()
    {
        return $this->getData('loaded_review_form_id');
    }

    /**
     * Set loadedReviewFormId.
     *
     */
    public function setLoadedReviewFormId($loadedReviewFormId)
    {
        $this->setData('loaded_review_form_id', $loadedReviewFormId);
    }

    public function getSections()
    {
        $sections = $this->getData('sections');
        return is_string($sections) ? json_decode($sections, true) : $sections;
    }

    public function setSections(array $sections)
    {
        $this->setData('sections', json_encode($sections));
    }

    public function addSection(array $section)
    {
        $sections = $this->getSections() ?: [];

        // Determine the next sequence number
        $nextSequence = 1;
        if (!empty($sections)) {
            $nextSequence = max(array_column($sections, 'sequence')) + 1;
        }

        $section['id'] = count($sections) + 1; // Assign a new ID
        $section['sequence'] = $nextSequence; // Assign the next sequence
        $sections[] = $section;

        $this->setSections($sections);
        return $section['id'];
    }

    public function removeSection(int $sectionId)
    {
        $sections = $this->getSections();

        // Filter out the section to be removed
        $sections = array_filter($sections, fn($section) => $section['id'] !== $sectionId);

        // Reindex and adjust sequence numbers
        $updatedSections = [];
        $sequence = 1; // Start from 1
        foreach ($sections as $section) {
            $section['sequence'] = $sequence++; // Adjust the sequence numbers
            $updatedSections[] = $section;
        }

        $this->setSections($updatedSections);
    }

}