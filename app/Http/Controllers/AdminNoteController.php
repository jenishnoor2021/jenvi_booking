<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminNoteController extends Controller
{
    public function index(Request $request)
    {
        $notes = Note::orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $isNewMode = $request->boolean('new');
        $activeNote = null;

        if (!$isNewMode) {
            if ($request->filled('note')) {
                $activeNote = $notes->firstWhere('id', (int) $request->input('note'));
            }

            if (!$activeNote) {
                $activeNote = $notes->first();
            }
        }

        return view('admin.notes.index', compact('notes', 'activeNote', 'isNewMode'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateNote($request);

        $note = Note::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Note saved.',
                'note' => $this->notePayload($note),
            ]);
        }

        return redirect()
            ->route('admin.notes.index')
            ->with('success', 'Note saved successfully.');
    }

    public function update(Request $request, Note $note)
    {
        $validated = $this->validateNote($request);

        $note->fill($validated);
        $note->updated_at = now();
        $note->save();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Note updated.',
                'note' => $this->notePayload($note->fresh()),
            ]);
        }

        return redirect()
            ->route('admin.notes.index')
            ->with('success', 'Note updated successfully.');
    }

    public function destroy(Note $note)
    {
        $note->delete();

        return redirect()
            ->route('admin.notes.index')
            ->with('success', 'Note deleted successfully.');
    }

    private function notePayload(Note $note): array
    {
        $plainPreview = trim(html_entity_decode(strip_tags($note->content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return [
            'id' => $note->id,
            'title' => $note->title,
            'display_title' => $note->title ?: 'Untitled Note',
            'content' => $note->content,
            'plain_preview' => $plainPreview,
            'updated_at_display' => $note->updated_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A'),
            'open_url' => route('admin.notes.index', ['note' => $note->id]),
            'update_url' => route('admin.notes.update', $note),
            'delete_url' => route('admin.notes.destroy', $note),
        ];
    }

    private function validateNote(Request $request): array
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'required|string',
        ]);

        $sanitized = Note::sanitizeContent($validated['content']);
        if (!Note::hasMeaningfulText($sanitized)) {
            throw ValidationException::withMessages([
                'content' => 'Note content cannot be empty.',
            ]);
        }

        return [
            'title' => isset($validated['title']) && trim($validated['title']) !== '' ? trim($validated['title']) : null,
            'content' => $sanitized,
        ];
    }
}
