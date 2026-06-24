<x-filament-panels::page>
    <div class="max-w-xl space-y-6">
        @if (session('success'))
            <x-filament::section>
                <p class="text-success-600 dark:text-success-400">{{ session('success') }}</p>
            </x-filament::section>
        @endif

        @if (session('error'))
            <x-filament::section>
                <p class="text-danger-600 dark:text-danger-400">{{ session('error') }}</p>
            </x-filament::section>
        @endif

        <x-filament::section>
            <x-slot name="heading">Stato connessione</x-slot>

            @if (auth()->user()->hasGoogleCalendar())
                <div class="flex items-center gap-3">
                    <x-filament::icon
                        icon="heroicon-o-check-circle"
                        class="h-6 w-6 text-success-500"
                    />
                    <p class="text-sm font-medium text-gray-900 dark:text-white">
                        Google Calendar collegato
                    </p>
                </div>

                <div class="mt-4">
                    <form method="POST" action="{{ route('google.disconnect') }}">
                        @csrf
                        <x-filament::button type="submit" color="danger" outlined>
                            Disconnetti Google Calendar
                        </x-filament::button>
                    </form>
                </div>
            @else
                <div class="flex items-center gap-3">
                    <x-filament::icon
                        icon="heroicon-o-x-circle"
                        class="h-6 w-6 text-danger-500"
                    />
                    <p class="text-sm font-medium text-gray-900 dark:text-white">
                        Google Calendar non collegato
                    </p>
                </div>

                <div class="mt-4">
                    <x-filament::button
                        tag="a"
                        href="{{ route('google.auth') }}"
                        color="primary"
                    >
                        Connetti Google Calendar
                    </x-filament::button>
                </div>
            @endif
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Come configurare</x-slot>
            <ol class="list-decimal list-inside space-y-1 text-sm text-gray-600 dark:text-gray-400">
                <li>Crea un progetto su <strong>Google Cloud Console</strong></li>
                <li>Abilita l'API <strong>Google Calendar</strong></li>
                <li>Crea credenziali OAuth 2.0 (tipo: Web application)</li>
                <li>Aggiungi <code class="text-xs bg-gray-100 dark:bg-gray-800 px-1 rounded">{{ config('google.redirect_uri') }}</code> come URI di reindirizzamento autorizzato</li>
                <li>Copia <strong>Client ID</strong> e <strong>Client Secret</strong> nel file <code class="text-xs bg-gray-100 dark:bg-gray-800 px-1 rounded">.env</code></li>
            </ol>
        </x-filament::section>
    </div>
</x-filament-panels::page>
