{**
 * Form to create/modify a review form element.
 *}
<script>
	$(function() {
		// Attach the form handler.
		$('#reviewFormElementForm').pkpHandler('$.pkp.controllers.form.AjaxFormHandler');

		// Slider topic/weight UI init
		function isSliderSelected() {
			return String($('#elementType').val()) === '7';
		}

		function clampWeight(val) {
			if (val === '' || val === null || typeof val === 'undefined') return '';
			var n = parseFloat(val);
			if (isNaN(n)) return '';
			if (n < 0) n = 0;
			if (n > 2) n = 2;
			return String(Math.round(n * 100) / 100);
		}

		function updateWeightVisibility() {
			var primaryTopic = String($('#primaryTopic').val() || '');
			var secondaryTopic = String($('#secondaryTopic').val() || '');

			// Primary topic is required; keep primary weight visible always (when block is shown).
			// But if somehow primaryTopic is blank, clear primaryWeight to avoid stale values.
			if (!primaryTopic) {
				$('#primaryWeight').val('');
			}

			// Secondary is optional: if no secondary topic selected, clear secondary weight.
			if (!secondaryTopic) {
				$('#secondaryWeight').val('');
			}
		}

		function updateSliderFieldsVisibility() {
			if (isSliderSelected()) {
				$('#sliderWeightsBlock').show();
				updateWeightVisibility();
			} else {
				// Hide + clear everything if not slider
				$('#sliderWeightsBlock').hide();
				$('#primaryTopic').val('');
				$('#secondaryTopic').val('');
				$('#primaryWeight').val('');
				$('#secondaryWeight').val('');
			}
		}

		$('#elementType').on('change', function() {
			updateSliderFieldsVisibility();
		});

		$('#primaryTopic, #secondaryTopic').on('change', function() {
			updateWeightVisibility();
		});

		$('#primaryWeight, #secondaryWeight').on('blur', function() {
			$(this).val(clampWeight($(this).val()));
		});

		// initial render
		updateSliderFieldsVisibility();
	});
</script>

<script type="text/javascript">
function togglePossibleResponses(newValue, multipleResponsesElementTypesString) {
	if (multipleResponsesElementTypesString.indexOf(';'+newValue+';') != -1) {
		document.getElementById('reviewFormElementForm').addResponse.disabled=false;
	} else {
		if (document.getElementById('reviewFormElementForm').addResponse.disabled == false) {
			alert({translate|json_encode key="manager.reviewFormElement.changeType"});
		}
		document.getElementById('reviewFormElementForm').addResponse.disabled=true;
	}
}
</script>

