{if $configured}
    {$introHtml nofilter}
{else}
    <div class="alert alert-warning">{$unavailableMessage|escape}</div>
{/if}
