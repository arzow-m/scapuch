{**
 * templates/controllers/grid/users/reviewer/authorResponseForm.tpl
 *
 * Author response form allowing authors to comment on reviewer feedback.
 * This version supports a read-only "viewOnly" mode for editors.
 *}

{if not $viewOnly}
<script>
    $(function () {
        $('#authorResponseForm').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
    });
</script>
{else}
<script>
    $(function () {
        // Make everything read-only but keep hidden fields intact
        $('#authorResponseForm :input:not([type=hidden])').prop('disabled', true);
    });
</script>
{/if}

<form class="pkp_form"
      id="authorResponseForm"
      method="post"
      action="{if $viewOnly}#{else}{url router=PKPApplication::ROUTE_COMPONENT component="grid.reviewerResponses.ReviewerResponseGridHandler" op="saveAuthorResponse" submissionId=$submissionId reviewAssignmentId=$reviewAssignment->getId() stageId=$reviewAssignment->getStageId() reviewRoundId=$reviewAssignment->getReviewRoundId() escape=false}{/if}">
    {csrf}

    {* Hidden fields for context *}
    <input type="hidden" name="reviewAssignmentId" value="{$reviewAssignment->getId()}">
    <input type="hidden" name="submissionId" value="{$submissionId}">
    <input type="hidden" name="reviewRoundId" value="{$reviewAssignment->getReviewRoundId()}">
    <input type="hidden" name="stageId" value="{$reviewAssignment->getStageId()}">
    <input type="hidden" name="reviewFormId" value="{$reviewAssignment->getReviewFormId()}">

    {fbvFormSection}
        <div id="reviewAssignment-{$reviewAssignment->getId()|escape}">
            <h2>{translate key="plugins.generic.authorResponse.column.reviewerName"}: {$reviewName|escape}</h2>

            {if $reviewAssignment->getDateCompleted()}
                {fbvFormSection}
                    <div class="pkp_controllers_informationCenter_itemLastEvent">
                        {translate key="common.completed.date" dateCompleted=$reviewAssignment->getDateCompleted()|date_format:$datetimeFormatShort}
                    </div>
                {/fbvFormSection}

                {* Load reviewer responses and (optionally) allow authors to comment *}
                {if $reviewAssignment->getReviewFormId()}
                    {include file="reviewer/review/reviewFormResponse.tpl"
                        isAuthor=true
                        existingResponses=$existingResponses
                        disabled=$disabled
                    }
                {elseif $comments->getCount()}
                    <h3>{translate key="editor.review.reviewerComments"}</h3>
                    {iterate from=comments item=comment}
                        <h4>{translate key="submission.comments.canShareWithAuthor"}</h4>
                        {include file="controllers/revealMore.tpl" content=$comment->getComments()|strip_unsafe_html}
                    {/iterate}
                {/if}
            {/if}
        </div>
    {/fbvFormSection}

    <div class="pkp_notification" id="noFilesWarning" style="display:none;">
        {include file="controllers/notification/inPlaceNotificationContent.tpl"
            notificationId=noFilesWarningContent
            notificationStyleClass=notifyWarning
            notificationTitle="editor.review.noReviewFilesUploaded"|translate
            notificationContents="editor.review.noReviewFilesUploaded.details"|translate
        }
    </div>

    {fbvFormArea id="authorReviewResponse"}
        {fbvFormSection title="reviewer.submission.reviewerFiles"}
            {capture assign="reviewAttachmentsGridUrl"}{url
                router=PKPApplication::ROUTE_COMPONENT
                component="grid.files.attachment.AuthorOpenReviewAttachmentsGridHandler"
                op="fetchGrid"
                submissionId=$submissionId
                reviewId=$reviewAssignment->getId()
                stageId=$reviewAssignment->getStageId()
                reviewRoundId=$reviewAssignment->getReviewRoundId()
                escape=false
            }{/capture}
            {load_url_in_div id="readReviewAttachmentsGridContainer" url=$reviewAttachmentsGridUrl}
        {/fbvFormSection}
    {/fbvFormArea}

    {* Form Buttons *}
    {if not $hideSubmit and not $viewOnly}
        {fbvFormButtons id="closeButton" hideCancel=false submitText="reviewer.submission.save"}
    {/if}

</form>
