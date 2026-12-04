<?php

namespace Tests\Feature\Clients;

use App\Livewire\Client\Notes;
use App\Models\Client;
use App\Models\ClientNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClientNotesTest extends TestCase
{
    use RefreshDatabase;

    public function test_notes_are_hidden_without_view_permission(): void
    {
        $note = ClientNote::factory()->create(['body' => 'Confidential knee injury']);

        $this->actingAs($this->userWithPermissions('view clients'))
            ->get(route('clients.show', ['client' => $note->client_id]))
            ->assertOk()
            // Redesign C92: no Notes & Messages tab and no latest note on the overview.
            ->assertDontSee("show('notes')", false)
            ->assertDontSee('Latest Note')
            ->assertDontSee('Confidential knee injury');
    }

    public function test_staff_can_add_notes_listed_newest_first(): void
    {
        $user = $this->userWithPermissions('view clients', 'view client notes', 'add client notes');
        $client = Client::factory()->create();

        Livewire::actingAs($user)->test(Notes::class, ['client' => $client])
            ->set('body', 'First note')->call('add')->assertHasNoErrors()
            ->set('body', '')->call('add')->assertHasErrors(['body'])
            ->set('body', str_repeat('x', ClientNote::MAX_LENGTH + 1))->call('add')->assertHasErrors(['body']);

        $this->travel(1)->minutes();
        Livewire::actingAs($user)->test(Notes::class, ['client' => $client])
            ->set('body', 'Second note')->call('add')
            ->assertSeeInOrder(['Second note', 'First note']);

        $this->assertSame(2, $client->notes()->count());
        $this->assertSame($user->id, (int) $client->notes()->first()->created_by);
    }

    public function test_add_requires_permission(): void
    {
        $client = Client::factory()->create();

        Livewire::actingAs($this->userWithPermissions('view client notes'))->test(Notes::class, ['client' => $client])
            ->set('body', 'Sneaky')->call('add')->assertForbidden();

        $this->assertSame(0, ClientNote::count());
    }

    public function test_authors_edit_and_delete_their_own_notes_only(): void
    {
        $author = $this->userWithPermissions('view client notes', 'add client notes');
        $colleague = $this->userWithPermissions('view client notes', 'add client notes');
        $client = Client::factory()->create();
        $note = ClientNote::factory()->create(['client_id' => $client->id, 'created_by' => $author->id, 'body' => 'Original']);

        Livewire::actingAs($colleague)->test(Notes::class, ['client' => $client])->call('edit', $note->id)->assertForbidden();
        Livewire::actingAs($colleague)->test(Notes::class, ['client' => $client])->call('delete', $note->id)->assertForbidden();

        Livewire::actingAs($author)->test(Notes::class, ['client' => $client])
            ->call('edit', $note->id)->set('editBody', 'Corrected')->call('update')->assertHasNoErrors();
        $this->assertSame('Corrected', $note->fresh()->body);
        $this->assertSame($author->id, (int) $note->fresh()->updated_by);

        Livewire::actingAs($author)->test(Notes::class, ['client' => $client])->call('delete', $note->id);
        $this->assertSoftDeleted($note);
        $this->assertSame($author->id, (int) ClientNote::withTrashed()->find($note->id)->deleted_by);
    }

    public function test_manager_can_edit_and_delete_anyones_notes(): void
    {
        $manager = $this->userWithPermissions('view client notes', 'manage client notes');
        $note = ClientNote::factory()->create();

        Livewire::actingAs($manager)->test(Notes::class, ['client' => $note->client])
            ->call('edit', $note->id)->set('editBody', 'Moderated')->call('update')->assertHasNoErrors();
        $this->assertSame('Moderated', $note->fresh()->body);

        Livewire::actingAs($manager)->test(Notes::class, ['client' => $note->client])->call('delete', $note->id);
        $this->assertSoftDeleted($note);
    }

    public function test_notes_are_scoped_to_the_client(): void
    {
        $manager = $this->userWithPermissions('view client notes', 'manage client notes');
        $thisClient = Client::factory()->create();
        $other = ClientNote::factory()->create();

        $this->assertRecordNotFound(fn () => Livewire::actingAs($manager)
            ->test(Notes::class, ['client' => $thisClient])->call('delete', $other->id));
        $this->assertNotSoftDeleted($other);

        try {
            Livewire::actingAs($manager)->test(Notes::class, ['client' => $thisClient])->set('editingId', $other->id);
            $this->fail('editingId should be locked.');
        } catch (\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException) {
            $this->addToAssertionCount(1);
        }
    }
}
