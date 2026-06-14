<?php

namespace APP\plugins\generic\prefilledReviewForm\classes\controllers\grid\settings\reviewForms\form;

use PKP\controllers\grid\settings\reviewForms\form\ReviewFormForm;
use APP\core\Application;
use PKP\db\DAORegistry;
use APP\plugins\generic\prefilledReviewForm\classes\reviewForm\CustomReviewFormDAO;
use PKP\reviewForm\ReviewFormDAO;

/**
 * Extends the core ReviewFormForm to support the Prefilled Review Form plugin.
 *
 * Adds support for:
 * - loaded_review_form_id (the review form to prefill from)
 * - sections (read-only here, but included to keep form data consistent)
 */
class CustomReviewFormForm extends ReviewFormForm
{
    /**
     * Initialize form data from current settings.
     *
     * When editing an existing review form, preload its title/description and
     * the selected loaded_review_form_id so the UI can display the saved value.
     */
    public function initData()
    {
        if ($this->reviewFormId) {
            $request = Application::get()->getRequest();
            $context = $request->getContext();

            $reviewFormDao = DAORegistry::getDAO('ReviewFormDAO');
            $reviewForm = $reviewFormDao->getById(
                $this->reviewFormId,
                Application::getContextAssocType(),
                $context->getId()
            );

            $this->setData('title', $reviewForm->getTitle(null));
            $this->setData('description', $reviewForm->getDescription(null));
            $this->setData('loaded_review_form_id', $reviewForm->getLoadedReviewFormId());
            $this->setData('sections', $reviewForm->getSections());
        }
    }

    /**
     * Read user-submitted form values.
     */
    public function readInputData()
    {
        $this->readUserVars(['title', 'description', 'loaded_review_form_id']);
    }

    /**
     * Persist the ReviewForm changes.
     *
     * @copydoc Form::execute()
     */
    public function execute(...$functionArgs)
    {
        $request = Application::get()->getRequest();
        $context = $request->getContext();

        $reviewFormDao = DAORegistry::getDAO('ReviewFormDAO');

        // Load existing review form or create a new data object.
        if ($this->reviewFormId) {
            $reviewForm = $reviewFormDao->getById(
                $this->reviewFormId,
                Application::getContextAssocType(),
                $context->getId()
            );
        } else {
            $reviewForm = $reviewFormDao->newDataObject();
            $reviewForm->setAssocType(Application::getContextAssocType());
            $reviewForm->setAssocId($context->getId());
            $reviewForm->setActive(0);
            $reviewForm->setSequence(REALLY_BIG_NUMBER);
        }

        $reviewForm->setTitle($this->getData('title'), null);
        $reviewForm->setDescription($this->getData('description'), null);
        $reviewForm->setLoadedReviewFormId($this->getData('loaded_review_form_id'));

        // Insert or update
        if ($this->reviewFormId) {
            $reviewFormDao->updateObject($reviewForm);
            $this->reviewFormId = $reviewForm->getId();
        } else {
            $this->reviewFormId = $reviewFormDao->insertObject($reviewForm);
            $reviewFormDao->resequenceReviewForms(Application::getContextAssocType(), $context->getId());
        }

        parent::execute(...$functionArgs);
    }
}
