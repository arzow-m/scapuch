<?php

namespace APP\plugins\generic\sliderItemType\classes\reviewForms;

use PKP\reviewForm\ReviewFormElementDAO;
use APP\plugins\generic\sliderItemType\classes\reviewForms\SliderReviewFormElement;
use DAOResultFactory;
use Illuminate\Support\Facades\DB;
use PKP\db\DAORegistry;
use APP\core\Application;

/**
 * Custom DAO for review form elements that supports:
 * - returning SliderReviewFormElement data objects
 * - prefilling/duplicating elements from a "loaded" review form into a "current" review form
 * - plugin-specific settings (sectionDetails, disableElement, includeResponseBoxes, topic/weights)
 */
class SliderReviewFormElementDAO extends ReviewFormElementDAO
{
    /**
     * Ensure the DAO returns extended ReviewFormElement model.
     */
    public function newDataObject()
    {
        return new SliderReviewFormElement();
    }

    /**
     * Retrieve elements from BOTH a loaded review form and the current review form.
     * This is used by the Prefilled Review Form plugin workflow.
     *
     * @param int $loadedReviewFormId   The ID of the prefilled/loaded review form
     * @param int $currentReviewFormId  The ID of the active/current review form
     * @param ?DBResultRange $rangeInfo Optional pagination info
     *
     * @return DAOResultFactory<ReviewFormElement>
     */
    public function getLoadedandCurrentReviewFormElements($loadedReviewFormId, $currentReviewFormId, $rangeInfo = null)
    {
        $query = DB::table('review_form_elements', 'rfe')
            ->where(function ($subQuery) use ($loadedReviewFormId, $currentReviewFormId) {
                $subQuery->where('rfe.review_form_id', '=', $loadedReviewFormId)
                    ->orWhere('rfe.review_form_id', '=', $currentReviewFormId);
            })
            ->select('rfe.*')
            ->orderBy('rfe.review_form_id')
            ->orderBy('rfe.seq');

        $result = $this->retrieveRange($query, [], $rangeInfo);

        return new DAOResultFactory($result, $this, '_fromRow', [], $query, [], $rangeInfo);
    }

