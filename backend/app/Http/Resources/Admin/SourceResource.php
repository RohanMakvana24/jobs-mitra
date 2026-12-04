<?php

namespace App\Http\Resources\Admin;

use App\Support\AdminPrivileges;
use App\Support\Sources\SourceConfiguration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SourceResource extends JsonResource
{
    public function __construct($resource, private readonly bool $detail = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $fields = [...SourceConfiguration::FIELDS, 'id', 'configuration_status', 'operational_status', 'config_version',
            'verification_status', 'robots_review_status', 'terms_review_status', 'is_enabled', 'created_at', 'updated_at'];
        $record = $this->resource->only($fields);
        $record['permission_status'] = $this->resource->permission_status;
        $record['adapter'] = $this->resource->getAttribute('adapter');
        if (! $this->detail) {
            if ((int) $this->resource->review_version === $record['config_version'] && $this->resource->review_expires_at
                && $this->resource->review_expires_at < now('Asia/Kolkata')->toDateString()) {
                $record['permission_status'] = 'review_expired';
            }
            $record['workflow_status'] = $this->workflow($record);

            return $record;
        }

        $manager = app(SourceConfiguration::class);
        $review = $manager->latestReview($this->resource);
        $config = $manager->config($record['id']);
        $practice = $config && $config['schedule_mode'] === 'interval' && $record['operational_status'] !== 'disabled'
            ? now('UTC')->addMinutes($config['interval_minutes']) : null;
        if ($practice && $config['paused_until']) {
            $practice = $practice->max(Carbon::parse($config['paused_until'], 'UTC'));
        }
        if ($practice && $config['maintenance_window']) {
            $local = $practice->copy()->tz('Asia/Kolkata');
            $clock = $local->format('H:i');
            ['start' => $start, 'end' => $end] = $config['maintenance_window'];
            $overnight = $start > $end;
            if ($overnight ? $clock >= $start || $clock < $end : $clock >= $start && $clock < $end) {
                $local->setTimeFromTimeString($end);
                if ($overnight && $clock >= $start) {
                    $local->addDay();
                }
                $practice = $local->utc();
            }
        }
        $record['permission_status'] = $manager->permissionStatus($this->resource, $review);
        $record['workflow_status'] = $this->workflow($record);
        $record['config'] = $config;
        $record['endpoints'] = $manager->endpoints($record['id']);
        $record['latest_review'] = $review && ! AdminPrivileges::has($request->user(), 'sources.review-permissions')
            ? Arr::only($review, ['status', 'ownership_verified', 'robots_status', 'terms_status',
                'diagnostic_access', 'next_review_date', 'config_version', 'created_at'])
            : $review;
        $record['verification_evidence'] = $this->resource->verification_evidence;
        $record['sync_state'] = DB::table('source_sync_states')->where('source_id', $record['id'])->first([
            'last_success_at', 'last_failure_at', 'last_connectivity_at', 'last_connectivity_status', 'next_sync_at', 'consecutive_failures',
        ]);
        $record['last_connectivity_checked_at'] = $record['sync_state']?->last_connectivity_at;
        $record['planned_next_run_at'] = $practice?->toISOString();

        return $record;
    }

    private function workflow(array $record): string
    {
        return match (true) {
            in_array($record['operational_status'], ['enabled', 'paused', 'disabled', 'blocked'], true) => $record['operational_status'],
            in_array($record['permission_status'], ['not_permitted', 'suspended'], true) => 'blocked',
            $record['configuration_status'] !== 'valid' => 'draft',
            ! in_array($record['permission_status'], ['approved', 'approved_with_restrictions'], true) => 'permission_review_required',
            default => 'configuration_valid',
        };
    }
}
