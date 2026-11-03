<?php
if (defined('ACCESSIBILITY_TOOLBAR_LOADED')) {
    return;
}
define('ACCESSIBILITY_TOOLBAR_LOADED', true);
?>
<!-- Site accessibility controls -->
<div id="accessibility-container" class="accessibility-position-left">
    <button id="accessibility-toggle" type="button" aria-label="Open accessibility menu" aria-controls="accessibility-menu" aria-expanded="false">
        <i class="fa fa-universal-access" aria-hidden="true"></i>
    </button>
    <section id="accessibility-menu" role="dialog" aria-modal="true" aria-labelledby="accessibility-title" aria-hidden="true" tabindex="-1">
        <header class="accessibility-menu-header"><div><p class="accessibility-eyebrow">MGU Library</p><h2 id="accessibility-title">Accessibility Menu <span>(Ctrl + U)</span></h2></div><button class="accessibility-close" type="button" aria-label="Close accessibility menu"><i class="fa fa-times" aria-hidden="true"></i></button></header>
        <div class="accessibility-menu-body">
            <p id="accessibility-status" class="accessibility-status" role="status" aria-live="polite">Choose an option to personalise this page.</p>
            <div class="accessibility-tools" role="group" aria-label="Accessibility tools">
                <button type="button" class="accessibility-tool" data-accessibility-action="contrast"><i class="fa fa-adjust" aria-hidden="true"></i><span>Contrast +</span></button><button type="button" class="accessibility-tool" data-accessibility-action="links"><i class="fa fa-link" aria-hidden="true"></i><span>Highlight Links</span></button>
                <button type="button" class="accessibility-tool" data-accessibility-action="font-size"><i class="fa fa-text-height" aria-hidden="true"></i><span>Bigger Text</span></button><button type="button" class="accessibility-tool" data-accessibility-action="spacing"><i class="fa fa-arrows-h" aria-hidden="true"></i><span>Text Spacing</span></button>
                <button type="button" class="accessibility-tool" data-accessibility-action="animations"><i class="fa fa-pause-circle-o" aria-hidden="true"></i><span>Pause Animations</span></button><button type="button" class="accessibility-tool" data-accessibility-action="images"><i class="fa fa-picture-o" aria-hidden="true"></i><span>Hide Images</span></button>
                <button type="button" class="accessibility-tool" data-accessibility-action="dyslexia"><i class="fa fa-font" aria-hidden="true"></i><span>Dyslexia Friendly</span></button><button type="button" class="accessibility-tool" data-accessibility-action="cursor"><i class="fa fa-mouse-pointer" aria-hidden="true"></i><span>Big Cursor</span></button>
                <button type="button" class="accessibility-tool" data-accessibility-action="tooltips"><i class="fa fa-comment-o" aria-hidden="true"></i><span>Tooltips</span></button><button type="button" class="accessibility-tool" data-accessibility-action="line-height"><i class="fa fa-align-justify" aria-hidden="true"></i><span>Line Height</span></button>
                <button type="button" class="accessibility-tool" data-accessibility-action="align"><i class="fa fa-align-left" aria-hidden="true"></i><span>Text Align</span></button><button type="button" class="accessibility-tool" data-accessibility-action="saturation"><i class="fa fa-tint" aria-hidden="true"></i><span>Saturation</span></button>
                <button type="button" class="accessibility-tool accessibility-tool-wide" data-accessibility-action="read"><i class="fa fa-volume-up" aria-hidden="true"></i><span>Read Page Aloud</span></button>
            </div>
            <button class="accessibility-reset" type="button" data-accessibility-action="reset"><i class="fa fa-refresh" aria-hidden="true"></i><span>Reset All Accessibility Settings</span></button>
            <details class="accessibility-placement"><summary><i class="fa fa-cog" aria-hidden="true"></i><span>Move / Hide Accessibility Widget</span></summary><div class="accessibility-placement-options" role="radiogroup" aria-label="Accessibility widget position"><label><span>Left</span><input type="radio" name="accessibility-position" value="left" checked><i aria-hidden="true"></i></label><label><span>Right</span><input type="radio" name="accessibility-position" value="right"><i aria-hidden="true"></i></label><label><span>Hide</span><input type="radio" name="accessibility-position" value="hide"><i aria-hidden="true"></i></label></div></details>
        </div>
    </section>
</div>

