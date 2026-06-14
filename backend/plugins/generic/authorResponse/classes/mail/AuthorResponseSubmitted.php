<?php
namespace APP\plugins\generic\authorResponse\classes\mail;

use APP\submission\Submission;
use PKP\context\Context;
use PKP\mail\Mailable;
use PKP\mail\traits\Configurable;
use PKP\mail\traits\Recipient;
use PKP\mail\traits\Sender;
use PKP\security\Role;

class AuthorResponseSubmitted extends Mailable
{
    use Configurable;
    use Recipient;
    use Sender;

    protected static ?string $name = 'plugins.generic.authorResponse.email.name';
    protected static ?string $description = 'plugins.generic.authorResponse.email.description';
    protected static ?string $emailTemplateKey = 'AUTHOR_RESPONSE_SUBMITTED';
    protected static bool $supportsTemplates = true;

    protected static array $groupIds   = [self::GROUP_REVIEW];
    protected static array $fromRoleIds = [Role::ROLE_ID_AUTHOR, Role::ROLE_ID_MANAGER, Role::ROLE_ID_SUB_EDITOR];
    protected static array $toRoleIds   = [Role::ROLE_ID_MANAGER, Role::ROLE_ID_SUB_EDITOR];

    public const REVIEW_ROUND_NUMBER = 'reviewRoundNumber';
    public const SUBMISSION_URL      = 'submissionUrl';
    public const RESPONSES_HTML      = 'responsesHtml';

    private Context $context;
    private Submission $submission;
    private ?int $roundNumber;

    public function __construct(Context $context, Submission $submission, ?int $roundNumber = null)
    {
        $this->context     = $context;
        $this->submission  = $submission;
        $this->roundNumber = $roundNumber;

        parent::__construct([$context, $submission]);
    }

    public static function getDataDescriptions(): array
    {
        $vars = parent::getDataDescriptions();
        $vars[self::REVIEW_ROUND_NUMBER] = __('plugins.generic.authorResponse.email.var.reviewRoundNumber');
        $vars[self::SUBMISSION_URL]      = __('plugins.generic.authorResponse.email.var.submissionUrl');
        $vars[self::RESPONSES_HTML]      = __('plugins.generic.authorResponse.email.var.responsesHtml');
        return $vars;
    }

    public function setData(?string $locale = null): void
    {
        parent::setData($locale);

        $this->viewData[self::REVIEW_ROUND_NUMBER] = $this->roundNumber !== null ? (string) $this->roundNumber : '';
        $this->viewData[self::SUBMISSION_URL]      = $this->viewData[self::SUBMISSION_URL] ?? '';
        $this->viewData[self::RESPONSES_HTML]      = $this->viewData[self::RESPONSES_HTML] ?? ''; 

        // Subject
        $this->subject(__('plugins.generic.authorResponse.email.subject', [
            'submissionId' => $this->submission->getId(),
        ]));

        // HTML body 
        $this->body(__('plugins.generic.authorResponse.email.body', [
            'submissionTitle'   => $this->submission->getLocalizedTitle(),
            'reviewRoundNumber' => $this->roundNumber ?? '',
            'submissionUrl'     => $this->viewData[self::SUBMISSION_URL],
            'responsesHtml'     => $this->viewData[self::RESPONSES_HTML],
        ]));
    }
}
