{**
 * Form to create a review form section.
 *}
<script>
	$(function() {
		$('#reviewFormSectionForm').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');
	});
</script>

<form class="pkp_form" id="reviewFormSectionForm" method="post" action="{url router=\PKP\core\PKPApplication::ROUTE_COMPONENT component="grid.settings.reviewForms.ReviewFormSectionsGridHandler" op="addSection"}">
	{csrf}
	{fbvElement id="reviewFormId" type="hidden" name="reviewFormId" value=$reviewFormId}

	{fbvFormArea id="reviewFormSectionForm"}

		<!-- Title -->
		{fbvFormSection title="common.title" required=true for="title"}
			{fbvElement type="text" id="title" value=$title required=true}
		{/fbvFormSection}

        <!-- Required field text -->
		<p><span class="formRequired">{translate key="common.requiredField"}</span></p>

		<!-- Submit button -->
		{fbvFormButtons id="reviewFormSectionFormSubmit" submitText="common.save"}
	{/fbvFormArea}
</form>
