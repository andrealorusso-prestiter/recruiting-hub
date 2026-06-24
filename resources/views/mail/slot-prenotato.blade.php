@component('mail::message')
# Colloquio prenotato

**{{ $nomeCompleto }}** ha prenotato il colloquio.

**Data:** {{ $data }}
**Ora:** {{ $ora }}

Accedi al pannello per visualizzare i dettagli.

@component('mail::button', ['url' => config('app.url') . '/admin/colloqui'])
Vai ai colloqui
@endcomponent

{{ config('app.name') }}
@endcomponent
