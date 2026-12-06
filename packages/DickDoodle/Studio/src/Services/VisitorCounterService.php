<?php

namespace DickDoodle\Studio\Services;

use DickDoodle\Studio\Repositories\SettingRepository;
use DickDoodle\Studio\Repositories\VisitorRepository;
use Illuminate\Http\Request;

class VisitorCounterService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected VisitorRepository $visitors,
        protected SettingRepository $settings,
    ) {}

    /**
     * Record a privacy-conscious browser session.
     */
    public function record(Request $request): void
    {
        if ($this->shouldExclude($request)) {
            return;
        }

        $sessionHash = hash_hmac('sha256', $request->session()->getId(), (string) config('app.key'));

        $this->visitors->recordOnce([
            'session_hash' => $sessionHash,
            'visited_on' => now()->toDateString(),
            'user_agent_family' => $this->userAgentFamily((string) $request->userAgent()),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Return the display counter with its legacy offset.
     */
    public function display(): string
    {
        $offset = (int) $this->settings->value('visitor_legacy_offset', 8471);

        return str_pad((string) ($offset + $this->visitors->total()), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Decide whether a request should be excluded from statistics.
     */
    protected function shouldExclude(Request $request): bool
    {
        $agent = strtolower((string) $request->userAgent());

        return $request->boolean('preview')
            || auth()->guard('admin')->check()
            || preg_match('/bot|crawler|spider|slurp|headless|preview/', $agent) === 1;
    }

    /**
     * Return a deliberately coarse user-agent family.
     */
    protected function userAgentFamily(string $agent): string
    {
        return match (true) {
            str_contains($agent, 'Firefox') => 'Firefox',
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Chrome') => 'Chrome',
            str_contains($agent, 'Safari') => 'Safari',
            default => 'Other',
        };
    }
}
