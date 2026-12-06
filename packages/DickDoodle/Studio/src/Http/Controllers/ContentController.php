<?php

namespace DickDoodle\Studio\Http\Controllers;

use DickDoodle\Studio\Repositories\ArtworkRepository;
use DickDoodle\Studio\Repositories\JournalRepository;
use DickDoodle\Studio\Repositories\StorefrontProductRepository;
use DickDoodle\Studio\Repositories\TimelineRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ContentController
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected ArtworkRepository $artworks,
        protected StorefrontProductRepository $products,
        protected JournalRepository $journal,
        protected TimelineRepository $timeline,
    ) {}

    /**
     * Display the permanent artwork archive.
     */
    public function archive(): View
    {
        return view('studio::archive', ['artworks' => $this->artworks->publicArchive()]);
    }

    /**
     * Display catalogue products with server-side medium filtering.
     */
    public function drawings(Request $request): View
    {
        $medium = $request->string('medium')->trim()->value();

        $products = $this->products->listing($medium ?: null);

        return view('studio::drawings', compact('products', 'medium'));
    }

    /**
     * Display the published timeline.
     */
    public function timeline(): View
    {
        return view('studio::timeline', ['entries' => $this->timeline->published(app()->getLocale())]);
    }

    /**
     * Display the journal index.
     */
    public function journal(): View
    {
        return view('studio::journal.index', ['entries' => $this->journal->published(app()->getLocale())]);
    }

    /**
     * Display one published journal entry.
     */
    public function journalShow(string $slug): View
    {
        $entry = $this->journal->publishedBySlug(app()->getLocale(), $slug);

        abort_unless($entry, 404);

        return view('studio::journal.show', compact('entry'));
    }

    /**
     * Return the published journal RSS feed.
     */
    public function rss(): Response
    {
        return response()
            ->view('studio::journal.rss', ['entries' => $this->journal->published(app()->getLocale())])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
