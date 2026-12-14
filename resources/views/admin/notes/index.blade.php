@extends('layouts.admin')

@section('style')
<link rel="stylesheet" href="{{ asset('plugins/bootstrap-wysihtml5/bootstrap3-wysihtml5.min.css') }}">
<style>
  .notes-header-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }

  .notes-header-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  .notes-meta-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 14px;
    padding: 8px 12px;
    background: #f4f7f9;
    border-left: 4px solid #176b87;
    border-radius: 4px;
    font-size: 13px;
    color: #4a5a68;
  }

  .notes-meta-left {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
  }

  .notes-autosave-status {
    font-weight: 600;
    font-size: 12px;
  }

  .notes-autosave-status.is-saving {
    color: #f39c12;
  }

  .notes-autosave-status.is-saved {
    color: #00a65a;
  }

  .notes-autosave-status.is-error {
    color: #dd4b39;
  }

  .notes-editor-wrap .wysihtml5-toolbar {
    margin-bottom: 8px;
  }

  #noteEditor {
    width: 100%;
    min-height: 280px;
    font-size: 14px;
    line-height: 1.5;
    border: 1px solid #d2d6de;
    padding: 10px;
  }

  .notes-form-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-top: 15px;
  }

  .note-modal-item {
    border: 1px solid #dce6eb;
    border-radius: 6px;
    padding: 12px 14px;
    margin-bottom: 10px;
    background: #fff;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
  }

  .note-modal-item:hover {
    border-color: #2f9bb5;
    box-shadow: 0 2px 8px rgba(23, 107, 135, 0.12);
  }

  .note-modal-item.is-active-note {
    border-left: 4px solid #176b87;
    background: #f6fbfd;
  }

  .note-modal-item-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 6px;
  }

  .note-modal-title {
    font-size: 15px;
    font-weight: 700;
    color: #1f2d3d;
  }

  .note-modal-actions {
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .note-modal-actions form {
    display: inline-block;
    margin: 0;
  }

  .note-preview-content {
    color: #425866;
    font-size: 13px;
    max-height: 120px;
    overflow: hidden;
  }

  .note-preview-content p {
    user-select: auto;
    white-space: normal;
    margin: 0 0 6px;
  }
</style>
@endsection

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>Notes</h1>
    <ol class="breadcrumb">
      <li><a href="{{ route('admin.dashboard') }}"><i class="fa fa-dashboard"></i> Home</a></li>
      <li class="active">Notes</li>
    </ol>
  </section>

  <section class="content">
    @if (session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
      <div class="alert alert-danger">
        <ul style="margin:0; padding-left:18px;">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <div class="box box-primary">
      <div class="box-header with-border">
        <div class="notes-header-bar">
          <h3 class="box-title" id="noteBoxTitle">
            <i class="fa fa-sticky-note-o"></i>
            <span id="noteBoxTitleText">{{ $activeNote ? ($activeNote->title ?: 'Untitled Note') : 'Add New Note' }}</span>
          </h3>
          <div class="notes-header-actions">
            <a href="{{ route('admin.notes.index', ['new' => 1]) }}" class="btn btn-success btn-sm note-nav-guard">
              <i class="fa fa-plus"></i> Add Note
            </a>
            <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#allNotesModal">
              <i class="fa fa-list"></i> All Notes (<span id="allNotesCount">{{ $notes->count() }}</span>)
            </button>
            <form
              id="noteDeleteForm"
              method="POST"
              action="{{ $activeNote ? route('admin.notes.destroy', $activeNote) : '#' }}"
              onsubmit="return confirm('Delete this note?');"
              style="{{ $activeNote ? 'display:inline-block;' : 'display:none;' }} margin:0;"
            >
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-danger btn-sm">
                <i class="fa fa-trash"></i> Delete
              </button>
            </form>
          </div>
        </div>
      </div>

      <div class="box-body">
        <div class="notes-meta-bar">
          <div class="notes-meta-left">
            <span id="noteModeBadge" class="label {{ $activeNote ? 'label-primary' : 'label-success' }}">
              {{ $activeNote ? 'Editing Saved Note' : 'New Note' }}
            </span>
            <span id="noteLastUpdatedWrap" style="{{ $activeNote ? '' : 'display:none;' }}">
              <i class="fa fa-clock-o"></i>
              Last Updated: <strong id="noteLastUpdatedText">{{ $activeNote ? $activeNote->updated_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A') : '' }}</strong>
            </span>
            <span id="noteNewHintText" style="{{ $activeNote ? 'display:none;' : '' }}">
              Start typing — your note auto-saves automatically.
            </span>
          </div>
          <span id="noteAutoSaveStatus" class="notes-autosave-status {{ $activeNote ? 'is-saved' : '' }}">
            @if ($activeNote)
              <i class="fa fa-check-circle"></i> All changes saved
            @else
              <i class="fa fa-pencil"></i> Auto-save ready
            @endif
          </span>
        </div>

        <form method="POST" action="{{ $activeNote ? route('admin.notes.update', $activeNote) : route('admin.notes.store') }}" id="noteForm">
          @csrf
          <input type="hidden" name="_method" id="noteFormMethod" value="{{ $activeNote ? 'PUT' : 'POST' }}">

          <div class="form-group notes-editor-wrap" style="margin-bottom: 14px;">
            <label for="noteEditor">Note Details <span class="text-danger">*</span></label>
            <textarea name="content" id="noteEditor" rows="10" required>{{ old('content', $activeNote->content ?? '') }}</textarea>
          </div>

          <div class="form-group" style="margin-bottom: 0;">
            <label for="noteTitle">Title (optional)</label>
            <input
              type="text"
              name="title"
              id="noteTitle"
              class="form-control"
              maxlength="255"
              value="{{ old('title', $activeNote->title ?? '') }}"
              placeholder="Enter note title (optional)"
            >
          </div>

          @if ($isNewMode && $notes->isNotEmpty())
            <div class="notes-form-footer" id="noteCancelBackWrap">
              <a href="{{ route('admin.notes.index') }}" class="btn btn-default btn-sm note-nav-guard">
                <i class="fa fa-arrow-left"></i> Back to Last Note
              </a>
            </div>
          @endif
        </form>
      </div>
    </div>
  </section>
</div>

<div class="modal fade" id="allNotesModal" tabindex="-1" role="dialog" aria-labelledby="allNotesModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header" style="background: #176b87; color: #fff;">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 0.9;">
          <span aria-hidden="true">&times;</span>
        </button>
        <h4 class="modal-title" id="allNotesModalLabel">
          <i class="fa fa-list"></i> All Notes (Last Updated First)
        </h4>
      </div>
      <div class="modal-body" style="background: #f5f8fa; max-height: 70vh; overflow-y: auto;">
        <div class="form-group" id="noteModalSearchWrap" style="margin-bottom: 14px; {{ $notes->isNotEmpty() ? '' : 'display:none;' }}">
          <input type="search" id="noteModalSearch" class="form-control" placeholder="Search notes by title or text..." autocomplete="off">
        </div>

        <div id="allNotesList">
          @forelse ($notes as $note)
            @php
              $isCurrent = $activeNote && (int) $activeNote->id === (int) $note->id;
              $plainPreview = trim(html_entity_decode(strip_tags($note->content), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            @endphp
            <div class="note-modal-item {{ $isCurrent ? 'is-active-note' : '' }}" data-note-id="{{ $note->id }}" data-search="{{ strtolower(($note->title ?? 'Untitled Note') . ' ' . $plainPreview) }}">
              <div class="note-modal-item-head">
                <div>
                  <span class="note-modal-title">{{ $note->title ?: 'Untitled Note' }}</span>
                  @if ($loop->first)
                    <span class="label label-success note-latest-badge" style="margin-left: 5px;">Last Updated</span>
                  @endif
                  @if ($isCurrent)
                    <span class="label label-primary note-open-badge" style="margin-left: 4px;">Open in Editor</span>
                  @endif
                  <div>
                    <small class="text-muted">
                      <i class="fa fa-clock-o"></i>
                      Updated: {{ $note->updated_at->timezone('Asia/Kolkata')->format('d-m-Y h:i A') }}
                    </small>
                  </div>
                </div>
                <div class="note-modal-actions">
                  <a href="{{ route('admin.notes.index', ['note' => $note->id]) }}" class="btn btn-primary btn-xs note-nav-guard">
                    <i class="fa fa-pencil"></i> Open
                  </a>
                  <form method="POST" action="{{ route('admin.notes.destroy', $note) }}" onsubmit="return confirm('Delete this note?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-xs" title="Delete note">
                      <i class="fa fa-trash"></i>
                    </button>
                  </form>
                </div>
              </div>
              <div class="note-preview-content">{!! $note->content !!}</div>
            </div>
          @empty
            <p id="noteModalEmptyMsg" class="text-center text-muted" style="padding: 20px 0;">No notes saved yet.</p>
          @endforelse
          <p id="noteModalNoMatch" class="text-center text-muted" style="display: none; padding: 15px 0;">No matching notes found.</p>
        </div>
      </div>
      <div class="modal-footer">
        <a href="{{ route('admin.notes.index', ['new' => 1]) }}" class="btn btn-success pull-left note-nav-guard">
          <i class="fa fa-plus"></i> Add New Note
        </a>
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
  $(document).ready(function() {
    var csrfToken = $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}';
    var storeUrl = @json(route('admin.notes.store'));
    var currentNoteId = @json($activeNote ? $activeNote->id : null);
    var currentUpdateUrl = @json($activeNote ? route('admin.notes.update', $activeNote) : null);
    var wysiEditor = null;
    var saveTimer = null;
    var isSaving = false;
    var pendingSave = false;
    var pendingNavHref = null;
    var lastSavedTitle = ($('#noteTitle').val() || '').trim();
    var lastSavedContent = $('#noteEditor').val() || '';

    function setAutoSaveStatus(state, html) {
      $('#noteAutoSaveStatus')
        .removeClass('is-saving is-saved is-error')
        .addClass(state ? ('is-' + state) : '')
        .html(html);
    }

    function getEditorContent() {
      if (wysiEditor) {
        return wysiEditor.getValue() || '';
      }
      return $('#noteEditor').val() || '';
    }

    function hasMeaningfulText(html) {
      var temp = document.createElement('div');
      temp.innerHTML = html || '';
      var text = (temp.textContent || temp.innerText || '').replace(/\u00a0/g, ' ').trim();
      return text.length > 0;
    }

    function isDirty() {
      var currentTitle = ($('#noteTitle').val() || '').trim();
      var currentContent = getEditorContent();
      return currentTitle !== lastSavedTitle || currentContent !== lastSavedContent;
    }

    function renderModalItem(note) {
      var $item = $('<div>')
        .addClass('note-modal-item is-active-note')
        .attr('data-note-id', note.id)
        .attr('data-search', ((note.display_title || 'Untitled Note') + ' ' + (note.plain_preview || '')).toLowerCase());

      var $head = $('<div class="note-modal-item-head">');
      var $info = $('<div>');
      $info.append($('<span class="note-modal-title">').text(note.display_title || 'Untitled Note'));
      $info.append($('<span class="label label-success note-latest-badge" style="margin-left: 5px;">').text('Last Updated'));
      $info.append($('<span class="label label-primary note-open-badge" style="margin-left: 4px;">').text('Open in Editor'));
      $info.append(
        $('<div>').append(
          $('<small class="text-muted">')
            .append('<i class="fa fa-clock-o"></i> ')
            .append(document.createTextNode('Updated: ' + note.updated_at_display))
        )
      );

      var $actions = $('<div class="note-modal-actions">');
      $actions.append(
        $('<a class="btn btn-primary btn-xs note-nav-guard">')
          .attr('href', note.open_url)
          .html('<i class="fa fa-pencil"></i> Open')
      );

      var $delForm = $('<form method="POST" onsubmit="return confirm(\'Delete this note?\');">')
        .attr('action', note.delete_url)
        .append($('<input type="hidden" name="_token">').val(csrfToken))
        .append($('<input type="hidden" name="_method" value="DELETE">'))
        .append($('<button type="submit" class="btn btn-danger btn-xs" title="Delete note"><i class="fa fa-trash"></i></button>'));

      $actions.append($delForm);
      $head.append($info).append($actions);

      var $preview = $('<div class="note-preview-content">').html(note.content);
      $item.append($head).append($preview);

      return $item;
    }

    function applySavedNoteToUi(note, sentTitle, sentContent) {
      var wasNew = !currentNoteId;
      currentNoteId = note.id;
      currentUpdateUrl = note.update_url;
      lastSavedTitle = sentTitle;
      lastSavedContent = sentContent;

      $('#noteForm').attr('action', note.update_url);
      $('#noteFormMethod').val('PUT');
      $('#noteBoxTitleText').text(note.display_title);
      $('#noteModeBadge').removeClass('label-success').addClass('label-primary').text('Editing Saved Note');
      $('#noteNewHintText').hide();
      $('#noteLastUpdatedText').text(note.updated_at_display);
      $('#noteLastUpdatedWrap').show();

      $('#noteDeleteForm').attr('action', note.delete_url).show();

      // Move saved note to the top of All Notes modal
      $('#noteModalEmptyMsg').remove();
      $('#noteModalSearchWrap').show();
      $('#allNotesList .note-modal-item').removeClass('is-active-note');
      $('#allNotesList .note-latest-badge, #allNotesList .note-open-badge').remove();
      $('#allNotesList .note-modal-item[data-note-id="' + note.id + '"]').remove();
      $('#allNotesList').prepend(renderModalItem(note));
      $('#allNotesCount').text($('#allNotesList .note-modal-item').length);

      if (wasNew && window.history && window.history.replaceState) {
        window.history.replaceState({}, '', note.open_url);
      }

      setAutoSaveStatus('saved', '<i class="fa fa-check-circle"></i> Saved at ' + note.updated_at_display);
    }

    function performAutoSave(onDone) {
      if (saveTimer) {
        clearTimeout(saveTimer);
        saveTimer = null;
      }

      var title = ($('#noteTitle').val() || '').trim();
      var content = getEditorContent();

      if (!hasMeaningfulText(content)) {
        if (!currentNoteId) {
          setAutoSaveStatus('', '<i class="fa fa-pencil"></i> Type note details to auto-save');
        } else {
          setAutoSaveStatus('error', '<i class="fa fa-exclamation-circle"></i> Note content cannot be empty');
        }
        if (typeof onDone === 'function') {
          onDone();
        }
        return;
      }

      if (!isDirty()) {
        if (typeof onDone === 'function') {
          onDone();
        }
        return;
      }

      if (isSaving) {
        pendingSave = true;
        return;
      }

      isSaving = true;
      pendingSave = false;
      setAutoSaveStatus('saving', '<i class="fa fa-spinner fa-spin"></i> Saving...');

      var url = currentNoteId ? currentUpdateUrl : storeUrl;
      var payload = {
        _token: csrfToken,
        title: title,
        content: content
      };
      if (currentNoteId) {
        payload._method = 'PUT';
      }

      $.ajax({
        url: url,
        type: 'POST',
        headers: {
          'Accept': 'application/json'
        },
        data: payload,
        success: function(response) {
          if (response && response.note) {
            applySavedNoteToUi(response.note, title, content);
          }
        },
        error: function(xhr) {
          if (xhr.status === 419) {
            setAutoSaveStatus('error', '<i class="fa fa-exclamation-circle"></i> Session expired. Refresh page.');
          } else {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Auto-save failed';
            setAutoSaveStatus('error', '<i class="fa fa-exclamation-circle"></i> ' + msg);
          }
        },
        complete: function() {
          isSaving = false;
          if (pendingSave) {
            pendingSave = false;
            performAutoSave(onDone);
            return;
          }
          if (pendingNavHref) {
            var targetHref = pendingNavHref;
            pendingNavHref = null;
            window.location.href = targetHref;
            return;
          }
          if (typeof onDone === 'function') {
            onDone();
          }
        }
      });
    }

    function scheduleAutoSave() {
      if (!isDirty()) {
        return;
      }
      if (!hasMeaningfulText(getEditorContent()) && !currentNoteId) {
        setAutoSaveStatus('', '<i class="fa fa-pencil"></i> Type note details to auto-save');
        return;
      }
      setAutoSaveStatus('saving', '<i class="fa fa-ellipsis-h"></i> Typing...');
      if (saveTimer) {
        clearTimeout(saveTimer);
      }
      saveTimer = setTimeout(function() {
        performAutoSave();
      }, 700);
    }

    $('#noteEditor').wysihtml5({
      toolbar: {
        fa: true,
        'font-styles': true,
        'emphasis': true,
        'lists': true,
        'html': false,
        'link': true,
        'image': false,
        'blockquote': true
      },
      events: {
        load: function() {
          wysiEditor = this;
          lastSavedContent = getEditorContent();
          if (wysiEditor.composer && wysiEditor.composer.element) {
            $(wysiEditor.composer.element).on('input keyup paste cut', scheduleAutoSave);
          }
          wysiEditor.on('interaction', scheduleAutoSave);
          wysiEditor.on('change', scheduleAutoSave);
          wysiEditor.on('blur', function() {
            if (saveTimer || isDirty()) {
              performAutoSave();
            }
          });
        }
      }
    });

    $('#noteTitle').on('input', scheduleAutoSave);
    $('#noteTitle').on('blur', function() {
      if (saveTimer || isDirty()) {
        performAutoSave();
      }
    });

    $('#noteForm').on('submit', function(e) {
      e.preventDefault();
      performAutoSave();
    });

    $(document).on('click', '.note-nav-guard', function(e) {
      var href = $(this).attr('href');
      if (!href) {
        return;
      }
      if (isSaving || saveTimer || (isDirty() && hasMeaningfulText(getEditorContent()))) {
        e.preventDefault();
        pendingNavHref = href;
        performAutoSave(function() {
          if (pendingNavHref) {
            var nextUrl = pendingNavHref;
            pendingNavHref = null;
            window.location.href = nextUrl;
          }
        });
      }
    });

    $('#noteModalSearch').on('input', function() {
      var term = ($(this).val() || '').toLowerCase().trim();
      var visibleCount = 0;

      $('#allNotesList .note-modal-item').each(function() {
        var haystack = String($(this).data('search') || '');
        var matches = term === '' || haystack.indexOf(term) !== -1;
        $(this).toggle(matches);
        if (matches) {
          visibleCount++;
        }
      });

      $('#noteModalNoMatch').toggle(visibleCount === 0 && $('#allNotesList .note-modal-item').length > 0);
    });
  });
</script>
@endsection
