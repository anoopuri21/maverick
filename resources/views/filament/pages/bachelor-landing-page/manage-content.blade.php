<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="fi-form-actions mt-6">
            <x-filament::button type="submit">
                Save Page Settings
            </x-filament::button>
            <x-filament::button tag="a" color="gray" href="{{ url('/bachelor-degrees-uae-gcc') }}" target="_blank" rel="noopener">
                Preview Bachelor landing page
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
