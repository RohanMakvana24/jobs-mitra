<?php

use App\Support\Editorial\BlogPublisher;
use App\Support\Extraction\ExtractionQueue;
use App\Support\Publishing\VerifiedPublishing;
use App\Support\Students\StudentAlerts;
use App\Support\Verification\OfficialRecruitmentMatching;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('jobsmitra:queue-discoveries', function (ExtractionQueue $queue) {
    $this->info(sprintf('Queued %d recent discoveries for extraction.', $queue->enqueueRecent()));
})->purpose('Queue eligible recent discoveries for OpenRouter extraction');

if (config('openrouter.execution_enabled') && config('openrouter.auto_queue_enabled')) {
    Schedule::command('jobsmitra:queue-discoveries')->everyTwoMinutes()->withoutOverlapping(5);
}

Artisan::command('jobsmitra:match-official-recruitments', function (OfficialRecruitmentMatching $matching) {
    $this->info(sprintf('Matched %d discoveries to verified official recruitments.', $matching->run()));
})->purpose('Match recent discoveries to verified official recruitment records');

if (config('publishing.enabled') && config('publishing.match_discoveries')) {
    Schedule::command('jobsmitra:match-official-recruitments')->everyTwoMinutes()->withoutOverlapping(5);
}

Artisan::command('jobsmitra:publish-verified {--limit=50}', function (VerifiedPublishing $publisher) {
    if (! config('publishing.enabled')) {
        $this->error('Verified publishing is disabled.');

        return 1;
    }
    $result = $publisher->run(max(1, min(100, (int) $this->option('limit'))));
    $this->info(sprintf('Published %d recruitments and %d updates.', $result['recruitments'], $result['updates']));

    return 0;
})->purpose('Publish approved recruitments and verified linked notices');

Artisan::command('jobsmitra:backfill-verified {source} {from} {to} {--limit=50}', function (VerifiedPublishing $publisher) {
    if (! config('publishing.enabled')) {
        $this->error('Verified publishing is disabled.');

        return 1;
    }
    $source = DB::table('sources')->where('slug', $this->argument('source'))->value('id');
    $from = filter_var($this->argument('from'), FILTER_VALIDATE_INT);
    $to = filter_var($this->argument('to'), FILTER_VALIDATE_INT);
    if (! $source || $from === false || $to === false || $from < 1900 || $to > 2100 || $from > $to) {
        $this->error('Enter an existing source slug and valid year range.');

        return 1;
    }

    $run = $publisher->backfill((int) $source, $from, $to, max(1, min(100, (int) $this->option('limit'))));
    $this->info(sprintf('Backfill %d is %s.', $run->id, $run->status));

    return 0;
})->purpose('Resume publication of stored verified historical notices');

if (config('publishing.enabled')) {
    Schedule::command('jobsmitra:publish-verified')->everyMinute()->withoutOverlapping(5);
}

Artisan::command('jobsmitra:publish-blogs', function (BlogPublisher $publisher) {
    $this->info(sprintf('Published %d scheduled blogs.', $publisher->publishDue()));
})->purpose('Publish scheduled editorial revisions');

Schedule::command('jobsmitra:publish-blogs')->everyMinute()->withoutOverlapping(5);

Artisan::command('jobsmitra:student-alerts', function (StudentAlerts $alerts) {
    $this->info(sprintf('Created %d alerts and sent %d emails.', $alerts->collect(), $alerts->deliver()));
})->purpose('Create and deliver student alerts');

Schedule::command('jobsmitra:student-alerts')->everyFiveMinutes()->withoutOverlapping(15);
