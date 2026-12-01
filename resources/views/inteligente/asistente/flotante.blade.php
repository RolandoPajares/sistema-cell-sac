@unless (request()->routeIs('assistant', 'assistant.private', 'legacy.assistant'))
<aside class="assistant-float" aria-label="Asistente IA">
    <a class="assistant-float-launcher" href="{{ $assistantPage ?? route('assistant') }}" aria-label="Asistente IA">
        <span class="assistant-float-launcher-icon"><i class="bi bi-stars" aria-hidden="true"></i></span>
        <span class="assistant-float-launcher-label"><strong>Asistente IA</strong><small>Ayuda contextual de Technology Cell</small></span>
    </a>
</aside>
@endunless
