<?php
/**
 *
 * @class RequestAuthorResponse
 *
 * @brief A decision to request an author response for a submission.
 */

namespace APP\plugins\generic\authorResponse;

use APP\decision\Decision;
use APP\submission\Submission;
use Illuminate\Validation\Validator;
use PKP\context\Context;
use PKP\decision\DecisionType;
use PKP\decision\Steps;
use PKP\decision\steps\Email;
use PKP\decision\types\traits\InExternalReviewRound;
use PKP\decision\types\traits\NotifyAuthors;
use APP\plugins\generic\authorResponse\mail\mailables\DecisionRequestAuthorResponseNotifyAuthor;
use PKP\security\Role;
use PKP\submission\reviewRound\ReviewRound;
use PKP\user\User;

/**
 * Decision type used by the Author Response plugin.
 */
class RequestAuthorResponse extends DecisionType
{
    // Only available during External Review.
    use InExternalReviewRound;

    // Enables "Notify Authors" action + validation/email helpers.
    use NotifyAuthors;

    /**
     * The decision constant saved on the Decision record.
     */
    public function getDecision(): int
    {
        return Decision::PENDING_AUTHOR_RESPONSE;
    }

    /**
     * This decision does not move the submission to a new stage.
     */
    public function getNewStageId(Submission $submission, ?int $reviewRoundId): ?int
    {
        return null;
    }

    /**
     * This decision does not change the submission status.
     */
    public function getNewStatus(): ?int
    {
        return null;
    }

    /**
     * Mark the review round as waiting for the author's response.
     */
    public function getNewReviewRoundStatus(): ?int
    {
        return ReviewRound::REVIEW_ROUND_STATUS_AWAITING_AUTHOR_RESPONSE;
    }

    public function getLabel(?string $locale = null): string
    {
        return __('plugins.generic.authorResponse.label', [], $locale);
    }

    public function getDescription(?string $locale = null): string
    {
        return __('plugins.generic.authorResponse.description', [], $locale);
    }

    public function getLog(): string
    {
        return __('plugins.generic.authorResponse.log');
    }

    public function getCompletedLabel(): string
    {
        return __('plugins.generic.authorResponse.completedLabel');
    }

    public function getCompletedMessage(Submission $submission): string
    {
        $submissionTitleHtml = $submission?->getCurrentPublication()?->getLocalizedFullTitle(null, 'html') ?? '';
        return __('plugins.generic.authorResponse.completedMessage', ['title' => $submissionTitleHtml]);
    }

    /**
     * Validates decision payload, including any configured actions.
     */
    public function validate(
        array $props,
        Submission $submission,
        Context $context,
        Validator $validator,
        ?int $reviewRoundId = null
    ) {
        if (!$reviewRoundId) {
            return;
        }

        parent::validate($props, $submission, $context, $validator, $reviewRoundId);

        $actions = $props['actions'] ?? null;
        if (!$actions) {
            return;
        }

        foreach ((array) $actions as $actionIndex => $actionData) {
            $actionErrorKey = 'actions.' . $actionIndex;

            if (($actionData['id'] ?? null) === $this->ACTION_NOTIFY_AUTHORS) {
                $this->validateNotifyAuthorsAction(
                    $actionData,
                    $actionErrorKey,
                    $validator,
                    $submission
                );
            }
        }
    }

    /**
     * Runs side effects after the decision is recorded (eg: emailing authors).
     */
    public function runAdditionalActions(
        Decision $decision,
        Submission $submission,
        User $editor,
        Context $context,
        array $actions
    ) {
        parent::runAdditionalActions($decision, $submission, $editor, $context, $actions);

        foreach ($actions as $actionData) {
            if (($actionData['id'] ?? null) !== $this->ACTION_NOTIFY_AUTHORS) {
                continue;
            }

            $reviewRoundId = (int) $decision->getData('reviewRoundId');

            $completedReviewAssignments = $this->getReviewAssignments(
                $submission->getId(),
                $reviewRoundId,
                self::REVIEW_ASSIGNMENT_COMPLETED
            );

            $emailData = $this->getEmailDataFromAction($actionData);

            $this->sendAuthorEmail(
                new DecisionRequestAuthorResponseNotifyAuthor(
                    $context,
                    $submission,
                    $decision,
                    $completedReviewAssignments
                ),
                $emailData,
                $editor,
                $submission,
                $context
            );
        }
    }

    /**
     * Builds the decision modal steps (Notify Authors email step).
     */
    public function getSteps(
        Submission $submission,
        Context $context,
        User $editor,
        ?ReviewRound $reviewRound
    ): Steps {
        $steps = new Steps($this, $submission, $context, $reviewRound);

        // Used only for email preview before the real decision is saved.
        $previewDecision = $this->getFakeDecision($submission, $editor, $reviewRound);

        $completedReviewAssignments = $this->getReviewAssignments(
            $submission->getId(),
            $reviewRound->getId(),
            self::REVIEW_ASSIGNMENT_COMPLETED
        );

        $authorParticipants = $steps->getStageParticipants(Role::ROLE_ID_AUTHOR);
        if (count($authorParticipants)) {
            $mailable = new DecisionRequestAuthorResponseNotifyAuthor(
                $context,
                $submission,
                $previewDecision,
                $completedReviewAssignments
            );

            $steps->addStep(new Email(
                $this->ACTION_NOTIFY_AUTHORS,
                __('editor.submission.decision.notifyAuthors'),
                __('editor.submission.decision.requestAuthorResponse.notifyAuthorsDescription'),
                $authorParticipants,
                $mailable
                    ->sender($editor)
                    ->recipients($authorParticipants),
                $context->getSupportedFormLocales()
            ));
        }

        return $steps;
    }
}
