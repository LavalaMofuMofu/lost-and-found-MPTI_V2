<?php

namespace App\Jobs;

use App\Models\FoundItem;
use App\Models\LostReport;
use App\Services\MatchingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunMatching implements ShouldQueue
{
    use Queueable;

    public function __construct(public LostReport|FoundItem $subject) {}

    public function handle(MatchingService $matching): void
    {
        $this->subject instanceof LostReport
            ? $matching->runForReport($this->subject)
            : $matching->runForItem($this->subject);
    }
}
