<?php

namespace APP\plugins\generic\authorResponse;

use APP\plugins\generic\authorResponse\classes\AuthorFormResponseDAO;
use APP\plugins\generic\authorResponse\classes\mail\AuthorResponseSubmitted;
use APP\plugins\generic\authorResponse\migration\InstallAuthorFormResponsesTable;
use APP\plugins\generic\authorResponse\RequestAuthorResponse;
use PKP\db\DAORegistry;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;
use PKP\submission\reviewRound\ReviewRoundDAO;

class AuthorResponsePlugin extends GenericPlugin
{
    /** Custom notification ID used by this plugin. */
    public const NOTIF_AUTHOR_RESPONSE_SUBMITTED = 901001;

    public function getInstallMigration()
    {
        return new InstallAuthorFormResponsesTable();
    }

    /**
     * Register the plugin
     */
    public function register($category, $path, $mainContextId = null)
    {
        $isRegistered = parent::register($category, $path, $mainContextId);
        if (!$isRegistered) {
            return false;
        }

        if (!$this->getEnabled()) {
            return true;
        }

        // 1) Add custom editor decision type (Request Author Response).
        Hook::add('Decision::types', [$this, 'addAuthorResponseDecisionType']);

        // 2) Conditionally show the decision in the workflow UI (external review stage only).
        Hook::add('Workflow::Decisions', [$this, 'addAuthorResponseDecisionToWorkflow']);

        // 3) Allow overriding plugin templates (if you ship template overrides).
        Hook::add('TemplateResource::getFilename', [$this, '_overridePluginTemplates']);

        // 4) Adjust reviewer recommendation dropdown options depending on review round.
        Hook::add('TemplateManager::fetch', [$this, 'filterReviewerRecommendationOptions']);

        // 5) Register DAO used to store/retrieve author responses.
        DAORegistry::registerDAO('AuthorFormResponseDAO', new AuthorFormResponseDAO());

        // 6) Register email templates
        Hook::add('Email::templates', function (string $hookName, array $args) {
            $emailTemplates =& $args[0];
            $emailTemplates = array_merge($emailTemplates, AuthorResponseSubmitted::getEmailTemplates());
            return false;
        });

        return true;
    }

    /**
     * Registers the custom decision type so it exists in OJS.
     */
    public function addAuthorResponseDecisionType($hookName, $args)
    {
        $decisionTypes =& $args[0];
        $decisionTypes->push(new RequestAuthorResponse());
        return false;
    }

    /**
     * Adds the custom decision button into the workflow decision list.
     *
     * Current behavior:
     * - Only in External Review stage
     * - Only when submission has Review Round 1 in a specific status (status == 9)
     */
    public function addAuthorResponseDecisionToWorkflow($hookName, $args)
    {
        $workflowDecisionTypes =& $args[0]; 
        $stageId = $args[1];

        // Only show this decision in the External Review workflow stage.
        if ($stageId !== WORKFLOW_STAGE_ID_EXTERNAL_REVIEW) {
            return false;
        }

        $request = \Application::get()->getRequest();
        $submissionId = (int) $request->getUserVar('submissionId');
        if (!$submissionId) {
            error_log('AuthorResponsePlugin: Missing submissionId in request.');
            return false;
        }

        $reviewRoundDao = DAORegistry::getDAO('ReviewRoundDAO');

        $reviewRoundResult = $reviewRoundDao->getBySubmissionId(
            $submissionId,
            $stageId = null,
            $round = "1"
        );

        $firstRecord = $reviewRoundResult?->records?->first();
        if (!$firstRecord) {
            return false;
        }

        $reviewRoundStatus = (int) $firstRecord->status;

        // status == 9 is the gate you currently use to show the decision.
        if ($reviewRoundStatus === 9) {
            array_unshift($workflowDecisionTypes, new RequestAuthorResponse());
        }

        return false;
    }

    /**
     * Filters the reviewer recommendation dropdown options on step3.tpl based on review round.
     */
    public function filterReviewerRecommendationOptions($hookName, $args)
    {
        $templateMgr = $args[0];
        $templateName = $args[1];

        // Only modify the reviewer recommendation page.
        if ($templateName !== 'reviewer/review/step3.tpl') {
            return false;
        }

        $allRecommendationOptions = $templateMgr->getTemplateVars('reviewerRecommendationOptions');
        $reviewAssignment = $templateMgr->getTemplateVars('reviewAssignment');

        if (!$reviewAssignment) {
            error_log('AuthorResponsePlugin: reviewAssignment not available in template vars.');
            return false;
        }

        $reviewRoundNumber = (int) $reviewAssignment->getRound(); // 1, 2, ...

        // Always include default + Accept Submission.
        $filteredRecommendationOptions = [];
        $filteredRecommendationOptions[''] = $allRecommendationOptions[''] ?? 'common.chooseOne';
        $filteredRecommendationOptions[1]  = $allRecommendationOptions[1] ?? null; // Accept Submission

        // Round 1: add Resubmit, Decline, See Comments.
        if ($reviewRoundNumber === 1) {
            $filteredRecommendationOptions[3] = $allRecommendationOptions[3] ?? null; // Resubmit for Review
            $filteredRecommendationOptions[5] = $allRecommendationOptions[5] ?? null; // Decline Submission
            $filteredRecommendationOptions[6] = $allRecommendationOptions[6] ?? null; // See Comments
        }

        // Round 2: keep Accept and See Comments.
        if ($reviewRoundNumber === 2) {
            $filteredRecommendationOptions[6] = $allRecommendationOptions[6] ?? null; // See Comments
        }

        // Remove any nulls
        $filteredRecommendationOptions = array_filter(
            $filteredRecommendationOptions,
            fn($v) => $v !== null
        );

        $templateMgr->assign('reviewerRecommendationOptions', $filteredRecommendationOptions);

        return false;
    }

    /**
     * Plugin display name.
     */
    public function getDisplayName()
    {
        return __('plugins.generic.authorResponse.displayName');
    }

    /**
     * Plugin description.
     */
    public function getDescription()
    {
        return __('plugins.generic.authorResponse.description');
    }
}