<form class="pkp_form" id="reviewFormElementForm" method="post" action="{url router=\PKP\core\PKPApplication::ROUTE_COMPONENT component="grid.settings.reviewForms.CustomReviewFormElementsGridHandler" op="updateReviewFormElement" anchor="possibleResponses"}">
	{csrf}
	{fbvElement id="reviewFormId" type="hidden" name="reviewFormId" value=$reviewFormId}
	{fbvElement id="reviewFormElementId" type="hidden" name="reviewFormElementId" value=$reviewFormElementId}

	{include file="controllers/notification/inPlaceNotification.tpl" notificationId="reviewFormElementsNotification"}

	{fbvFormArea id="reviewFormElementForm"}

		<!-- question -->
		{fbvFormSection title="manager.reviewFormElements.question" required=true for="question"}
			{fbvElement type="textarea" id="question" value=$question multilingual=true rich=true}
		{/fbvFormSection}

		<!-- description -->
		{fbvFormSection title="manager.reviewFormElements.description" for="description"}
			{fbvElement type="textarea" id="description" value=$description multilingual=true rich=true}
		{/fbvFormSection}

		<!-- required checkbox -->
		{fbvFormSection for="required" list=true}
			{if isset($required)}
				{assign var="checked" value=$required}
			{else}
				{assign var="checked" value=true}
			{/if}
			{fbvElement type="checkbox" id="required" label="manager.reviewFormElements.required" checked=$checked inline="true"}
		{/fbvFormSection}

		<!-- disable element checkbox -->
		{fbvFormSection for="disableElement" list=true}
			{if $disableElement}
				{assign var="checked" value=true}
			{else}
				{assign var="checked" value=false}
			{/if}
			{fbvElement type="checkbox" id="disableElement" name="disableElement" label="manager.reviewFormElements.disableElement" checked=$checked inline="true"}
		{/fbvFormSection}

		<!-- Include Response Boxes Checkbox -->
		{fbvFormSection for="includeResponseBoxes" list=true}
			{if $includeResponseBoxes}
				{assign var="checked" value=true}
			{else}
				{assign var="checked" value=false}
			{/if}
			{fbvElement type="checkbox" id="includeResponseBoxes" name="includeResponseBoxes" label="manager.reviewFormElements.includeResponseBoxes" checked=$checked inline="true"}
		{/fbvFormSection}

		<!-- element type drop-down -->
		{fbvFormSection for="elementType" list=true}
			{fbvElement
				type="select"
				label="manager.reviewFormElements.elementType"
				id="elementType"
				defaultLabel=""
				from=$reviewFormElementTypeOptions
				selected=$elementType
				size=$fbvStyles.size.MEDIUM
				required=true
			}
		{/fbvFormSection}

		<!-- section selection dropdown -->
		{if $hasSections}
			{fbvFormSection for="sectionId" list=true}
				{fbvElement type="select" id="sectionId" name="sectionId" label="manager.reviewFormElements.section" from=$sectionOptions selected=$selectedSectionId size=$fbvStyles.size.MEDIUM required=true translate=false}
			{/fbvFormSection}
		{/if}

		<!-- Slider Weights Block -->
		<div id="sliderWeightsBlock" class="pkp_formSection" style="display:none;">

			{* Primary Topic (required) *}
			{fbvFormSection for="primaryTopic" list=true required=true}
				{fbvElement
					type="select"
					id="primaryTopic"
					name="primaryTopic"
					label="manager.reviewFormElements.primaryTopic"
					from=$topicOptions
					selected=$primaryTopic
					size=$fbvStyles.size.MEDIUM
					required=true
					translate=false
				}
			{/fbvFormSection}

			{* Primary Weight (required conceptually; you can enforce in PHP validation too) *}
			{fbvFormSection for="primaryWeight" list=true required=true}
				{fbvElement
					type="text"
					id="primaryWeight"
					name="primaryWeight"
					label="manager.reviewFormElements.primaryWeight"
					value=$primaryWeight
					size=$fbvStyles.size.SMALL
					required=true
				}
			{/fbvFormSection}

			{* Secondary Topic (optional) *}
			{fbvFormSection for="secondaryTopic" list=true}
				{fbvElement
					type="select"
					id="secondaryTopic"
					name="secondaryTopic"
					label="manager.reviewFormElements.secondaryTopic"
					from=$topicOptions
					selected=$secondaryTopic
					size=$fbvStyles.size.MEDIUM
					translate=false
				}
			{/fbvFormSection}

			{* Secondary Weight (optional; cleared automatically if no secondary topic selected) *}
			{fbvFormSection for="secondaryWeight" list=true}
				{fbvElement
					type="text"
					id="secondaryWeight"
					name="secondaryWeight"
					label="manager.reviewFormElements.secondaryWeight"
					value=$secondaryWeight
					size=$fbvStyles.size.SMALL
				}
			{/fbvFormSection}
		</div>


		<!-- Options listbuilder. Activated for some element types. -->
		<div id="elementOptions" class="full left">
			<div id="elementOptionsContainer" class="full left">
				{capture assign=elementOptionsUrl}{url router=\PKP\core\PKPApplication::ROUTE_COMPONENT component="listbuilder.settings.reviewForms.ReviewFormElementResponseItemListbuilderHandler" op="fetch" reviewFormId=$reviewFormId reviewFormElementId=$reviewFormElementId escape=false}{/capture}
				{load_url_in_div id="elementOptionsListbuilderContainer" url=$elementOptionsUrl}
			</div>
		</div>

		<!-- required field text -->
		<p><span class="formRequired">{translate key="common.requiredField"}</span></p>

		<!-- submit button -->
		{fbvFormButtons id="reviewFormElementFormSubmit" submitText="common.save"}
	{/fbvFormArea}
</form>
