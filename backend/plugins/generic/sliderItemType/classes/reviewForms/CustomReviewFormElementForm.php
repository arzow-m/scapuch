<?php

namespace APP\plugins\generic\sliderItemType\classes\reviewForms;

use PKP\controllers\grid\settings\reviewForms\form\ReviewFormElementForm;
use APP\plugins\generic\sliderItemType\classes\reviewForms\SliderReviewFormElement;
use DAORegistry;
use APP\core\Application;
use APP\template\TemplateManager;

/**
 * Custom ReviewFormElementForm that:
 * - injects section dropdown options into the element form
 * - adds extra slider-only fields (topic + weights)
 * - persists section details and slider metadata into the review form element
 */
class CustomReviewFormElementForm extends ReviewFormElementForm
{
    /**
     * Assign template variables needed by the custom element form UI.
     */
    public function fetch($request, $template = null, $display = false)
    {
        $templateMgr = TemplateManager::getManager($request);
        $sliderElementHelper = new SliderReviewFormElement();

        // Load available sections for the current review form
        $reviewFormDao = DAORegistry::getDAO('ReviewFormDAO');
        $reviewForm = $reviewFormDao->getById(
            $this->reviewFormId,
            Application::getContextAssocType(),
            $request->getContext()->getId()
        );

        $reviewFormSections = $reviewForm ? $reviewForm->getSections() : [];
        $sectionOptions = [0 => 'None'];

        foreach ($reviewFormSections as $section) {
            $sectionOptions[$section['id']] = $section['title'];
        }

        // Slider-only metadata options (used by the custom slider UI)
        $topicOptions = [
            '' => '— Select a topic —',
            'quality' => 'Quality',
            'novelty' => 'Novelty',
            'importance' => 'Importance / Relevance',
            'presentation' => 'Presentation / Clarity',
        ];

        $templateMgr->assign([
            'reviewFormId' => $this->reviewFormId,
            'reviewFormElementId' => $this->reviewFormElementId,

            'multipleResponsesElementTypes' => $sliderElementHelper->getMultipleResponsesElementTypes(),
            'multipleResponsesElementTypesString' => ';' . implode(';', $sliderElementHelper->getMultipleResponsesElementTypes()) . ';',
            'reviewFormElementTypeOptions' => $sliderElementHelper->getReviewFormElementTypeOptions(),

            'sectionOptions' => $sectionOptions,
            'selectedSectionId' => $this->getData('sectionId'),

            'topicOptions' => $topicOptions,
            'primaryTopic' => $this->getData('primaryTopic') ?? '',
            'primaryWeight' => $this->getData('primaryWeight'),
            'secondaryTopic' => $this->getData('secondaryTopic') ?? '',
            'secondaryWeight' => $this->getData('secondaryWeight'),
        ]);

        return parent::fetch($request, $template, $display);
    }

    /**
     * Initialize form data when editing an existing element, or set defaults for a new element.
     */
    public function initData()
    {
        if ($this->reviewFormElementId) {
            $reviewFormElementDao = DAORegistry::getDAO('ReviewFormElementDAO'); /** @var ReviewFormElementDAO $reviewFormElementDao */
            $reviewFormElement = $reviewFormElementDao->getById($this->reviewFormElementId, $this->reviewFormId);

            $this->_data = [
                'question' => $reviewFormElement->getQuestion(null),
                'description' => $reviewFormElement->getDescription(null),
                'required' => $reviewFormElement->getRequired(),
                'included' => $reviewFormElement->getIncluded(),
                'elementType' => $reviewFormElement->getElementType(),
                'possibleResponses' => $reviewFormElement->getPossibleResponses(null),

                // Section support
                'sectionId' => $reviewFormElement->getSectionDetails()['id'] ?? null,

                // Plugin additions
                'disableElement' => $reviewFormElement->getDisableElement(),
                'includeResponseBoxes' => $reviewFormElement->getIncludeResponseBoxes(),

                // Slider-only metadata
                'primaryTopic' => $reviewFormElement->getData('primaryTopic') ?? '',
                'primaryWeight' => $reviewFormElement->getData('primaryWeight'),
                'secondaryTopic' => $reviewFormElement->getData('secondaryTopic') ?? '',
                'secondaryWeight' => $reviewFormElement->getData('secondaryWeight'),
            ];
        } else {
            // Defaults for new element
            $this->_data = [
                'included' => 1,
                'primaryTopic' => '',
                'primaryWeight' => null,
                'secondaryTopic' => '',
                'secondaryWeight' => null,
            ];
        }
    }

    /**
     * Read user-submitted form values.
     */
    public function readInputData()
    {
        $this->readUserVars([
            'question',
            'description',
            'required',
            'included',
            'elementType',
            'possibleResponses',
            'sectionId',

            // Plugin additions
            'disableElement',
            'includeResponseBoxes',

            // Slider-only metadata
            'primaryTopic',
            'primaryWeight',
            'secondaryTopic',
            'secondaryWeight',
        ]);
    }

