<?php

namespace DickDoodle\Studio\Http\Controllers\Admin;

use DickDoodle\Studio\Repositories\AuditLogRepository;
use DickDoodle\Studio\Repositories\JournalRepository;
use DickDoodle\Studio\Repositories\SettingRepository;
use DickDoodle\Studio\Repositories\TimelineRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EditorialController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected TimelineRepository $timeline,
        protected JournalRepository $journal,
        protected SettingRepository $settings,
        protected AuditLogRepository $auditLogs,
    ) {}

    /**
     * Display locale-aware editorial and homepage settings.
     */
    public function index(): View
    {
        return view('studio::admin.editorial', [
            'timelineEntries' => $this->timeline->all()->sortBy('sort_order'),
            'journalEntries' => $this->journal->all()->sortByDesc('published_at'),
            'visitorOffset' => $this->settings->value('visitor_legacy_offset', 8471),
            'lastUpdated' => $this->settings->value('site_last_updated_at'),
            'whatsNewOverride' => $this->settings->value('whats_new_override'),
        ]);
    }

    /**
     * Create a timeline entry.
     */
    public function storeTimeline(Request $request): RedirectResponse
    {
        $entry = $this->timeline->create($this->timelineData($request));
        $this->audit('timeline.created', $entry, null, $entry->toArray());

        return back()->with('success', trans('studio::app.admin.editorial-saved'));
    }

    /**
     * Update a timeline entry.
     */
    public function updateTimeline(Request $request, int $entry): RedirectResponse
    {
        $entry = $this->timeline->findOrFail($entry);
        $before = $entry->toArray();
        $this->timeline->update($this->timelineData($request), $entry->id);
        $this->audit('timeline.updated', $entry, $before, $this->timeline->find($entry->id)->toArray());

        return back()->with('success', trans('studio::app.admin.editorial-saved'));
    }

    /**
     * Delete a timeline entry with an audit record.
     */
    public function deleteTimeline(Request $request, int $entry): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $entry = $this->timeline->findOrFail($entry);
        $before = $entry->toArray();
        $this->timeline->delete($entry->id);
        $this->audit('timeline.deleted', $entry, $before, null, $data['reason']);

        return back()->with('success', trans('studio::app.admin.editorial-deleted'));
    }

    /**
     * Create a journal entry.
     */
    public function storeJournal(Request $request): RedirectResponse
    {
        $entry = $this->journal->create($this->journalData($request));
        $this->audit('journal.created', $entry, null, $entry->toArray());

        return back()->with('success', trans('studio::app.admin.editorial-saved'));
    }

    /**
     * Update a journal entry.
     */
    public function updateJournal(Request $request, int $entry): RedirectResponse
    {
        $entry = $this->journal->findOrFail($entry);
        $before = $entry->toArray();
        $this->journal->update($this->journalData($request), $entry->id);
        $this->audit('journal.updated', $entry, $before, $this->journal->find($entry->id)->toArray());

        return back()->with('success', trans('studio::app.admin.editorial-saved'));
    }

    /**
     * Delete a journal entry with an audit record.
     */
    public function deleteJournal(Request $request, int $entry): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $entry = $this->journal->findOrFail($entry);
        $before = $entry->toArray();
        $this->journal->delete($entry->id);
        $this->audit('journal.deleted', $entry, $before, null, $data['reason']);

        return back()->with('success', trans('studio::app.admin.editorial-deleted'));
    }

    /**
     * Update homepage operational settings.
     */
    public function settings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'visitor_legacy_offset' => ['required', 'integer', 'min:0', 'max:999999999'],
            'site_last_updated_at' => ['required', 'date'],
            'whats_new_override' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($data as $key => $value) {
            $before = $this->settings->value($key);
            $setting = $this->settings->updateOrCreate(['key' => $key], ['value' => $value]);
            $this->audit('setting.updated', $setting, ['value' => $before], ['value' => $value]);
        }

        return back()->with('success', trans('studio::app.admin.settings-saved'));
    }

    /**
     * Validate and normalize timeline fields.
     */
    protected function timelineData(Request $request): array
    {
        $data = $request->validate([
            'locale' => ['required', 'string', 'max:10'],
            'date_label' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'max:2000'],
            'body' => ['required', 'string'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'source_notes' => ['nullable', 'string'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_published' => ['nullable', 'boolean'],
        ]);
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }

    /**
     * Validate and normalize journal fields.
     */
    protected function journalData(Request $request): array
    {
        $data = $request->validate([
            'locale' => ['required', 'string', 'max:10'],
            'slug' => ['required', 'alpha_dash', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['required', 'string', 'max:2000'],
            'body' => ['required', 'string'],
            'author' => ['required', 'string', 'max:255'],
            'hero_image_path' => ['nullable', 'string', 'max:255'],
            'hero_alt' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:draft,scheduled,published'],
            'published_at' => ['nullable', 'date'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:255'],
            'feature_on_homepage' => ['nullable', 'boolean'],
        ]);
        $data['feature_on_homepage'] = $request->boolean('feature_on_homepage');

        return $data;
    }

    /**
     * Record an editorial mutation.
     */
    protected function audit(string $action, object $subject, ?array $before, ?array $after, ?string $reason = null): void
    {
        $this->auditLogs->create([
            'admin_id' => auth()->guard('admin')->id(),
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => $subject->id,
            'reason' => $reason,
            'before' => $before,
            'after' => $after,
        ]);
    }
}