    /**
     * Duplicate all elements from the loaded review form into the current review form.
     * Also conditionally injects Author/Reviewer comment boxes based on settings.
     *
     * @return int[] List of newly created review_form_element_id values
     */
    public function duplicateReviewFormElements($loadedReviewFormId, $currentReviewFormId, $request)
    {
        // Elements from the "loaded" form (source)
        $loadedFormElements = DB::table('review_form_elements')
            ->where('review_form_id', '=', $loadedReviewFormId)
            ->orderBy('seq')
            ->get();

        $newElementIds = [];

        // Start sequencing after the current form's last element
        $nextSequence = DB::table('review_form_elements')
            ->where('review_form_id', '=', $currentReviewFormId)
            ->max('seq') ?? 0;
        $nextSequence++;

        foreach ($loadedFormElements as $sourceElementRow) {
            // Create a new element row in the current form
            $newElement = $this->newDataObject();
            $newElement->setReviewFormId($currentReviewFormId);
            $newElement->setSequence($nextSequence++);
            $newElement->setElementType($sourceElementRow->element_type);
            $newElement->setRequired($sourceElementRow->required);
            $newElement->setIncluded($sourceElementRow->included);

            $newElementId = $this->insertObject($newElement);
            $newElementIds[] = $newElementId;

            // Copy all settings for this element
            $this->duplicateElementSettings($sourceElementRow->review_form_element_id, $newElementId);

            // Track which original element this was copied from
            DB::table('review_form_element_settings')->insert([
                'review_form_element_id' => $newElementId,
                'locale' => '',
                'setting_name' => 'original_element_id',
                'setting_value' => $sourceElementRow->review_form_element_id,
                'setting_type' => 'int',
            ]);

            // Read section info from the original element
            $sectionDetailsSetting = DB::table('review_form_element_settings')
                ->where('review_form_element_id', '=', $sourceElementRow->review_form_element_id)
                ->where('setting_name', '=', 'sectionDetails')
                ->first();

            $sectionId = 0;
            $sectionName = 'None';

            if ($sectionDetailsSetting && !empty($sectionDetailsSetting->setting_value)) {
                $decoded = json_decode($sectionDetailsSetting->setting_value, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $sectionId = isset($decoded['id']) ? (int) $decoded['id'] : 0;
                    $sectionName = $decoded['name'] ?? 'None';
                }
            }

            // If enabled, insert Author/Reviewer response boxes directly after this element
            $includeResponseSetting = DB::table('review_form_element_settings')
                ->where('review_form_element_id', '=', $sourceElementRow->review_form_element_id)
                ->where('setting_name', '=', 'includeResponseBoxes')
                ->value('setting_value');

            if ($includeResponseSetting === '1') {
                $authorBoxId = $this->addAuthorCommentBox(
                    $currentReviewFormId,
                    $sectionId,
                    $nextSequence++,
                    $sectionName
                );

                $this->addReviewerResponseBox(
                    $currentReviewFormId,
                    $sectionId,
                    $nextSequence++,
                    $sectionName
                );

                // Link the author box back to the original element ID
                if ($authorBoxId) {
                    DB::table('review_form_element_settings')->insert([
                        'review_form_element_id' => $authorBoxId,
                        'locale' => '',
                        'setting_name' => 'linked_original_element_id',
                        'setting_value' => $sourceElementRow->review_form_element_id,
                        'setting_type' => 'int',
                    ]);
                }
            }
        }

        // If any "general" (sectionId=0) elements exist, add general comment boxes once
        $hasGeneralElements = $loadedFormElements->contains(function ($elementRow) {
            $sectionDetailsValue = DB::table('review_form_element_settings')
                ->where('review_form_element_id', '=', $elementRow->review_form_element_id)
                ->where('setting_name', '=', 'sectionDetails')
                ->value('setting_value');

            if (!$sectionDetailsValue) {
                return true;
            }

            $decoded = json_decode($sectionDetailsValue, true);
            return json_last_error() === JSON_ERROR_NONE && (int) ($decoded['id'] ?? 0) === 0;
        });

        if ($hasGeneralElements) {
            $this->addAuthorCommentBox($currentReviewFormId, 0, $nextSequence++, 'None');
            $this->addReviewerResponseBox($currentReviewFormId, 0, $nextSequence++, 'None');
        }

        // Add section-wide comment boxes (one pair per section)
        $reviewFormDao = DAORegistry::getDAO('ReviewFormDAO');
        $contextAssocType = Application::getContextAssocType();
        $contextId = $request->getContext()->getId();

        $reviewForm = $reviewFormDao->getById($currentReviewFormId, $contextAssocType, $contextId);
        $sections = $reviewForm->getSections();

        foreach ($sections as $section) {
            $this->addAuthorCommentBox($currentReviewFormId, $section['id'], $nextSequence++, $section['title']);
            $this->addReviewerResponseBox($currentReviewFormId, $section['id'], $nextSequence++, $section['title']);
        }

        return $newElementIds;
    }

    /**
     * Copy all review_form_element_settings rows from one element to another.
     */
    private function duplicateElementSettings($oldElementId, $newElementId)
    {
        $oldSettings = DB::table('review_form_element_settings')
            ->where('review_form_element_id', '=', $oldElementId)
            ->get();

        foreach ($oldSettings as $settingRow) {
            $this->update(
                'INSERT INTO review_form_element_settings
                    (review_form_element_id, locale, setting_name, setting_value, setting_type)
                 VALUES
                    (?, ?, ?, ?, ?)',
                [
                    (int) $newElementId,
                    $settingRow->locale ?? '',
                    $settingRow->setting_name ?? '',
                    $settingRow->setting_value ?? '',
                    $settingRow->setting_type ?? '',
                ]
            );
        }
    }

    /**
     * Insert an "Authors Response" textarea element for the given section.
     * Returns the new element ID (or null if the section has no elements).
     */
    private function addAuthorCommentBox($reviewFormId, $sectionId, $sectionSequence, $sectionName)
    {
        // Find existing element IDs that belong to this section
        $elementIdsInSection = DB::table('review_form_element_settings')
            ->where('setting_name', '=', 'sectionDetails')
            ->where('setting_value', 'LIKE', '%"id":' . $sectionId . '%')
            ->pluck('review_form_element_id')
            ->toArray();

        if (empty($elementIdsInSection)) {
            error_log('No elements found for section: ' . $sectionName);
            return null;
        }

        // Insert the author comment box after the last element in the section
        $lastSequence = DB::table('review_form_elements')
            ->where('review_form_id', '=', $reviewFormId)
            ->whereIn('review_form_element_id', $elementIdsInSection)
            ->max('seq');

        $newSequence = $lastSequence ? $lastSequence + 1 : $sectionSequence + 1;

        $commentElement = $this->newDataObject();
        $commentElement->setReviewFormId($reviewFormId);
        $commentElement->setSequence($newSequence);
        $commentElement->setElementType(3);
        $commentElement->setRequired(1);
        $commentElement->setIncluded(1);

        $commentElementId = $this->insertObject($commentElement);

        // Question label
        $this->update(
            'INSERT INTO review_form_element_settings
                (review_form_element_id, locale, setting_name, setting_value, setting_type)
             VALUES
                (?, ?, ?, ?, ?)',
            [
                (int) $commentElementId,
                'en',
                'question',
                '<p>Authors Response</p>',
                'string'
            ]
        );

        // Disable (read-only) for authors by default
        $this->update(
            'INSERT INTO review_form_element_settings
                (review_form_element_id, locale, setting_name, setting_value, setting_type)
             VALUES
                (?, ?, ?, ?, ?)',
            [
                (int) $commentElementId,
                '',
                'disableElement',
                '1',
                'bool'
            ]
        );

        // Assign to section
        $this->update(
            'INSERT INTO review_form_element_settings
                (review_form_element_id, locale, setting_name, setting_value, setting_type)
             VALUES
                (?, ?, ?, ?, ?)',
            [
                (int) $commentElementId,
                '',
                'sectionDetails',
                json_encode(['id' => $sectionId, 'name' => $sectionName]),
                'object'
            ]
        );

        return $commentElementId;
    }