    /**
     * Create/update the ReviewFormElement and persist slider metadata when applicable.
     */
    public function execute(...$functionArgs)
    {
        $reviewFormElementDao = DAORegistry::getDAO('ReviewFormElementDAO');
        $request = Application::get()->getRequest();

        // Load existing element or create a new one
        if ($this->reviewFormElementId) {
            $context = $request->getContext();

            $reviewFormElement = $reviewFormElementDao->getById($this->reviewFormElementId);

            // Confirm element belongs to a valid review form for this context
            $reviewFormDao = DAORegistry::getDAO('ReviewFormDAO');
            $reviewForm = $reviewFormDao->getById(
                $reviewFormElement->getReviewFormId(),
                Application::getContextAssocType(),
                $context->getId()
            );
            if (!$reviewForm) {
                fatalError('Invalid review form element ID!');
            }
        } else {
            $reviewFormElement = $reviewFormElementDao->newDataObject();
            $reviewFormElement->setReviewFormId($this->reviewFormId);
            $reviewFormElement->setSequence(REALLY_BIG_NUMBER);
        }

        // Core element fields
        $reviewFormElement->setQuestion($this->getData('question'), null);
        $reviewFormElement->setDescription($this->getData('description'), null);
        $reviewFormElement->setRequired($this->getData('required') ? 1 : 0);
        $reviewFormElement->setIncluded($this->getData('included') ? 1 : 0);
        $reviewFormElement->setElementType($this->getData('elementType'));

        // Plugin fields
        $reviewFormElement->setDisableElement($this->getData('disableElement') ? 1 : 0);
        $reviewFormElement->setIncludeResponseBoxes($this->getData('includeResponseBoxes') ? 1 : 0);

        // --- Section handling (store sectionDetails on the element) ---
        $selectedSectionId = $this->getData('sectionId');
        $selectedSectionDetails = null;

        if ($selectedSectionId && $selectedSectionId > 0) {
            $reviewFormDao = DAORegistry::getDAO('ReviewFormDAO');
            $reviewForm = $reviewFormDao->getById(
                $this->reviewFormId,
                Application::getContextAssocType(),
                $request->getContext()->getId()
            );

            $reviewFormSections = $reviewForm->getSections();
            foreach ($reviewFormSections as $section) {
                if ((int) $section['id'] === (int) $selectedSectionId) {
                    $selectedSectionDetails = ['id' => $section['id'], 'name' => $section['title']];
                    break;
                }
            }
        }

        if ($selectedSectionDetails) {
            $reviewFormElement->setSectionDetails(
                $selectedSectionDetails['id'],
                $selectedSectionDetails['name']
            );
        } else {
            $reviewFormElement->setSectionDetails(0, 'None');
        }

        // --- Slider-only metadata ---
        $elementType = (int) $this->getData('elementType');

        $allowedTopics = ['', 'quality', 'novelty', 'importance', 'presentation'];

        $primaryTopic = (string) ($this->getData('primaryTopic') ?? '');
        $secondaryTopic = (string) ($this->getData('secondaryTopic') ?? '');

        // Defensive checks in case invalid strings
        if (!in_array($primaryTopic, $allowedTopics, true)) {
            $primaryTopic = '';
        }
        if (!in_array($secondaryTopic, $allowedTopics, true)) {
            $secondaryTopic = '';
        }

        // Normalize weights to float/null and clamp within bounds
        $primaryWeight = $this->getData('primaryWeight');
        $secondaryWeight = $this->getData('secondaryWeight');

        $primaryWeight = is_numeric($primaryWeight) ? (float) $primaryWeight : null;
        $secondaryWeight = is_numeric($secondaryWeight) ? (float) $secondaryWeight : null;

        if ($primaryWeight !== null) {
            $primaryWeight = max(0.0, min(2.0, $primaryWeight));
        }
        if ($secondaryWeight !== null) {
            $secondaryWeight = max(0.0, min(2.0, $secondaryWeight));
        }

        // If no topic is selected, weight should be unset
        if ($primaryTopic === '') {
            $primaryWeight = null;
        }
        if ($secondaryTopic === '') {
            $secondaryWeight = null;
        }

        if ($elementType === SliderReviewFormElement::REVIEW_FORM_ELEMENT_TYPE_SLIDER) {
            $reviewFormElement->setData('primaryTopic', $primaryTopic);
            $reviewFormElement->setData('primaryWeight', $primaryWeight);
            $reviewFormElement->setData('secondaryTopic', $secondaryTopic);
            $reviewFormElement->setData('secondaryWeight', $secondaryWeight);
        } else {
            // Clear values when switching away from the slider element type
            $reviewFormElement->setData('primaryTopic', null);
            $reviewFormElement->setData('primaryWeight', null);
            $reviewFormElement->setData('secondaryTopic', null);
            $reviewFormElement->setData('secondaryWeight', null);
        }

        // Persist changes
        if ($reviewFormElement->getId()) {
            $reviewFormElementDao->updateObject($reviewFormElement);
        } else {
            $this->reviewFormElementId = $reviewFormElementDao->insertObject($reviewFormElement);
            $reviewFormElementDao->resequenceReviewFormElements($this->reviewFormId);
        }

        parent::execute(...$functionArgs);
        return $this->reviewFormElementId;
    }
}
