<?php

namespace APP\plugins\generic\sliderItemType\classes\reviewForms;

use PKP\reviewForm\ReviewFormElement;

class SliderReviewFormElement extends ReviewFormElement
{
    /** Custom element type ID used by this plugin (must match the dropdown key). */
    public const REVIEW_FORM_ELEMENT_TYPE_SLIDER = 7;

    /** Allowed topic values used by the slider metadata fields. */
    public const TOPIC_QUALITY = 'quality';
    public const TOPIC_NOVELTY = 'novelty';
    public const TOPIC_IMPORTANCE = 'importance';
    public const TOPIC_PRESENTATION = 'presentation';

    /**
     * Adds the slider option to the existing review form element type dropdown.
     *
     * @return array<string|int, string>
     */
    public function getReviewFormElementTypeOptions()
    {
        return [
            '' => 'manager.reviewFormElements.chooseType',
            self::REVIEW_FORM_ELEMENT_TYPE_SMALL_TEXT_FIELD => 'manager.reviewFormElements.smalltextfield',
            self::REVIEW_FORM_ELEMENT_TYPE_TEXT_FIELD => 'manager.reviewFormElements.textfield',
            self::REVIEW_FORM_ELEMENT_TYPE_TEXTAREA => 'manager.reviewFormElements.textarea',
            self::REVIEW_FORM_ELEMENT_TYPE_CHECKBOXES => 'manager.reviewFormElements.checkboxes',
            self::REVIEW_FORM_ELEMENT_TYPE_RADIO_BUTTONS => 'manager.reviewFormElements.radiobuttons',
            self::REVIEW_FORM_ELEMENT_TYPE_DROP_DOWN_BOX => 'manager.reviewFormElements.dropdownbox',
            self::REVIEW_FORM_ELEMENT_TYPE_SLIDER => 'manager.reviewFormElements.slider',
        ];
    }

    /**
     * Specifies which element types support multiple responses.
     *
     * @return int[]
     */
    public function getMultipleResponsesElementTypes()
    {
        return [
            self::REVIEW_FORM_ELEMENT_TYPE_CHECKBOXES,
            self::REVIEW_FORM_ELEMENT_TYPE_RADIO_BUTTONS,
            self::REVIEW_FORM_ELEMENT_TYPE_DROP_DOWN_BOX,
            self::REVIEW_FORM_ELEMENT_TYPE_SLIDER,
        ];
    }

    /**
     * Get the section details as stored on the element.
     * Expected structure: ['id' => int, 'name' => string]
     */
    public function getSectionDetails()
    {
        return $this->getData('sectionDetails');
    }

    /**
     * Store section details on the element.
     *
     * @param int    $sectionId
     * @param string $sectionName
     */
    public function setSectionDetails($sectionId, $sectionName)
    {
        $this->setData('sectionDetails', ['id' => $sectionId, 'name' => $sectionName]);
    }

    /**
     * Convenience getter for section ID.
     */
    public function getSectionId()
    {
        $sectionDetails = $this->getSectionDetails();
        return $sectionDetails['id'] ?? null;
    }

    /**
     * Convenience getter for section name.
     */
    public function getSectionName()
    {
        $sectionDetails = $this->getSectionDetails();
        return $sectionDetails['name'] ?? null;
    }

    /**
     * Whether this element should be disabled for the reviewer.
     */
    public function getDisableElement()
    {
        return (bool) $this->getData('disableElement');
    }

    /**
     * Set whether this element should be disabled for the reviewer.
     */
    public function setDisableElement($disable)
    {
        $this->setData('disableElement', (bool) $disable);
    }

    /**
     * Whether to render Author Response / Reviewer Comment boxes under this item.
     */
    public function getIncludeResponseBoxes()
    {
        return (bool) $this->getData('includeResponseBoxes');
    }

    /**
     * Set whether to render Author Response / Reviewer Comment boxes under this item.
     */
    public function setIncludeResponseBoxes($include)
    {
        $this->setData('includeResponseBoxes', (bool) $include);
    }

    /**
     * Slider metadata: primary topic (one of the TOPIC_* constants).
     */
    public function getPrimaryTopic(): string
    {
        return (string) ($this->getData('primaryTopic') ?? '');
    }

    public function setPrimaryTopic(string $topic): void
    {
        $this->setData('primaryTopic', $topic);
    }

    /**
     * Slider metadata: primary weight (nullable float).
     */
    public function getPrimaryWeight(): ?float
    {
        $weightValue = $this->getData('primaryWeight');
        return ($weightValue === null || $weightValue === '') ? null : (float) $weightValue;
    }

    public function setPrimaryWeight(?float $weight): void
    {
        $this->setData('primaryWeight', $weight);
    }

    /**
     * Slider metadata: secondary topic (one of the TOPIC_* constants).
     */
    public function getSecondaryTopic(): string
    {
        return (string) ($this->getData('secondaryTopic') ?? '');
    }

    public function setSecondaryTopic(string $topic): void
    {
        $this->setData('secondaryTopic', $topic);
    }

    /**
     * Slider metadata: secondary weight (nullable float).
     */
    public function getSecondaryWeight(): ?float
    {
        $weightValue = $this->getData('secondaryWeight');
        return ($weightValue === null || $weightValue === '') ? null : (float) $weightValue;
    }

    public function setSecondaryWeight(?float $weight): void
    {
        $this->setData('secondaryWeight', $weight);
    }
}