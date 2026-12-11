<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="fi-form-actions mt-6">
            <x-filament::button type="submit">
                Save Programme sections
            </x-filament::button>
            <x-filament::button tag="a" color="gray" href="{{ url('/bachelor-degrees-uae-gcc#programmes') }}" target="_blank" rel="noopener">
                Preview Programmes
            </x-filament::button>
            <x-filament::button tag="a" color="gray" href="{{ url('/bachelor-degrees-uae-gcc#catalogue') }}" target="_blank" rel="noopener">
                Preview Catalogue
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
