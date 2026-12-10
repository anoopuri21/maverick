<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="fi-form-actions mt-6">
            <x-filament::button type="submit">
                Save Explore Degree section
            </x-filament::button>
            <x-filament::button tag="a" color="gray" href="{{ url('/bachelor-degrees-uae-gcc#online-degrees-uae') }}" target="_blank" rel="noopener">
                Preview this section
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
