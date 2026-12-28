<?php

namespace Tests\Feature;

use App\Models\Institucional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstitucionalTest extends TestCase
{
    use RefreshDatabase;

    public function test_institucional_index(): void
    {
        Institucional::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('institucional.index'))
            ->assertOk();
    }

    public function test_institucional_store(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('institucional.store'), [
                'section' => 'luthier',
                'title' => 'Quem escolhe as peças',
                'description' => 'Quem é',
                'description_secondary' => 'O critério',
                'active' => true,
                'order' => 1,
            ])
            ->assertRedirect(route('institucional.index'));

        $this->assertDatabaseHas('institucional', [
            'section' => 'luthier',
            'slug' => 'quem-escolhe-as-pecas',
            'description_secondary' => 'O critério',
        ]);
    }

    public function test_institucional_rejects_an_unknown_section(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('institucional.store'), ['section' => 'tattoo', 'title' => 'X', 'active' => true, 'order' => 0])
            ->assertSessionHasErrors('section');
    }

    public function test_only_the_super_admin_deletes_content(): void
    {
        $content = Institucional::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('institucional.delete', $content))
            ->assertForbidden();
        $this->assertModelExists($content);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->delete(route('institucional.delete', $content))
            ->assertRedirect(route('institucional.index'));
        $this->assertSoftDeleted($content);
    }
}
