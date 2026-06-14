{**
 * templates/reviewer/review/reviewFormResponseElement.tpl
 *
 * This file is responsible for rendering individual review form elements.
 *}

{assign var=elementId value=$reviewFormElement->getId()}
{assign var=value value=$reviewFormResponses.$elementId}

{if in_array($reviewFormElement->getElementType(), array($reviewFormElement::REVIEW_FORM_ELEMENT_TYPE_CHECKBOXES, $reviewFormElement::REVIEW_FORM_ELEMENT_TYPE_RADIO_BUTTONS))}
    {assign var=list value=true}
{else}
    {assign var=list value=false}
{/if}

{fbvFormSection translate=false title=$reviewFormElement->getLocalizedQuestion() list=$list required=$reviewFormElement->getRequired()}
    {assign var=description value=$reviewFormElement->getLocalizedDescription()}
    {if $description}<div class="description">{$description}</div>{/if}

    {if $reviewFormElement->getElementType() == $reviewFormElement::REVIEW_FORM_ELEMENT_TYPE_SMALL_TEXT_FIELD}
        {fbvElement name="reviewFormResponses[$elementId]" type="text" translate=false id="reviewFormResponses-$elementId" value=$value inline=true size=$fbvStyles.size.SMALL readonly=$disabled}

    {elseif $reviewFormElement->getElementType() == $reviewFormElement::REVIEW_FORM_ELEMENT_TYPE_TEXT_FIELD}
        {fbvElement name="reviewFormResponses[$elementId]" type="text" translate=false id="reviewFormResponses-$elementId" value=$value readonly=$disabled}

    {elseif $reviewFormElement->getElementType() == $reviewFormElement::REVIEW_FORM_ELEMENT_TYPE_TEXTAREA}
        {fbvElement name="reviewFormResponses[$elementId]" type="textarea" id="reviewFormResponses-$elementId" value=$value readonly=$disabled rows=4 cols=40}

    {elseif $reviewFormElement->getElementType() == $reviewFormElement::REVIEW_FORM_ELEMENT_TYPE_CHECKBOXES}
        {assign var=possibleResponses value=$reviewFormElement->getLocalizedPossibleResponses()}
        {foreach name=responses from=$possibleResponses key=responseId item=responseItem}
            {assign var=index value=$smarty.foreach.responses.index}
            {if !empty($reviewFormResponses[$elementId]) && in_array($index, $reviewFormResponses[$elementId])}
                {assign var=checked value=true}
            {else}
                {assign var=checked value=false}
            {/if}
            {fbvElement type="checkbox" disabled=$disabled name="reviewFormResponses[$elementId][]" id="reviewFormResponses-$elementId-$index" value=$index checked=$checked label=$responseItem translate=false}
            
            {if $disabled && $checked}
                <input type="hidden" name="reviewFormResponses[{$elementId}][]" value="{$index}">
            {/if}
        {/foreach}

    {elseif $reviewFormElement->getElementType() == $reviewFormElement::REVIEW_FORM_ELEMENT_TYPE_RADIO_BUTTONS}
        {assign var=possibleResponses value=$reviewFormElement->getLocalizedPossibleResponses()}
        {foreach name=responses from=$possibleResponses key=responseId item=responseItem}
            {assign var=index value=$smarty.foreach.responses.index}
            {if isset($reviewFormResponses[$elementId]) && $index == $reviewFormResponses[$elementId]}
                {assign var=checked value=true}
            {else}
                {assign var=checked value=false}
            {/if}
            {fbvElement type="radio" disabled=$disabled name="reviewFormResponses[$elementId]" id="reviewFormResponses-$elementId-$index" value=$index checked=$checked label=$responseItem translate=false}

            {if $disabled && $checked}
                <input type="hidden" name="reviewFormResponses[{$elementId}]" value="{$index}">
            {/if}
        {/foreach}

    {elseif $reviewFormElement->getElementType() == $reviewFormElement::REVIEW_FORM_ELEMENT_TYPE_DROP_DOWN_BOX}
        {assign var=possibleResponses value=$reviewFormElement->getLocalizedPossibleResponses()}
        {fbvElement type="select" subLabelTranslate=false translate=false name="reviewFormResponses[$elementId]" id="reviewFormResponses-$elementId" disabled=$disabled defaultLabel="" defaultValue="" from=$possibleResponses selected=$reviewFormResponses.$elementId size=$fbvStyles.size.MEDIUM}
        {if $disabled}
            <input type="hidden" name="reviewFormResponses[{$elementId}]" value="{$reviewFormResponses.$elementId}">
        {/if}

    {elseif $reviewFormElement->getElementType() == $reviewFormElement::REVIEW_FORM_ELEMENT_TYPE_SLIDER}
        {assign var=possibleResponses value=$reviewFormElement->getLocalizedPossibleResponses()}
        {assign var=min value=0}
        {assign var=max value=$possibleResponses[$possibleResponses|@count-1]}
        {assign var=step value=1}
        {if $value == ""}
            {assign var=value value=$possibleResponses[($possibleResponses|@count-1)/2]}
        {/if}
        <div class="slider-wrapper">
            <div class="slider-input-labels">
                <div class="slider-labels">
                    <span class="slider-label slider-label-disagree">Disagree</span>
                    <span class="slider-label slider-label-neither">Neither agree nor disagree</span>
                    <span class="slider-label slider-label-agree">Agree</span>
                </div>
                {fbvElement name="reviewFormResponses[$elementId]" type="range" id="reviewFormResponses[$elementId]" min=$min max=$max step=$step value=$value disabled=$disabled}
                {if $disabled}
                    <input type="hidden" name="reviewFormResponses[{$elementId}]" value="{$value}">
                {/if}
            </div>
            <input type="number" id="sliderValue-slider-{$elementId}" class="slider-number-input" value="{$value}" min=$min max=$max step=$step {if $disabled}readonly{/if} oninput="updateSlider('{$elementId}', this.value)">
        </div>
        <script>
            function updateSlider(sliderId, val) {
                const slider = document.getElementById('reviewFormResponses[' + sliderId + ']');
                const min = parseInt(slider.min, 10);
                const max = parseInt(slider.max, 10);
                val = Math.max(min, Math.min(max, val));
                slider.value = val;
                document.getElementById('sliderValue-slider-' + sliderId).value = val;
            }
        </script>
    {/if}
{/fbvFormSection}
