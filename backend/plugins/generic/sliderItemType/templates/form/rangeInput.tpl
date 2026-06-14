<input type="range" id="{$FBV_id}" name="{$FBV_id}" min="{$FBV_min}" max="{$FBV_max}" step="{$FBV_step}" {if $disabled}disabled{/if} value="{$FBV_value}" oninput="updateSliderValue('{$FBV_id}', this.value)">

<script>
    // When slider is moved, update the number input
    function updateSliderValue(sliderId, val) {
        const idNumber = sliderId.match(/\[(\d+)\]/)[1]; // Extract the number inside the brackets
        const slider = document.getElementById('sliderValue-slider-' + idNumber);
        slider.value = val;
        
    }
</script>
