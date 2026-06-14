<?php

namespace APP\plugins\generic\sliderItemType\classes\form;

use PKP\form\FormBuilderVocabulary;

/**
 * Custom FormBuilderVocabulary that extends the default FBV
 * to support a custom "range" (slider) input type.
 */
class CustomFormBuilderVocabulary extends FormBuilderVocabulary
{
    /**
     * Override the main FBV element renderer to inject support for type="range".
     *
     * @param array  $params  Parameters passed from the template
     * @param object $smarty  Smarty instance
     * @param mixed  $content Optional content
     */
    public function smartyFBVElement($params, $smarty, $content = null)
    {
        if (!isset($params['type'])) {
            throw new \Exception('FBV: Element type not set');
        }

        if (!isset($params['id'])) {
            throw new \Exception('FBV: Element ID not set');
        }

        // Assign common FBV wrapper variables
        $smarty->assign([
            'FBV_id'            => $params['id'],
            'FBV_class'         => $params['class'] ?? null,
            'FBV_required'      => $params['required'] ?? false,
            'FBV_layoutInfo'    => $this->_getLayoutInfo($params),
            'FBV_label'         => $params['label'] ?? null,
            'FBV_for'           => $params['for'] ?? null,
            'FBV_tabIndex'      => $params['tabIndex'] ?? null,
            'FBV_translate'     => $params['translate'] ?? true,
            'FBV_keepLabelHtml' => $params['keepLabelHtml'] ?? false,
        ]);

        // Prevent duplicate assignment of class
        unset($params['class']);

        // Apply client-side validation rules
        $params = $this->_addClientSideValidation($params);
        $smarty->assign('FBV_validation', $params['validation'] ?? null);

        // Render the correct input type
        switch (strtolower_codesafe($params['type'])) {

            case 'autocomplete':
                $content = $this->_smartyFBVAutocompleteInput($params, $smarty);
                break;

            case 'button':
            case 'submit':
                $content = $this->_smartyFBVButton($params, $smarty);
                break;

            case 'checkbox':
                $content = $this->_smartyFBVCheckbox($params, $smarty);
                unset($params['label']);
                break;

            case 'range': // Custom slider support
                $content = $this->renderRangeInput($params, $smarty);
                break;

            case 'checkboxgroup':
                $content = $this->_smartyFBVCheckboxGroup($params, $smarty);
                unset($params['label']);
                break;

            case 'file':
                $content = $this->_smartyFBVFileInput($params, $smarty);
                break;

            case 'hidden':
                $content = $this->_smartyFBVHiddenInput($params, $smarty);
                break;

            case 'keyword':
                $content = $this->_smartyFBVKeywordInput($params, $smarty);
                break;

            case 'interests':
                $content = $this->_smartyFBVInterestsInput($params, $smarty);
                break;

            case 'radio':
                $content = $this->_smartyFBVRadioButton($params, $smarty);
                unset($params['label']);
                break;

            case 'email':
            case 'search':
            case 'tel':
            case 'text':
            case 'url':
                $content = $this->_smartyFBVTextInput($params, $smarty);
                break;

            case 'select':
                $content = $this->_smartyFBVSelect($params, $smarty);
                break;

            case 'textarea':
                $content = $this->_smartyFBVTextArea($params, $smarty);
                break;

            default:
                assert(false);
        }

        unset($params['type']);

        return $content;
    }

    /**
     * Render a custom range (slider) input element.
     *
     * @param array  $params  Input parameters from FBV
     * @param object $smarty  Smarty instance
     */
    public function renderRangeInput($params, $smarty)
    {
        // Ensure input has a name (fallback to id)
        $params['name'] = $params['name'] ?? $params['id'];

        // Assign range-specific template variables
        $smarty->assign([
            'FBV_id'    => $params['id'],
            'FBV_min'   => $params['min'] ?? 0,
            'FBV_max'   => $params['max'] ?? 10,
            'FBV_value' => $params['value'] ?? 5,
            'FBV_class' => $params['class'] ?? null,
            'FBV_step'  => $params['step'] ?? 1,
        ]);

        // Render custom slider template
        return $smarty->fetch('form/rangeInput.tpl');
    }
}