    /**
     * Insert a "Reviewers Final Comment" box immediately after the last author comment box in the section.
     */
    private function addReviewerResponseBox($reviewFormId, $sectionId, $sectionSequence, $sectionName)
    {
        // Find the last "Authors Response" box in this section
        $lastAuthorBoxRow = DB::table('review_form_elements')
            ->join(
                'review_form_element_settings',
                'review_form_elements.review_form_element_id',
                '=',
                'review_form_element_settings.review_form_element_id'
            )
            ->where('review_form_elements.review_form_id', '=', $reviewFormId)
            ->where('review_form_element_settings.setting_name', '=', 'question')
            ->where('review_form_element_settings.setting_value', '=', '<p>Authors Response</p>')
            ->whereExists(function ($query) use ($sectionId) {
                $query->select(DB::raw(1))
                    ->from('review_form_element_settings as s')
                    ->whereRaw('s.review_form_element_id = review_form_elements.review_form_element_id')
                    ->where('s.setting_name', '=', 'sectionDetails')
                    ->where('s.setting_value', 'LIKE', '%"id":' . $sectionId . '%');
            })
            ->orderBy('review_form_elements.seq', 'desc')
            ->first();

        if (!$lastAuthorBoxRow) {
            return null;
        }

        $newSequence = $lastAuthorBoxRow->seq + 1;

        $responseElement = $this->newDataObject();
        $responseElement->setReviewFormId($reviewFormId);
        $responseElement->setSequence($newSequence);
        $responseElement->setElementType(3);
        $responseElement->setRequired(1);
        $responseElement->setIncluded(1);

        $responseElementId = $this->insertObject($responseElement);

        // Question label
        $this->update(
            'INSERT INTO review_form_element_settings
                (review_form_element_id, locale, setting_name, setting_value, setting_type)
             VALUES
                (?, ?, ?, ?, ?)',
            [
                (int) $responseElementId,
                'en',
                'question',
                '<p>Reviewers Final Comment</p>',
                'string'
            ]
        );

        // Editable by reviewer by default
        $this->update(
            'INSERT INTO review_form_element_settings
                (review_form_element_id, locale, setting_name, setting_value, setting_type)
             VALUES
                (?, ?, ?, ?, ?)',
            [
                (int) $responseElementId,
                '',
                'disableElement',
                '0',
                'bool'
            ]
        );

        // Assign to section
        $this->update(
            'INSERT INTO review_form_element_settings
                (review_form_element_id, locale, setting_name, setting_value, setting_type)
             VALUES
                (?, ?, ?, ?, ?)',
            [
                (int) $responseElementId,
                '',
                'sectionDetails',
                json_encode(['id' => $sectionId, 'name' => $sectionName]),
                'object'
            ]
        );

        return $responseElementId;
    }

    /**
     * Tell OJS which additional setting keys should be loaded/saved for elements.
     * This ensures the plugin's extra fields persist correctly.
     */
    public function getAdditionalFieldNames()
    {
        $fields = parent::getAdditionalFieldNames();

        // Section + response-box behavior
        $fields[] = 'sectionDetails';
        $fields[] = 'disableElement';
        $fields[] = 'includeResponseBoxes';

        // Slider metadata
        $fields[] = 'primaryTopic';
        $fields[] = 'primaryWeight';
        $fields[] = 'secondaryTopic';
        $fields[] = 'secondaryWeight';

        return $fields;
    }
}
