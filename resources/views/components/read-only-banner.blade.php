@if(config('read-only-mode.enabled', false))
<div class="read-only-banner" style="
    position: sticky;
    top: 0;
    z-index: 9999;
    background: linear-gradient(90deg, #f0ad4e 0%, #ec971f 100%);
    color: #000;
    padding: 12px 20px;
    text-align: center;
    font-weight: 500;
    box-shadow: 0 2px 10px rgba(0,0,0,0.15);
">
    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="me-2" style="vertical-align: -3px;" viewBox="0 0 16 16">
        <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm.93-9.412-1 4.705c-.07.34.029.533.304.533.194 0 .487-.07.686-.246l-.088.416c-.287.346-.92.598-1.465.598-.703 0-1.002-.422-.808-1.319l.738-3.468c.064-.293.006-.399-.287-.47l-.451-.081.082-.381 2.29-.287zM8 5.5a1 1 0 1 1 0-2 1 1 0 0 1 0 2z"/>
    </svg>
    <span>{{ config('read-only-mode.message', 'This system is in read-only mode. You can view data but cannot make changes.') }}</span>
</div>
@endif
