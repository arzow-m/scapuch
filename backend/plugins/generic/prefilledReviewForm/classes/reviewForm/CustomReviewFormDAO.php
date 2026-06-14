<?php

namespace APP\plugins\generic\prefilledReviewForm\classes\reviewForm;

use PKP\reviewForm\ReviewFormDAO;
use APP\plugins\generic\prefilledReviewForm\classes\reviewForm\CustomReviewForm;


class CustomReviewFormDAO extends ReviewFormDAO 
{
     /**
     * Construct a new data object corresponding to this DAO.
     *
     * @return ReviewForm
     */
    public function newDataObject()
    {
        return new CustomReviewForm();
    }

    /**
     * Get additional database fields that should be included when retrieving/saving review form data.
     * This extends the parent class's fields by adding 'loaded_review_form_id' and 'sections'.
     * The loaded_review_form_id tracks which review form this was loaded from, if any.
     * The sections field stores section-specific configuration.
     * 
     * @return array List of additional field names
     */
    public function getAdditionalFieldNames()
    {
        $fields = parent::getAdditionalFieldNames();
        $fields[] = 'loaded_review_form_id';
        $fields[] = 'sections';
        return $fields;
    }


}
