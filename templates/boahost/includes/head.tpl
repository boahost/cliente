<!-- Styling -->
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="icon" href="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAACAAAAAgCAMAAABEpIrGAAAAMFBMVEVHcEwAYv8AYv8AYv8AYv8AYv8AYv8AYv8AYv8AYv8AYv8AYv8AYv8AYv8AYv8AYv8XYla5AAAAD3RSTlMAcQeUIPO12kcyWeSqgsU48PszAAAAxElEQVQ4jaWT6w7DIAiFK6Lilfd/2622qzcWl+z8KvKFwCkcx2+CR2JaGX5k88oEHuRoKcCTwg5gvwNs674BtqrUb+OFCneQaqAE4J4O4xno7wC4DUA1yGIP+BZdppIAYIrNTBAA1/kQpTEHGdwAIyEBnBZAf3S5zTADTwiajdNqAdoDBJTG7IBj0gwsWAVci9EHXfqVUGwS3XMjZevO/xG7YuHqGEml5ve0uEC5xO46xoXAXPrckl+sNvPpeDUoTFfxr14P2RVfuwX0hwAAAABJRU5ErkJggg==" type="image/x-icon">
<link href="{assetPath file='all.min.css'}?v={$versionHash}" rel="stylesheet">
<link href="{assetPath file='theme.min.css'}?v={$versionHash}" rel="stylesheet">
<link href="{$WEB_ROOT}/assets/css/fontawesome-all.min.css" rel="stylesheet">
<link href="{$WEB_ROOT}/templates/{$template}/custom/custom-light-theme.css" rel="stylesheet">

<script>
    var csrfToken = '{$token}',
        markdownGuide = '{lang|addslashes key="markdown.title"}',
        locale = '{if !empty($mdeLocale)}{$mdeLocale}{else}en{/if}',
        saved = '{lang|addslashes key="markdown.saved"}',
        saving = '{lang|addslashes key="markdown.saving"}',
        whmcsBaseUrl = "{\WHMCS\Utility\Environment\WebHelper::getBaseUrl()}",
        requiredText = '{lang|addslashes key="orderForm.required"}',
        recaptchaSiteKey = "{if $captcha}{$captcha->recaptcha->getSiteKey()}{/if}";
</script>
<script src="{assetPath file='scripts.min.js'}?v={$versionHash}"></script>
<script src="{assetPath file='custom.js'}?v={$versionHash}"></script>

{if $templatefile == "viewticket" && !$loggedin}
  <meta name="robots" content="noindex" />
{/if}
