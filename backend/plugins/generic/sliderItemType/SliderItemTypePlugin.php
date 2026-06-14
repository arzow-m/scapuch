<?php

/**
 * @file SliderItemTypePlugin.php
 *
 * @class SliderItemTypePlugin
 * @brief Plugin class to add a slider type review form element in OJS.
 */

namespace APP\plugins\generic\sliderItemType;

use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;
use PKP\db\DAORegistry;
use PKP\components\forms\FormComponent;
use APP\plugins\generic\sliderItemType\classes\reviewForms\SliderReviewFormElement;
use APP\plugins\generic\sliderItemType\classes\reviewForms\SliderReviewFormElementDAO;
use APP\core\Application;
use Illuminate\Support\Facades\DB;

class SliderItemTypePlugin extends GenericPlugin
{
    /**
     * Register the plugin
     */
    public function register($category, $path, $mainContextId = null)
    {
        $success = parent::register($category, $path);
        if ($success && $this->getEnabled()) {
            DAORegistry::registerDAO('ReviewFormElementDAO', new SliderReviewFormElementDAO());
            Hook::add('TemplateManager::fetch', [$this, 'loadReviewFormElementTypeOptions']);
            Hook::add('TemplateManager::fetch', [$this, 'assignReviewFormSections']);
            Hook::add('TemplateResource::getFilename', [$this, '_overridePluginTemplates']);
            Hook::add('TemplateManager::fetch', [$this, 'modifyFormVocabulary']);
            
        }
        return $success;
    }

    /**
     * Provide a name for this plugin.
     *
     * @return string
     */
    public function getDisplayName()
    {
        return __('plugins.generic.sliderItemType.displayName');
    }

    /**
     * Provide a description for this plugin.
     *
     * @return string
     */
    public function getDescription()
    {
        return __('plugins.generic.sliderItemType.description');
    }

    /**
     * Adds the custom slider item type to the review form element type dropdown.
     * Also loads review form section options (if the review form has sections).
     */
    public function loadReviewFormElementTypeOptions($hookName, $args)
    {
        $templateMgr = $args[0];
        $templateName = $args[1];

        // Only modify the "review form element create/edit" template.
        if ($templateName !== 'manager/reviewForms/reviewFormElementForm.tpl') {
            return false;
        }

        $elementTypeOptions = $templateMgr->getTemplateVars('reviewFormElementTypeOptions') ?? [];

        // Add the custom "slider" type option to the dropdown.
        // NOTE: 7 is used here as the custom type key for sliders
        $elementTypeOptions[7] = 'manager.reviewFormElements.slider';

        $templateMgr->assign('reviewFormElementTypeOptions', $elementTypeOptions);

        // Load section dropdown options if this review form supports sections.
        $reviewFormId = $templateMgr->getTemplateVars('reviewFormId');
        if (!$reviewFormId) {
            return false;
        }

        $request = Application::get()->getRequest();
        $context = $request->getContext();

        $reviewFormDao = DAORegistry::getDAO('ReviewFormDAO');
        $reviewForm = $reviewFormDao->getById(
            $reviewFormId,
            Application::getContextAssocType(),
            $context->getId()
        );

        if (!$reviewForm) {
            return false;
        }

        $sections = $reviewForm->getSections();
        if (empty($sections)) {
            $templateMgr->assign('hasSections', false);
            return false;
        }

        $sectionOptions = [0 => 'None'];
        foreach ($sections as $section) {
            $sectionOptions[$section['id']] = $section['title'];
        }

        $templateMgr->assign('sectionOptions', $sectionOptions);
        $templateMgr->assign('hasSections', true);

        return false;
    }

    /**
     * Override FBV element rendering so the custom slider input can be displayed.
     */
    public function modifyFormVocabulary($hookName, $args)
    {
        $templateManager = \PKP\template\PKPTemplateManager::getManager();
        $customVocabulary = new \APP\plugins\generic\sliderItemType\classes\form\CustomFormBuilderVocabulary();

        // Replace the default fbvElement with custom version.
        $templateManager->unregisterPlugin('function', 'fbvElement');
        $templateManager->registerPlugin('function', 'fbvElement', [$customVocabulary, 'smartyFBVElement']);

        // Ensure the hook receives the updated template manager.
        $args[0] = $templateManager;

        return false;
    }

    /**
     * For templates that display review forms, group elements by section and assign:
     * - sectionElements: [sectionId => [elements...]]
     * - sectionNames: [sectionId => "Section Title"]
     * - noSectionElements: [elements without a section]
     */
    public function assignReviewFormSections($hookName, $args)
    {
        $templateMgr = $args[0];
        $templateName = $args[1];

        $supportedTemplates = [
            'manager/reviewForms/previewReviewForm.tpl',
            'controllers/grid/users/reviewer/authorReadReview.tpl',
            'controllers/grid/users/reviewer/authorResponseForm.tpl',
            'controllers/grid/users/reviewer/readReview.tpl',
            'reviewer/review/step3.tpl',
        ];

        if (!in_array($templateName, $supportedTemplates, true)) {
            return false;
        }

        // Try to get review form id from template vars.
        $reviewFormId = $templateMgr->getTemplateVars('reviewFormId');

        // Fallback: reviewAssignment sometimes contains reviewFormId.
        if (!$reviewFormId) {
            $reviewAssignment = $templateMgr->getTemplateVars('reviewAssignment');
            if ($reviewAssignment && method_exists($reviewAssignment, 'getReviewFormId')) {
                $reviewFormId = $reviewAssignment->getReviewFormId();
            }
        }

        if (!$reviewFormId) {
            return false;
        }

        $request = Application::get()->getRequest();
        $context = $request->getContext();

        $reviewFormDao = DAORegistry::getDAO('ReviewFormDAO'); 
        $reviewFormElementDao = DAORegistry::getDAO('ReviewFormElementDAO');

        $reviewForm = $reviewFormDao->getById(
            $reviewFormId,
            Application::getContextAssocType(),
            $context->getId()
        );
        if (!$reviewForm) {
            return false;
        }

        $elementsResult = $reviewFormElementDao->getByReviewFormId($reviewFormId);
        $sections = $reviewForm->getSections();

        // Initialize section maps.
        $sectionElements = [];
        $sectionNames = [];
        $noSectionElements = [];

        foreach ($sections as $section) {
            $sectionId = (int) $section['id'];
            $sectionNames[$sectionId] = $section['title'] ?? 'Uncategorized';
            $sectionElements[$sectionId] = [];
        }

        // Sort each element into the correct section.
        while ($element = $elementsResult->next()) {
            $elementSectionId = 0;

            // OJS stores section info inside the element data.
            if (isset($element->_data['sectionDetails']['id'])) {
                $elementSectionId = (int) $element->_data['sectionDetails']['id'];
            }

            if ($elementSectionId > 0 && isset($sectionNames[$elementSectionId])) {
                $sectionElements[$elementSectionId][] = $element;
            } else {
                $noSectionElements[] = $element;
            }
        }

        // Remove empty sections to avoid rendering blank headings.
        foreach ($sectionElements as $sectionId => $elements) {
            if (empty($elements)) {
                unset($sectionElements[$sectionId], $sectionNames[$sectionId]);
            }
        }

        $templateMgr->assign('sectionElements', $sectionElements);
        $templateMgr->assign('sectionNames', $sectionNames);
        $templateMgr->assign('noSectionElements', $noSectionElements);

        return false;
    }

}
