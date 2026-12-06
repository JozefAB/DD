<?php

namespace DickDoodle\Studio\View\Composers;

use DickDoodle\Studio\Repositories\JournalRepository;
use DickDoodle\Studio\Repositories\SettingRepository;
use DickDoodle\Studio\Repositories\StorefrontProductRepository;
use DickDoodle\Studio\Repositories\TimelineRepository;
use DickDoodle\Studio\Services\VisitorCounterService;
use Illuminate\View\View;

class HomeComposer
{
    /**
     * Create a new view composer instance.
     */
    public function __construct(
        protected StorefrontProductRepository $products,
        protected JournalRepository $journal,
        protected TimelineRepository $timeline,
        protected SettingRepository $settings,
        protected VisitorCounterService $visitors,
    ) {}

    /**
     * Supply live Studio content to the homepage.
     */
    public function compose(View $view): void
    {
        $this->visitors->record(request());
        $products = $this->products->listing()->getCollection();
        $journalNews = $this->journal->published(app()->getLocale(), 5)->map(fn ($entry) => [
            'title' => $entry->title,
            'date' => $entry->published_at,
            'url' => route('studio.journal.show', $entry->slug),
        ]);
        $artworkNews = $products
            ->take(5)
            ->map(fn ($product) => [
                'title' => $product->name,
                'date' => $product->created_at,
                'url' => route('shop.product_or_category.index', $product->url_key),
            ]);
        $news = $journalNews->concat($artworkNews)->sortByDesc('date')->take(3)->values();
        $override = $this->settings->value('whats_new_override');

        if ($override) {
            $news->prepend([
                'title' => $override,
                'date' => now(),
                'url' => route('studio.drawings.index'),
            ]);
            $news = $news->take(3);
        }

        $view->with([
            'studioProducts' => $products->take(4),
            'studioNews' => $news,
            'studioTimeline' => $this->timeline->published(app()->getLocale())->take(4),
            'studioVisitor' => $this->visitors->display(),
            'studioLastUpdated' => $this->settings->value(
                'site_last_updated_at',
                $this->journal->published(app()->getLocale(), 1)->first()?->published_at,
            ),
        ]);
    }
}
