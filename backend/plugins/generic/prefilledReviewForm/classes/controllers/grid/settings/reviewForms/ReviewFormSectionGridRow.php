<?php

namespace APP\plugins\generic\prefilledReviewForm\classes\controllers\grid\settings\reviewForms;

use PKP\controllers\grid\GridRow;
use PKP\linkAction\LinkAction;
use PKP\linkAction\request\RemoteActionConfirmationModal;

class ReviewFormSectionGridRow extends GridRow
{
    /**
     * Initialize the row
     *
     * @param mixed $request
     * @param null|mixed $template
     */
    public function initialize($request, $template = null)
    {
        parent::initialize($request, $template);

        $section = $this->getData(); 
        $rowId = $this->getId(); 
        $reviewFormId = $request->getUserVar('reviewFormId'); 

        $router = $request->getRouter();
        if (!empty($rowId) && is_numeric($rowId)) {
            // Add 'delete' grid row action
            $this->addAction(
                new LinkAction(
                    'delete',
                    new RemoteActionConfirmationModal(
                        $request->getSession(),    
                        __('common.confirmDelete'), 
                        null,                     
                        $router->url(
                            $request,
                            null,
                            null,
                            'deleteSection',          
                            null,
                            ['rowId' => $rowId, 'reviewFormId' => $reviewFormId] 
                        )
                    ),
                    __('grid.action.delete'), 
                    'delete'
                )
            );
        }
    }
}