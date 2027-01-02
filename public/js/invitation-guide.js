/*
 * Guided Builder — interactive tutorial engine (Phase 3.3).
 *
 * Layered on top of the Phase 3.2 layout foundation:
 * - the 16 canonical `[data-editor-tab]` buttons stay the ONLY navigation
 *   mechanism; this script only calls `.click()` on them;
 * - no request, no save path, no payload, no validation and no publishing rule
 *   is changed or duplicated here;
 * - no task completion, no progress percentage and no publish readiness is
 *   computed or stored — those belong to Phase 3.4;
 * - everything is an IIFE: if `#guidedBuilder` is missing the script exits and
 *   the editor keeps working.
 *
 * Persisted UI state (localStorage key `elea.guide.{invitationId}`):
 *   { version: 1, mode: 'guided'|'free', activeTaskId: string|null,
 *     skipped: string[], seen: boolean }
 * Never stored: invitation content, guest data, completion flags, percentages.
 */
(function () {
    'use strict';

    if (typeof window === 'undefined' || typeof document === 'undefined') return;

    var STORAGE_PREFIX = 'elea.guide.';
    var STORAGE_VERSION = 1;
    var MODE_GUIDED = 'guided';
    var MODE_FREE = 'free';
    var TASK_STATUSES = ['required', 'recommended', 'optional'];
    var STATUS_LABELS = {
        required: 'Wajib',
        recommended: 'Disarankan',
        optional: 'Opsional'
    };
    var TASK_ID_PATTERN = /^[A-Za-z0-9.]+$/;
    // Phase 3.5: at or below this viewport width the popover docks as a bottom
    // sheet and the stage rail keeps a single stage open (audit §16).
    var SHEET_MAX_WIDTH = 767;

    function isPlainObject(value) {
        return typeof value === 'object' && value !== null && !Array.isArray(value);
    }

    /** Non-negative integer (progress counters, percent). */
    function isCount(value) {
        return typeof value === 'number' && isFinite(value) && value >= 0 && Math.floor(value) === value;
    }

    /** localStorage key for one invitation (`elea.guide.{invitationId}`). */
    function storageKeyFor(invitationId) {
        return STORAGE_PREFIX + (invitationId == null ? '' : String(invitationId));
    }

    /** Own-property lookup that also survives missing/null maps. */
    function own(map, key) {
        return isPlainObject(map) && Object.prototype.hasOwnProperty.call(map, key);
    }

    /**
     * Validate and normalise the embedded manifest.
     *
     * Returns null when the payload is unusable so the caller can stay inert.
     * Never throws and never evaluates manifest content.
     */
    function parseManifest(text) {
        if (typeof text !== 'string' || text.trim() === '') return null;

        var raw;
        try {
            raw = JSON.parse(text);
        } catch (error) {
            return null;
        }

        if (!isPlainObject(raw)) return null;
        if (raw.variant !== 'static' && raw.variant !== 'dynamic') return null;
        if (!Array.isArray(raw.steps) || !Array.isArray(raw.tasks)) return null;
        if (!isPlainObject(raw.tabs)) return null;

        var tasks = {};
        raw.tasks.forEach(function (task) {
            if (!isPlainObject(task)) return;
            if (typeof task.id !== 'string' || !TASK_ID_PATTERN.test(task.id)) return;
            if (typeof task.step !== 'string' || task.step === '') return;
            if (typeof task.label !== 'string' || task.label === '') return;
            if (TASK_STATUSES.indexOf(task.status) === -1) return;

            // A task may legitimately have no destination tab (Varian B, task B.3).
            var tab = typeof task.tab === 'string' && task.tab !== '' ? task.tab : null;
            if (tab !== null && !own(raw.tabs, tab)) return;

            tasks[task.id] = {
                id: task.id,
                step: task.step,
                tab: tab,
                label: task.label,
                status: task.status,
                message: typeof task.message === 'string' ? task.message : '',
                // Server-evaluated completion (Phase 3.4). Never recomputed here.
                completed: task.completed === true
            };
        });

        var steps = [];
        var order = [];
        raw.steps.forEach(function (step) {
            if (!isPlainObject(step)) return;
            if (typeof step.id !== 'string' || step.id === '') return;
            if (typeof step.title !== 'string' || step.title === '') return;

            var stepTasks = [];
            (Array.isArray(step.tasks) ? step.tasks : []).forEach(function (taskId) {
                if (typeof taskId !== 'string' || !own(tasks, taskId)) return;
                if (order.indexOf(taskId) !== -1) return;
                stepTasks.push(taskId);
                order.push(taskId);
            });

            steps.push({
                id: step.id,
                title: step.title,
                tasks: stepTasks,
                hint: typeof step.hint === 'string' ? step.hint : ''
            });
        });

        if (steps.length === 0 || order.length === 0) return null;

        // Server-evaluated progress summary (Phase 3.4). Absent or malformed
        // values simply disable the progress UI — nothing is inferred locally.
        var progress = null;
        if (isPlainObject(raw.progress)
            && isCount(raw.progress.required)
            && isCount(raw.progress.recommended)
            && isCount(raw.progress.completed)
            && isCount(raw.progress.total)
            && isCount(raw.progress.percent)) {
            progress = {
                required: raw.progress.required,
                requiredCompleted: isCount(raw.progress.requiredCompleted) ? raw.progress.requiredCompleted : 0,
                recommended: raw.progress.recommended,
                recommendedCompleted: isCount(raw.progress.recommendedCompleted) ? raw.progress.recommendedCompleted : 0,
                completed: raw.progress.completed,
                total: raw.progress.total,
                percent: Math.max(0, Math.min(100, raw.progress.percent))
            };
        }

        return {
            variant: raw.variant,
            steps: steps,
            tasks: tasks,
            order: order,
            progress: progress,
            contentReady: raw.contentReady === true
        };
    }

    /**
     * Validate persisted UI state.
     *
     * Unknown properties are dropped, unknown task ids are rejected and any
     * schema version other than 1 invalidates the whole record.
     */
    function normalizeStoredState(raw, tasks) {
        if (!isPlainObject(raw)) return null;
        if (raw.version !== STORAGE_VERSION) return null;

        var activeTaskId = null;
        if (typeof raw.activeTaskId === 'string' && own(tasks, raw.activeTaskId)) {
            activeTaskId = raw.activeTaskId;
        }

        var skipped = [];
        if (Array.isArray(raw.skipped)) {
            raw.skipped.forEach(function (taskId) {
                if (typeof taskId !== 'string' || !own(tasks, taskId)) return;
                if (skipped.indexOf(taskId) !== -1) return;
                skipped.push(taskId);
            });
        }

        return {
            version: STORAGE_VERSION,
            mode: raw.mode === MODE_FREE ? MODE_FREE : MODE_GUIDED,
            activeTaskId: activeTaskId,
            skipped: skipped,
            seen: raw.seen === true
        };
    }

    // Read-only surface for QA/debugging: pure helpers only, no side effects.
    window.EleaGuidedBuilder = {
        version: STORAGE_VERSION,
        storageKeyFor: storageKeyFor,
        parseManifest: parseManifest,
        normalizeStoredState: normalizeStoredState
    };

    var root = document.getElementById('guidedBuilder');
    if (!root) return; // safe exit — the editor works without the tutorial engine

    var invitationId = root.getAttribute('data-guide-invitation-id') || '';
    var guide = parseManifest(root.getAttribute('data-guide-manifest'));
    var taskOrder = guide ? guide.order : [];
    var guideAvailable = !!guide && taskOrder.length > 0;

    var storageReadable = true;

    function readStoredRaw() {
        if (!storageReadable || invitationId === '') return null;
        try {
            return window.localStorage.getItem(storageKeyFor(invitationId));
        } catch (error) {
            storageReadable = false;
            return null;
        }
    }

    function parseStoredRaw(text) {
        if (typeof text !== 'string' || text === '') return null;
        try {
            return JSON.parse(text);
        } catch (error) {
            return null;
        }
    }

    /** Persist UI state only (mode/position/skipped/seen) — never content. */
    function persist() {
        if (!storageReadable || invitationId === '') return;
        try {
            window.localStorage.setItem(storageKeyFor(invitationId), JSON.stringify({
                version: STORAGE_VERSION,
                mode: state.mode,
                activeTaskId: state.activeTaskId,
                skipped: state.skipped.slice(),
                seen: state.seen
            }));
        } catch (error) {
            storageReadable = false; // keep working in-memory, editor unaffected
        }
    }

    var state = {
        activeStepId: null,
        activeTaskId: null,
        mode: MODE_GUIDED,
        openAccordions: [],
        spotlightEl: null,
        skipped: [],
        seen: false
    };

    var popover = null;
    var popoverStatus = '';
    var lastFocused = null;
    var saveSequence = 0;
    var lastAppliedSequence = 0;

    var launchButton = root.querySelector('[data-guide-launch]');
    var launchLabel = root.querySelector('[data-guide-launch-label]');
    var modeButton = root.querySelector('[data-guide-mode]');
    var progressRoot = root.querySelector('[data-guide-progress]');

    // ---- manifest lookups (all ids are validated against the manifest first) ----

    function taskById(taskId) {
        return guide && own(guide.tasks, taskId) ? guide.tasks[taskId] : null;
    }

    function stepById(stepId) {
        if (!guide) return null;
        for (var i = 0; i < guide.steps.length; i += 1) {
            if (guide.steps[i].id === stepId) return guide.steps[i];
        }
        return null;
    }

    function stepPosition(stepId) {
        if (!guide) return -1;
        for (var i = 0; i < guide.steps.length; i += 1) {
            if (guide.steps[i].id === stepId) return i;
        }
        return -1;
    }

    // ---- canonical navigation: the existing tab buttons stay the only switch ----

    function findEditorSection(tabId) {
        if (typeof tabId !== 'string' || tabId === '') return null;
        var forms = root.querySelectorAll('[data-editor-form]');
        for (var i = 0; i < forms.length; i += 1) {
            if (forms[i].getAttribute('data-tab') === tabId) {
                return forms[i].closest('[data-editor-content]');
            }
        }
        return null;
    }

    function findCanonicalTabButton(tabId) {
        var section = findEditorSection(tabId);
        if (!section) return null;
        var index = section.getAttribute('data-editor-content');
        if (typeof index !== 'string' || index === '') return null;
        var buttons = root.querySelectorAll('[data-editor-tab]');
        for (var i = 0; i < buttons.length; i += 1) {
            if (buttons[i].getAttribute('data-editor-tab') === index) return buttons[i];
        }
        return null;
    }

    /** Trigger the existing editor handler; never re-implement tab switching. */
    function activateTab(tabId) {
        var button = findCanonicalTabButton(tabId);
        if (!button) return false;
        if (!button.classList.contains('active')) button.click();
        return true;
    }

    function findTaskItem(taskId) {
        if (typeof taskId !== 'string' || taskId === '') return null;
        var items = root.querySelectorAll('[data-guide-task]');
        for (var i = 0; i < items.length; i += 1) {
            if (items[i].getAttribute('data-guide-task') === taskId) return items[i];
        }
        return null;
    }

    /** Stage element for a manifest step id (compared, never used as a selector). */
    function findStage(stepId) {
        if (typeof stepId !== 'string' || stepId === '') return null;
        var stages = root.querySelectorAll('.guided-stage');
        for (var i = 0; i < stages.length; i += 1) {
            if (stages[i].getAttribute('data-guide-stage') === stepId) return stages[i];
        }
        return null;
    }

    /** True on tablet/mobile widths, where the popover is a bottom sheet. */
    function prefersSheet() {
        return (window.innerWidth || 1024) <= SHEET_MAX_WIDTH;
    }

    // ---- server-evaluated completion + progress (Phase 3.4) ----

    /** Completion always comes from the manifest; the client never decides it. */
    function taskCompleted(taskId) {
        var task = taskById(taskId);
        return !!task && task.completed === true;
    }

    /** "Lanjut" is gated only for an incomplete required task (audit §13.3). */
    function nextBlocked(taskId) {
        var task = taskById(taskId);
        return !!task && task.status === 'required' && task.completed !== true;
    }

    /** Render the server-provided progress summary (no local calculation). */
    function renderProgress() {
        if (!progressRoot) return;

        var summary = guide ? guide.progress : null;
        if (!summary) {
            progressRoot.hidden = true;
            return;
        }

        progressRoot.hidden = false;
        setText(progressRoot.querySelector('[data-guide-progress-percent]'), summary.percent + '%');
        setText(progressRoot.querySelector('[data-guide-progress-counts]'),
            summary.completed + '/' + summary.total + ' tugas inti selesai');

        var bar = progressRoot.querySelector('[data-guide-progress-bar]');
        if (bar) {
            bar.setAttribute('aria-valuenow', String(summary.percent));
            bar.setAttribute('aria-valuetext',
                summary.completed + ' dari ' + summary.total + ' tugas inti selesai');
        }

        var fill = progressRoot.querySelector('[data-guide-progress-fill]');
        if (fill) fill.style.width = summary.percent + '%';

        var ready = progressRoot.querySelector('[data-guide-readiness]');
        if (ready) {
            var isReady = guide.contentReady === true;
            ready.classList.toggle('is-ready', isReady);
            setText(ready, isReady
                ? '\u2713 Konten wajib sudah lengkap. Publikasi tetap diperiksa server.'
                : '\u25CB Konten wajib belum lengkap ('
                    + summary.requiredCompleted + '/' + summary.required + ').');
        }
    }

    // ---- popover: created once, unique ids, text written with textContent ----

    function makeActionButton(attribute, label) {
        var button = document.createElement('button');
        button.type = 'button';
        button.setAttribute(attribute, '');
        button.textContent = label;
        return button;
    }

    function ensurePopover() {
        if (popover) return popover;
        var existing = root.querySelector('[data-guide-popover]');
        if (existing) {
            popover = existing;
            return popover;
        }

        var node = document.createElement('div');
        node.className = 'guide-popover';
        node.setAttribute('data-guide-popover', '');
        node.setAttribute('role', 'dialog');
        node.setAttribute('aria-modal', 'false');
        node.setAttribute('aria-labelledby', 'guidePopoverTitle');
        node.setAttribute('aria-describedby', 'guidePopoverBody');
        node.hidden = true;

        var eyebrow = document.createElement('p');
        eyebrow.className = 'guide-popover-eyebrow';
        eyebrow.setAttribute('data-guide-popover-eyebrow', '');

        var title = document.createElement('h2');
        title.className = 'guide-popover-title';
        title.id = 'guidePopoverTitle';
        title.setAttribute('data-guide-popover-title', '');

        var body = document.createElement('p');
        body.className = 'guide-popover-body';
        body.id = 'guidePopoverBody';
        body.setAttribute('data-guide-popover-body', '');

        var status = document.createElement('p');
        status.className = 'guide-popover-status';
        status.setAttribute('data-guide-popover-status', '');
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');

        // Phase 3.4: completion state + gate explanation for required tasks.
        var gate = document.createElement('p');
        gate.className = 'guide-popover-gate';
        gate.id = 'guidePopoverGate';
        gate.setAttribute('data-guide-popover-gate', '');

        var actions = document.createElement('div');
        actions.className = 'guide-popover-actions';

        var prevButton = makeActionButton('data-guide-prev', 'Kembali');
        var skipButton = makeActionButton('data-guide-skip', 'Lewati');
        var nextButton = makeActionButton('data-guide-next', 'Lanjut');
        var finishButton = makeActionButton('data-guide-finish', 'Akhiri Tutorial');
        prevButton.addEventListener('click', function () { prev(); });
        skipButton.addEventListener('click', function () { skip(state.activeTaskId); });
        nextButton.addEventListener('click', function () { next(); });
        finishButton.addEventListener('click', finish);

        actions.appendChild(prevButton);
        actions.appendChild(skipButton);
        actions.appendChild(nextButton);
        actions.appendChild(finishButton);

        node.appendChild(eyebrow);
        node.appendChild(title);
        node.appendChild(body);
        node.appendChild(gate);
        node.appendChild(status);
        node.appendChild(actions);

        root.appendChild(node);
        popover = node;
        return popover;
    }

    function setText(node, text) {
        if (node) node.textContent = text;
    }

    function renderControls() {
        if (!launchButton || !modeButton) return;
        var guided = state.mode === MODE_GUIDED && guideAvailable;
        var showLauncher = !guided || !state.activeTaskId;

        launchButton.hidden = !guideAvailable || !showLauncher;
        modeButton.hidden = !guideAvailable || !guided;
        launchButton.setAttribute('aria-pressed', 'false');
        modeButton.setAttribute('aria-pressed', guided ? 'true' : 'false');
        setText(launchLabel, state.seen || state.activeTaskId ? 'Lanjutkan Panduan' : 'Mulai Panduan');
    }

    function renderActiveTask() {
        var items = root.querySelectorAll('[data-guide-task]');
        for (var i = 0; i < items.length; i += 1) {
            var taskId = items[i].getAttribute('data-guide-task');
            var isActive = state.activeTaskId !== null && taskId === state.activeTaskId;

            items[i].classList.toggle('is-active', isActive);
            if (isActive) items[i].setAttribute('aria-current', 'true');
            else items[i].removeAttribute('aria-current');

            // Server-evaluated completion; skipped tasks are never shown as done.
            var done = taskCompleted(taskId);
            items[i].classList.toggle('is-done', done);
            items[i].setAttribute('data-guide-done', done ? 'true' : 'false');
        }
    }

    /** Highlight the live editor control with a class only — never inline styles. */
    function applySpotlight() {
        if (state.spotlightEl) {
            state.spotlightEl.classList.remove('guide-target');
            state.spotlightEl = null;
        }
        if (state.mode !== MODE_GUIDED || !state.activeTaskId) return null;

        var task = taskById(state.activeTaskId);
        if (!task) return null;

        var target = null;
        if (task.tab) {
            var section = findEditorSection(task.tab);
            if (section) target = section.querySelector('fieldset.editor-fieldset') || section;
        }
        if (!target) target = findTaskItem(task.id);
        if (!target) return null;

        target.classList.add('guide-target');
        state.spotlightEl = target;
        return target;
    }

    function positionPopover(target) {
        if (!popover || popover.hidden) return;

        if (target && typeof target.scrollIntoView === 'function') {
            target.scrollIntoView({ block: 'center', inline: 'nearest' });
        }

        // Tablet/mobile: the popover is a CSS bottom sheet (audit §16); drop the
        // inline coordinates so the stylesheet can dock it.
        if (prefersSheet()) {
            popover.style.left = '';
            popover.style.top = '';
            return;
        }

        var margin = 8;
        var width = popover.offsetWidth || 300;
        var height = popover.offsetHeight || 170;
        var viewportWidth = window.innerWidth || 1024;
        var viewportHeight = window.innerHeight || 768;
        var rect = target && typeof target.getBoundingClientRect === 'function'
            ? target.getBoundingClientRect()
            : null;

        var left;
        var top;
        if (rect) {
            left = Math.min(Math.max(rect.left, margin), Math.max(margin, viewportWidth - width - margin));
            top = rect.bottom + margin;
            if (top + height > viewportHeight - margin) {
                top = Math.max(margin, rect.top - height - margin);
            }
        } else {
            left = Math.max(margin, viewportWidth - width - margin);
            top = margin + 56;
        }

        popover.style.left = Math.round(left) + 'px';
        popover.style.top = Math.round(top) + 'px';
    }

    function renderPopover(target) {
        var task = state.activeTaskId ? taskById(state.activeTaskId) : null;
        if (state.mode !== MODE_GUIDED || !task) {
            if (popover) popover.hidden = true;
            return;
        }

        var node = ensurePopover();
        node.hidden = false;

        var position = taskOrder.indexOf(task.id);
        var stepIndex = stepPosition(task.step);
        var step = stepById(task.step);
        var completion = task.completed === true ? 'Selesai' : 'Belum selesai';
        var eyebrow = 'Tahap ' + (stepIndex + 1) + ' dari ' + guide.steps.length
            + ' · ' + (step ? step.title : '')
            + (STATUS_LABELS[task.status] ? ' · ' + STATUS_LABELS[task.status] : '')
            + ' · ' + completion;

        setText(node.querySelector('[data-guide-popover-eyebrow]'), eyebrow);
        setText(node.querySelector('[data-guide-popover-title]'), task.label);
        setText(node.querySelector('[data-guide-popover-body]'),
            task.message || 'Lengkapi bagian ini, lalu lanjutkan ke tugas berikutnya.');
        setText(node.querySelector('[data-guide-popover-status]'), popoverStatus);

        var blocked = nextBlocked(task.id);
        var gate = node.querySelector('[data-guide-popover-gate]');
        setText(gate, blocked
            ? 'Tugas wajib ini belum selesai. Lengkapi dulu, atau tekan Lewati untuk pindah tanpa menandainya selesai.'
            : '');

        var prevButton = node.querySelector('[data-guide-prev]');
        var nextButton = node.querySelector('[data-guide-next]');
        if (prevButton) prevButton.hidden = position <= 0;
        if (nextButton) {
            nextButton.hidden = position < 0 || position >= taskOrder.length - 1;
            nextButton.disabled = blocked;
            if (blocked) nextButton.setAttribute('aria-describedby', 'guidePopoverGate');
            else nextButton.removeAttribute('aria-describedby');
        }

        positionPopover(target);
    }

    function render() {
        root.setAttribute('data-guide-mode', state.mode);
        renderControls();
        renderProgress();
        renderActiveTask();
        var target = applySpotlight();
        renderPopover(target);
    }

    // ---- state machine actions (§17.5) ----

    function firstPendingTask() {
        for (var i = 0; i < taskOrder.length; i += 1) {
            if (state.skipped.indexOf(taskOrder[i]) === -1) return taskOrder[i];
        }
        return taskOrder.length > 0 ? taskOrder[0] : null;
    }

    function rememberFocus() {
        var active = document.activeElement;
        lastFocused = active && active !== document.body ? active : null;
    }

    function restoreFocus() {
        if (!popover || !popover.contains(document.activeElement)) return;
        var target = lastFocused && document.contains(lastFocused) ? lastFocused : launchButton;
        if (target && typeof target.focus === 'function') target.focus();
    }

    /** start: enter guided mode at the stored position or at the first open task. */
    function start() {
        if (!guideAvailable) return;

        state.mode = MODE_GUIDED;
        state.seen = true;

        var taskId = state.activeTaskId && taskById(state.activeTaskId)
            ? state.activeTaskId
            : firstPendingTask();
        if (!taskId) {
            render();
            return;
        }
        goTo(taskId);
    }

    /** goTo: select a task, trigger its canonical tab and re-render. */
    function goTo(taskId) {
        var task = taskById(taskId);
        if (!task) return false;

        rememberFocus();
        state.activeTaskId = task.id;
        state.activeStepId = task.step;
        popoverStatus = '';

        // Keep the stage that owns this task open so its canonical tab button is
        // visible on the compact stage rail (no effect on desktop: stages start open).
        var stage = findStage(task.step);
        if (stage && !stage.open) stage.open = true;

        // Varian B task B.3 has no destination tab: never try to activate one.
        if (task.tab) activateTab(task.tab);

        render();
        persist();
        return true;
    }

    /**
     * next: move to the following task.
     *
     * Phase 3.4 gates only the "Lanjut" button, and only for an incomplete
     * REQUIRED task (audit §13.3). Recommended/optional tasks are navigable, and
     * "Lewati" stays available for required tasks without marking them complete.
     */
    function next() {
        var position = taskOrder.indexOf(state.activeTaskId);
        if (position === -1) {
            start();
            return false;
        }
        if (nextBlocked(state.activeTaskId)) {
            popoverStatus = 'Tugas wajib ini belum selesai. Lengkapi dulu atau tekan Lewati.';
            render();
            return false;
        }

        var nextId = taskOrder[position + 1];
        return nextId ? goTo(nextId) : false;
    }

    function prev() {
        var position = taskOrder.indexOf(state.activeTaskId);
        if (position <= 0) return false;
        return goTo(taskOrder[position - 1]);
    }

    /** skip: UI-only marker; skipping never completes a task (audit §13.4). */
    function skip(taskId) {
        var id = taskId || state.activeTaskId;
        if (!taskById(id)) return false;
        if (state.skipped.indexOf(id) === -1) state.skipped.push(id);

        var position = taskOrder.indexOf(id);
        var nextId = position >= 0 ? taskOrder[position + 1] : null;
        if (nextId) return goTo(nextId);

        persist();
        render();
        return false;
    }

    /**
     * finish: leave guided mode.
     *
     * This is NOT "tutorial completed" (audit §13.5): the position is kept so the
     * user can resume later, and no completion flag is written anywhere.
     */
    function finish() {
        state.mode = MODE_FREE;
        render();
        restoreFocus();
        persist();
    }

    /**
     * onSaved: react to a confirmed save with UI feedback and progress refresh (B1).
     *
     * The save response carries server-evaluated `progress` and `contentReady`.
     * Only apply when the response is current (sequence guard) and the save
     * succeeded. Never fabricate completion state locally.
     */
    function onSaved(detail) {
        if (state.mode !== MODE_GUIDED || !state.activeTaskId) return;
        if (!detail || detail.saved !== true) return;

        // Prevent stale or out-of-order autosave responses from overwriting newer progress.
        var sequence = typeof detail.sequence === 'number' ? detail.sequence : 0;
        if (sequence < lastAppliedSequence) return;
        if (sequence > 0) lastAppliedSequence = sequence;

        var task = taskById(state.activeTaskId);
        if (!task) return;

        var tab = typeof detail.tab === 'string' ? detail.tab : '';

        // Apply server-evaluated progress from the save response (B1).
        if (detail.progress && isPlainObject(detail.progress)) {
            guide.progress = {
                required: isCount(detail.progress.required) ? detail.progress.required : 0,
                requiredCompleted: isCount(detail.progress.requiredCompleted)
                    ? detail.progress.requiredCompleted
                    : 0,
                recommended: isCount(detail.progress.recommended) ? detail.progress.recommended : 0,
                recommendedCompleted: isCount(detail.progress.recommendedCompleted)
                    ? detail.progress.recommendedCompleted
                    : 0,
                completed: isCount(detail.progress.completed) ? detail.progress.completed : 0,
                total: isCount(detail.progress.total) ? detail.progress.total : 0,
                percent: isCount(detail.progress.percent)
                    ? Math.max(0, Math.min(100, detail.progress.percent))
                    : 0,
            };
            if (typeof detail.contentReady === 'boolean') {
                guide.contentReady = detail.contentReady;
            }
            renderProgress();
        }

        // Phase 4.1: synchronize authoritative task completion states from the
        // server so checkmarks, the "Lanjut" gate and popover stay current.
        if (detail.taskCompletion && isPlainObject(detail.taskCompletion)) {
            Object.keys(detail.taskCompletion).forEach(function (taskId) {
                var task = taskById(taskId);
                if (!task) return;
                task.completed = detail.taskCompletion[taskId] === true;
            });
        }

        // Re-render everything that depends on completion state: progress bar,
        // task checkmarks, active step presentation and "Lanjut" button gate.
        renderProgress();
        renderActiveTask();
        if (popover && !popover.hidden) renderPopover();

        popoverStatus = task.tab && tab === task.tab
            ? 'Perubahan pada bagian ini tersimpan. Progres diperbarui.'
            : 'Perubahan tersimpan. Progres diperbarui.';

        if (popover && !popover.hidden) {
            setText(popover.querySelector('[data-guide-popover-status]'), popoverStatus);
        }
    }

    // ---- event wiring and bootstrap ----

    function mayDismissFrom(target) {
        if (popover && popover.contains(target)) return true;
        if (target === document.body) return true;
        var tag = typeof target.tagName === 'string' ? target.tagName.toLowerCase() : '';
        return ['input', 'textarea', 'select'].indexOf(tag) === -1;
    }

    function syncOpenAccordions(event) {
        var stages = root.querySelectorAll('.guided-stage[open]');
        state.openAccordions = [];
        for (var i = 0; i < stages.length; i += 1) {
            var stageId = stages[i].getAttribute('data-guide-stage');
            if (stageId) state.openAccordions.push(stageId);
        }

        // Audit §16: on the compact stage rail only one stage stays open.
        if (!prefersSheet() || !event || !event.target || typeof event.target.matches !== 'function') return;
        if (!event.target.matches('.guided-stage[open]')) return;

        var openStages = root.querySelectorAll('.guided-stage[open]');
        for (var j = 0; j < openStages.length; j += 1) {
            if (openStages[j] !== event.target) openStages[j].open = false;
        }
    }

    function onViewportChange() {
        if (!popover || popover.hidden) return;
        positionPopover(state.spotlightEl);
    }

    function bindEvents() {
        if (launchButton) launchButton.addEventListener('click', start);
        if (modeButton) modeButton.addEventListener('click', finish);

        // Save feedback only: the editor dispatches this after a confirmed save.
        document.addEventListener('editor:saved', function (event) {
            onSaved(event && event.detail ? event.detail : null);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            if (state.mode !== MODE_GUIDED || !state.activeTaskId) return;
            if (!mayDismissFrom(event.target)) return;
            event.preventDefault();
            finish();
        });

        window.addEventListener('resize', onViewportChange);
        window.addEventListener('scroll', onViewportChange, true);
        root.addEventListener('toggle', syncOpenAccordions, true);
    }

    // ---- bootstrap ----

    var stored = normalizeStoredState(parseStoredRaw(readStoredRaw()), guideAvailable ? guide.tasks : null);

    if (!storageReadable) {
        // Persistence unavailable/blocked: fall back to free mode, never break the editor.
        state.mode = MODE_FREE;
    } else if (stored) {
        state.mode = stored.mode;
        state.activeTaskId = stored.activeTaskId;
        state.skipped = stored.skipped;
        state.seen = stored.seen;
    }

    if (!guideAvailable) {
        state.mode = MODE_FREE;
        state.activeTaskId = null;
        state.seen = false;
    }

    bindEvents();

    if (guideAvailable && state.mode === MODE_GUIDED && taskById(state.activeTaskId)) {
        goTo(state.activeTaskId); // resume the previous guided session
    } else {
        render();
    }
})();