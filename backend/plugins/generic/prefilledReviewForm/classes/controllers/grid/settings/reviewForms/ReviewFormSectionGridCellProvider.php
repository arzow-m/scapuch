<?php

namespace APP\plugins\generic\prefilledReviewForm\classes\controllers\grid\settings\reviewForms;

use PKP\controllers\grid\GridCellProvider;
use PKP\controllers\grid\GridColumn;

class ReviewFormSectionGridCellProvider extends GridCellProvider
{
    /**
     * Extracts variables for a given column from a data element
     * so that they may be assigned to the template before rendering.
     *
     * @param \PKP\controllers\grid\GridRow $row
     * @param GridColumn $column
     *
     * @return array
     */
    public function getTemplateVarsFromRowColumn($row, $column)
    {
        $section = $row->getData();
        $columnId = $column->getId();

        // Ensure that the section and column data exist
        assert(is_array($section) && !empty($columnId));

        switch ($columnId) {
            case 'section_title':
                // Provide template variable for the "section_title" column
                return ['label' => $section['title']];

            default:
                // Unknown column id
                assert(false);
                break;
        }
    }
}
