<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="fi-form-actions mt-6">
            <x-filament::button type="submit">
                Save Partners & Destinations
            </x-filament::button>
            <x-filament::button tag="a" color="gray" href="{{ url('/bachelor-degrees-uae-gcc#partners') }}" target="_blank" rel="noopener">
                Preview Partners
            </x-filament::button>
            <x-filament::button tag="a" color="gray" href="{{ url('/bachelor-degrees-uae-gcc#study-destinations') }}" target="_blank" rel="noopener">
                Preview Study Destinations
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
