<?php

namespace APP\plugins\generic\prefilledReviewForm\classes\controllers\grid\settings\reviewForms\form;

use PKP\form\Form;
use PKP\db\DAORegistry;
use APP\core\Application;

class ReviewFormSectionForm extends Form
{
    private $reviewFormId;

    /**
     * Constructor
     */
    public function __construct($reviewFormId)
    {
        parent::__construct('manager/reviewForms/reviewFormSectionForm.tpl');
        $this->reviewFormId = $reviewFormId;
    }

    /**
     * Initialize form data
     */
    public function initData()
    {
        $this->setData('reviewFormId', $this->reviewFormId);
        $this->setData('title', '');
    }

    /**
     * Read input data
     */
    public function readInputData()
    {
        $this->readUserVars(['title']);
    }

    /**
     * Execute the form
     */
    public function execute(...$functionArgs)
    {
        $reviewFormDao = DAORegistry::getDAO('ReviewFormDAO');
        
        $request = Application::get()->getRequest();
        $context = $request->getContext();

        $reviewForm = $reviewFormDao->getById(
            $this->reviewFormId,
            Application::getContextAssocType(),
            $context->getId()
        );

        if (!$reviewForm) {
            throw new \Exception('Review form not found.');
        }

        // Add the section to the review form and get its ID
        $newSectionId = $reviewForm->addSection(['title' => $this->getData('title')]);

        // Update the review form object
        $reviewFormDao->updateObject($reviewForm);

        // Return the ID of the new section
        return $newSectionId;
    }

}
