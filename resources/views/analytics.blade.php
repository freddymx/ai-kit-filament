<x-filament-panels::page>
    {{-- Stats + token-usage chart render as header widgets (see getHeaderWidgets). --}}

    <div class="fi-section" style="padding:1rem;">
        <h3 class="text-sm font-semibold" style="margin-bottom:.5rem;">Kit versions</h3>
        @include('ai-kit-filament::partials.kit-versions', ['versions' => $versions])
    </div>
</x-filament-panels::page>
