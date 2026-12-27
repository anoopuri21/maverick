<?php

namespace Tests\Feature;

use App\Filament\Resources\OpenPositionResource\Pages\CreateOpenPosition;
use App\Models\OpenPosition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OpenPositionReliabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_generated_slug_does_not_reuse_a_soft_deleted_slug(): void
    {
        $position = OpenPosition::query()->create(['title' => 'Reserved Role']);
        $position->delete();

        $replacement = OpenPosition::query()->create(['title' => 'Reserved Role']);

        $this->assertSame('reserved-role-1', $replacement->slug);
    }

    public function test_explicit_duplicate_slug_is_reserved_across_soft_deletes(): void
    {
        $position = OpenPosition::query()->create([
            'title' => 'Reserved Role',
            'slug' => 'reserved-role',
        ]);
        $position->delete();

        $replacement = OpenPosition::query()->create([
            'title' => 'Another Role',
            'slug' => 'reserved-role',
        ]);

        $this->assertSame('reserved-role-1', $replacement->slug);
    }

    public function test_admin_slug_validation_rejects_a_soft_deleted_duplicate(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $position = OpenPosition::query()->create(['title' => 'Reserved Role']);
        $position->delete();

        Livewire::actingAs($admin)
            ->test(CreateOpenPosition::class)
            ->fillForm([
                'title' => 'Another Role',
                'slug' => 'reserved-role',
            ])
            ->call('create')
            ->assertHasErrors(['data.slug']);

        $this->assertSame(1, OpenPosition::withTrashed()->count());
    }
}
