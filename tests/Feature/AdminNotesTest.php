<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminNotesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);

        Schema::dropIfExists('notes');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(1);
            $table->timestamps();
        });

        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->longText('content');
            $table->timestamps();
        });
    }

    private function actingAsAdmin(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'password' => bcrypt('secret'),
            'is_active' => 1,
        ]);

        $this->actingAs($user);
        $this->withSession(['user' => $user]);
    }

    public function test_notes_sidebar_default_last_edited_modal_selection_and_crud(): void
    {
        $this->actingAsAdmin();

        // Empty state: shows editor directly and sidebar link
        $emptyRes = $this->get('/admin/notes');
        $emptyRes->assertStatus(200);
        $emptyRes->assertSee('<span>Notes</span>', false);
        $emptyRes->assertSee('id="noteEditor"', false);
        $emptyRes->assertSee('Add New Note');
        $emptyRes->assertSee('id="allNotesModal"', false);

        // Reject blank WYSIWYG markup
        $invalidRes = $this->post('/admin/notes', [
            'title' => 'Empty',
            'content' => '<p><br>&nbsp;</p>',
        ]);
        $invalidRes->assertSessionHasErrors(['content']);

        // Create two notes with distinct updated_at timestamps
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00'));
        $this->post('/admin/notes', [
            'title' => 'First Note',
            'content' => '<p>First <b>detail</b><script>alert(1)</script></p>',
        ])->assertRedirect('/admin/notes');

        Carbon::setTestNow(Carbon::parse('2026-12-11 10:00:00'));
        $this->post('/admin/notes', [
            'title' => 'Second Note',
            'content' => '<p onclick="evil()">Second <i>detail</i></p>',
        ])->assertRedirect('/admin/notes');

        $first = Note::where('title', 'First Note')->firstOrFail();
        $second = Note::where('title', 'Second Note')->firstOrFail();

        // Sanitized HTML check
        $this->assertStringNotContainsString('<script>', $first->content);
        $this->assertStringNotContainsString('onclick=', $second->content);

        // Default /admin/notes opens last edited note (Second Note) and lists Second before First in modal
        $defaultRes = $this->get('/admin/notes');
        $defaultRes->assertStatus(200);
        $defaultRes->assertSee('value="Second Note"', false);
        $defaultRes->assertSee('Second <i>detail</i>', false);
        $defaultRes->assertSeeInOrder(['Note Details', 'Title (optional)']);
        $defaultRes->assertDontSee('Saved Note Detail');
        $defaultRes->assertSeeInOrder(['Second Note', 'First Note']);
        $defaultRes->assertSee('All Notes (<span id="allNotesCount">2</span>)', false);

        // Update First Note -> becomes most recently updated and opens by default
        Carbon::setTestNow(Carbon::parse('2026-12-12 10:00:00'));
        $this->put("/admin/notes/{$first->id}", [
            'title' => 'First Note Updated',
            'content' => '<p>Updated first detail</p>',
        ])->assertRedirect('/admin/notes');

        $afterUpdateRes = $this->get('/admin/notes');
        $afterUpdateRes->assertStatus(200);
        $afterUpdateRes->assertSee('value="First Note Updated"', false);
        $afterUpdateRes->assertSeeInOrder(['First Note Updated', 'Second Note']);

        // Selecting Second Note from modal (?note=...) opens it in editor
        $selectedRes = $this->get("/admin/notes?note={$second->id}");
        $selectedRes->assertStatus(200);
        $selectedRes->assertSee('value="Second Note"', false);
        $selectedRes->assertSee('action="' . url("/admin/notes/{$second->id}") . '"', false);

        // Add Note mode (?new=1) opens blank create form
        $newRes = $this->get('/admin/notes?new=1');
        $newRes->assertStatus(200);
        $newRes->assertSee('Add New Note');
        $newRes->assertSee('action="' . url('/admin/notes') . '"', false);

        // Delete Second Note
        $this->delete("/admin/notes/{$second->id}")->assertRedirect('/admin/notes');
        $this->assertDatabaseMissing('notes', ['id' => $second->id]);

        Carbon::setTestNow();
    }

    public function test_notes_json_autosave_creates_updates_and_renders_autosave_ui(): void
    {
        $this->actingAsAdmin();

        $page = $this->get('/admin/notes');
        $page->assertStatus(200);
        $page->assertSee('id="noteAutoSaveStatus"', false);
        $page->assertDontSee('Save Note</button>', false);

        // Blank WYSIWYG JSON request returns 422
        $this->postJson('/admin/notes', [
            'title' => 'Only Title',
            'content' => '<p><br></p>',
        ])->assertStatus(422)->assertJsonValidationErrors(['content']);

        // Auto-save creates new note via JSON
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:00:00'));
        $createRes = $this->postJson('/admin/notes', [
            'title' => 'Auto Note',
            'content' => '<p>First auto-saved <b>content</b><script>alert(1)</script></p>',
        ]);
        $createRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('note.display_title', 'Auto Note');

        $noteId = $createRes->json('note.id');
        $this->assertNotNull($noteId);
        $this->assertStringNotContainsString('<script>', Note::findOrFail($noteId)->content);

        // Auto-save updates existing note via JSON and refreshes updated_at
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:05:00'));
        $updateRes = $this->putJson("/admin/notes/{$noteId}", [
            'title' => 'Auto Note Edited',
            'content' => '<p>Edited auto-saved content</p>',
        ]);
        $updateRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('note.id', $noteId)
            ->assertJsonPath('note.display_title', 'Auto Note Edited');

        $this->assertSame('Auto Note Edited', Note::findOrFail($noteId)->title);
        $this->assertSame('<p>Edited auto-saved content</p>', Note::findOrFail($noteId)->content);

        Carbon::setTestNow();
    }
}
