{{--
    Guided Builder — stage/task sidebar (Phase 3.2: layout foundation).

    This partial WRAPS the canonical editor tab buttons; it never duplicates them.
    Every <button> keeps its original data-editor-tab, aria-controls, label and
    text, so the existing editor script (`[data-editor-tab]` click handler in
    editor.blade.php) stays the single navigation mechanism. No new handler,
    no new state, no new endpoint and no new save path.

    Variables:
      $guide    array  App\Support\GuidedBuilderManifest::for($invitation)
      $tabIndex array  legacy tab id => ['index' => int, 'label' => string, 'section' => string]

    Optional:
      $stageNote string|null  extra line rendered under the stage list
      $showTools bool         render the editor quick links (static variant only)
--}}
@php
    $tasksById = collect($guide['tasks'] ?? [])->keyBy('id');
    $statusLabels = [
        \App\Support\GuidedBuilderManifest::TASK_REQUIRED => 'Wajib',
        \App\Support\GuidedBuilderManifest::TASK_RECOMMENDED => 'Disarankan',
        \App\Support\GuidedBuilderManifest::TASK_OPTIONAL => 'Opsional',
    ];
    $stageNote = $stageNote ?? null;
    $showTools = $showTools ?? true;
@endphp
<aside class="editor-tabs" aria-label="Bagian editor">
    <nav class="guided-stages" aria-label="Tahap Guided Builder">
        @foreach($guide['steps'] ?? [] as $step)
            @php
                $stageTaskIds = $step['tasks'] ?? [];
                $stageTabIds = array_values(array_filter(
                    array_keys($guide['tabs'] ?? [], $step['id'], true),
                    fn ($tabId) => isset($tabIndex[$tabId])
                ));
            @endphp
            <details class="guided-stage" data-guide-stage="{{ $step['id'] }}" open>
                <summary class="guided-stage-head">
                    <span class="guided-stage-number">{{ $loop->iteration }}</span>
                    <span class="guided-stage-title">{{ $step['title'] }}</span>
                </summary>
                @if(! empty($step['hint']))
                    <p class="guided-stage-hint">{{ $step['hint'] }}</p>
                @endif
                @if($stageTaskIds !== [])
                    <ul class="guided-stage-tasks">
                        @foreach($stageTaskIds as $taskId)
                            @php $task = $tasksById[$taskId] ?? null; @endphp
                            @if($task)
                                <li class="guided-task{{ ($task['completed'] ?? false) ? ' is-done' : '' }}" data-guide-task="{{ $task['id'] }}" data-guide-done="{{ ($task['completed'] ?? false) ? 'true' : 'false' }}">
                                    <span class="guided-task-id">{{ $task['id'] }}</span>
                                    <span class="guided-task-label">{{ $task['label'] }}</span>
                                    <span class="guided-task-status" data-guide-level="{{ $task['status'] }}">{{ $statusLabels[$task['status']] ?? $task['status'] }}</span>
                                    <span class="guided-task-check" aria-hidden="true">{{ ($task['completed'] ?? false) ? '✓' : '○' }}</span>
                                    <span class="visually-hidden">{{ ($task['completed'] ?? false) ? 'sudah selesai' : 'belum selesai' }}</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
                @if($stageTabIds !== [])
                    <div class="guided-stage-tabs">
                        @foreach($stageTabIds as $tabId)
                            @php $tab = $tabIndex[$tabId]; @endphp
                            <button type="button" class="{{ $tab['index'] === 0 ? 'active' : '' }}" data-editor-tab="{{ $tab['index'] }}" aria-controls="{{ $tab['section'] }}"><span>{{ $tab['index'] + 1 }}</span>{{ $tab['label'] }}</button>
                        @endforeach
                    </div>
                @endif
            </details>
        @endforeach
    </nav>
    @if($stageNote)
        <p class="small text-muted px-3">{{ $stageNote }}</p>
    @endif
    @if($showTools)
        <div class="editor-tools-links">
            <a href="{{ route('invitation.guests.index', $invitation) }}">Kelola tamu <i class="bi bi-arrow-up-right"></i></a>
            <a href="{{ route('invitation.rsvps.index', $invitation) }}">Rekap RSVP <i class="bi bi-arrow-up-right"></i></a>
            <a href="{{ route('invitation.wishes.index', $invitation) }}">Moderasi ucapan <i class="bi bi-arrow-up-right"></i></a>
        </div>
    @endif
</aside>