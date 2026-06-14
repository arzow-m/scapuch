<?php

/**
 * @file PrefilledReviewFormPlugin.php
 *
 * @class PrefilledReviewForm
 * @brief Plugin class to allow prefilling a review form with data from a previous review.
 */

 namespace APP\plugins\generic\prefilledReviewForm;

use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;
use PKP\db\DAORegistry;
use APP\core\Application;
use APP\plugins\generic\prefilledReviewForm\classes\reviewForm\CustomReviewFormDAO;
use APP\plugins\generic\prefilledReviewForm\classes\reviewForm\CustomReviewFormResponseDAO;

class PrefilledReviewFormPlugin extends GenericPlugin
{
    private $availableReviewForms = [];
    private $reviewForm;

    /**
     * Register the plugin
     */
    public function register($category, $path, $mainContextId = null)
    {
        $success = parent::register($category, $path);
        if ($success && $this->getEnabled()) {
            $this->loadAllReviewForms();
            DAORegistry::registerDAO('ReviewFormDAO', new CustomReviewFormDAO());
            DAORegistry::registerDAO('ReviewFormResponseDAO', new CustomReviewFormResponseDAO());
            Hook::add('TemplateManager::fetch', [$this, 'addReviewFormDropdownOption']);
            Hook::add('TemplateResource::getFilename', [$this, '_overridePluginTemplates']);
            Hook::add('ReviewFormDAO::_fromRow', [$this, 'getReviewForm']);
        }
        return $success;
    }

    /**
     * Provide a name for this plugin.
     *
     * @return stringt
     */
    public function getDisplayName()
    {
        return __('plugins.generic.prefilledReviewForm.displayName');
    }

    /**
     * Provide a description for this plugin.
     *
     * @return string
     */
    public function getDescription()
    {
        return __('plugins.generic.prefilledReviewForm.description');
    }

    /**
     * Load all review forms for the current context and store them in $this->availableReviewForms.
     * Used to populate the "prefill from" dropdown in the review form settings UI.
     */
    public function loadAllReviewForms()
    {
        $reviewFormDao = DAORegistry::getDAO('ReviewFormDAO');
        $context = Application::get()->getRequest()->getContext();
        $reviewForms = $reviewFormDao->getByAssocId(Application::getContextAssocType(), $context->getId());
        $this->availableReviewForms = $reviewForms->toAssociativeArray();
    }

    /**
     *
     * When the review form settings page is loaded, add a dropdown of other review forms
     * that can be used as a "loaded/prefilled" form (excluding the current one).
     */
    public function addReviewFormDropdownOption($hookName, $args)
    {
        $templateMgr = $args[0]; 
        $template = $args[1];

        if($template === 'manager/reviewForms/reviewFormForm.tpl') {
            $availableForms = [0 => 'None'];
            $reviewFormId = $templateMgr->getTemplateVars('reviewFormId');

            foreach ($this->availableReviewForms as $form) {
                // Exclude the current form from the dropdown options
                if ($form->_data['id'] != $reviewFormId) {
                    $availableForms[$form->_data['id']] = $form->_data['title']['en'];
                }
            }

            $selectedFormId = 0; // Default to no form selected

            // If editing an existing form, load the saved "loaded review form id"
            if ($reviewFormId) {
                $reviewFormDao = DAORegistry::getDAO('ReviewFormDAO');
                $selectedFormId = $this->reviewForm->getData('loaded_review_form_id');
            }

            // Assign the options to the template
            $templateMgr->assign('availableForms', $availableForms);
            $templateMgr->assign('selectedFormId', $selectedFormId);
        }

        return false;
    }

    /**
     *
     * Stores the ReviewForm object in a class property so other hook callbacks
     * (like addReviewFormDropdownOption) can read its data.
     */
    public function getReviewForm($hookName, $args)
    {
        $reviewForm = &$args[0];

        // Store the reviewForm object in a class property for later use
        $this->reviewForm = $reviewForm;

        return false;
    }
}
