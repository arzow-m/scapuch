{**
 * templates/reviewer/review/reviewFormResponse.tpl
 *
 * Copyright (c) 2014-2021 Simon Fraser University
 * Distributed under the GNU GPL v3. For full terms see the file docs/COPYING.
 *
 * Review form response components of review form.
 *}


{* Render No Section Elements *}
{if $noSectionElements|@count > 0}
    <div class="section-container">
        <h3 class="section-header">General</h3>
        {foreach from=$noSectionElements item=reviewFormElement}
            {* Compute whether this specific element is disabled *}
            {assign var="isDisabled" value=false}
            {if isset($disabledElements) && $disabledElements|@count > 0}
                {assign var="isDisabled" value=in_array($reviewFormElement->getId(), $disabledElements)}
            {else}
                {assign var="isDisabled" value=$disabled}
            {/if}

            {include file="reviewer/review/reviewFormResponseElement.tpl"
                reviewFormElement=$reviewFormElement
                reviewFormResponses=$reviewFormResponses
                sectionId="0"
                sectionName="General"
                disabled=$isDisabled
                fbvStyles=$fbvStyles}

            {if $isAuthor && $reviewFormElement->getData('includeResponseBoxes')}
                <hr/>
                {fbvFormSection label="author.review.commentForSection" required=true}
                    {assign var="itemKey" value=$sectionId|cat:"_"|cat:$reviewFormElement->getId()}
                    {assign var="existingResponse" value=$existingResponses[$itemKey]}
                    {fbvElement type="textarea" id="authorComment_`$itemKey`" name="authorComments[`$itemKey`]" value=$existingResponse rows=4 cols=50 required=true}
                {/fbvFormSection}
            {/if}
        {/foreach}
        {if $isAuthor}
            <hr/>
            {fbvFormSection label="author.review.commentForSection" required=true}
                {assign var="existingResponse" value=$existingResponses[0]}
                {fbvElement type="textarea" id="authorComment_0" name="authorComments[0]" value=$existingResponse rows=4 cols=50 required=true}
            {/fbvFormSection}
        {/if}
    </div>
{/if}

{* Render Categorized Sections *}
{foreach from=$sectionNames key=sectionId item=sectionName}
    <div class="section-container">
        <h3 class="section-header">{$sectionName}</h3>
        {foreach from=$sectionElements[$sectionId] item=reviewFormElement}
            {* Compute whether this specific element is disabled *}
            {assign var="isDisabled" value=false}
            {if isset($disabledElements) && $disabledElements|@count > 0}
                {assign var="isDisabled" value=in_array($reviewFormElement->getId(), $disabledElements)}
            {else}
                {assign var="isDisabled" value=$disabled}
            {/if}

            {include file="reviewer/review/reviewFormResponseElement.tpl"
                reviewFormElement=$reviewFormElement
                reviewFormResponses=$reviewFormResponses
                sectionId=$sectionId
                sectionName=$sectionName
                disabled=$isDisabled
                fbvStyles=$fbvStyles}

            {if $isAuthor && $reviewFormElement->getData('includeResponseBoxes')}
                <hr/>
                {fbvFormSection label="author.review.commentForSection" required=true}
                    {assign var="itemKey" value=$sectionId|cat:"_"|cat:$reviewFormElement->getId()}
                    {assign var="existingResponse" value=$existingResponses[$itemKey]}
                    {fbvElement type="textarea" id="authorComment_`$itemKey`" name="authorComments[`$itemKey`]" value=$existingResponse rows=4 cols=50 required=true}
                {/fbvFormSection}
            {/if}
        {/foreach}
        {if $isAuthor}
            <hr/>
            {fbvFormSection label="author.review.commentForSection" required=true}
                {assign var="existingResponse" value=$existingResponses[$sectionId]}
                {fbvElement type="textarea" id="authorComment_{$sectionId}" name="authorComments[{$sectionId}]" value=$existingResponse rows=4 cols=50 required=true}
            {/fbvFormSection}
        {/if}
    </div>
{/foreach}


<!-- Add some CSS for layout -->
<style>

    .section-header {
        text-decoration: underline;
    }

	.comments-description {
		margin-top: 0.5rem;
	}

	.slider-wrapper {
		display: flex;
		align-items: center;
		gap: 10px;
		width: 75%;
	}

	.slider-input-labels {
		display: flex;
		flex-direction: column;
		gap: 10px;
		width: 100%;
	}

	.slider-labels {
		display: flex;
		justify-content: space-between;
		padding: 8px;
		width: 100%;
	}

	.slider-label {
		font-size: 14px;
		width: calc(100%/3);
		color: #5F696E;
	}

	.slider-label-disagree {
		text-align: left;
	}

	.slider-label-neither {
		text-align: center;
	}

	.slider-label-agree {
		text-align: right;
	}

    /* Styling for the range input */
    input[type="range"] {
        -webkit-appearance: none;
        appearance: none;
        width: 100%; /* Full width */
        height: 12px;
        background: #ddd;
        border-radius: 5px;
        outline: none;
        opacity: 0.7;
        transition: opacity .2s;
    }

    input[type="range"]:hover {
        opacity: 1;
    }

	input[type="range"]:disabled {
        background: #ededed !important;
		pointer-events: none;
    }

    /* Styling for the range slider thumb */
    input[type="range"]::-webkit-slider-thumb {
        -webkit-appearance: none;
        appearance: none;
        width: 20px;
        height: 20px;
        background: #007bff;
        border-radius: 50%;
        cursor: pointer;
    }

    input[type="range"]::-moz-range-thumb {
        width: 20px;
        height: 20px;
        background: #007bff;
        border-radius: 50%;
        cursor: pointer;
    }

    input[type="range"]::-ms-thumb {
        width: 20px;
        height: 20px;
        background: #007bff;
        border-radius: 50%;
        cursor: pointer;
    }

	.slider-number-input {
		width: 60px !important;
		padding: 4px !important;
		font-size: 16px !important;
		text-align: left !important;
		border: 1px solid #ccc !important;
		border-radius: 4px !important;
	}

    hr {
        border: 0.5px solid black;
    }

    .section-container {
        border: 1px solid #d1d1d1; /* Light border */
        border-radius: 8px; /* Rounded corners */
        background: #f9f9f9; /* Light grey background */
        padding: 15px; /* Space inside the section */
        margin-bottom: 20px; /* Space between sections */
        box-shadow: 2px 2px 10px rgba(0, 0, 0, 0.05); /* Subtle shadow */
    }

    /* Header styling for each section */
    .section-header {
        text-decoration: underline;
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 10px;
        color: #333;
    }

    hr {
        border: 0.5px solid black;
    }
</style>
