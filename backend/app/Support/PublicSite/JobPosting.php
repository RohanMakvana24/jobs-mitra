<?php

namespace App\Support\PublicSite;

use App\Models\Recruitment;
use Illuminate\Support\Collection;

final class JobPosting
{
    public function forRecruitment(Recruitment $job, Collection $locations, int $posts): ?array
    {
        $today = now('Asia/Kolkata')->toDateString();
        $posted = $job->official_publication_date?->toDateString();
        $start = $job->application_start_date?->toDateString();
        $deadline = $job->application_deadline?->toDateString();
        $places = $locations->filter(fn ($location) => filled($location->district) && filled($location->state));

        if ($job->publication_status !== 'published' || $job->verification_status !== 'verified' || $job->archived_at
            || in_array($job->lifecycle_status, ['cancelled', 'completed', 'postponed', 'closed'], true)
            || $posts !== 1 || ! $posted || ! $start || ! $deadline || $posted > $today || $start > $today
            || $deadline < $today || $deadline < $start || ! $job->official_application_url || ! $job->official_notification_url
            || ! filled($job->description) || ! filled($job->organization_name) || $places->isEmpty()) {
            return null;
        }

        return [
            '@context' => 'https://schema.org', '@type' => 'JobPosting', 'title' => $job->title,
            'description' => '<p>'.nl2br(e($job->description), false).'</p>',
            'datePosted' => $posted, 'validThrough' => $deadline,
            'identifier' => ['@type' => 'PropertyValue', 'name' => $job->organization_name,
                'value' => $job->advertisement_number ?: $job->public_id],
            'hiringOrganization' => ['@type' => 'Organization', 'name' => $job->organization_name],
            'jobLocation' => $places->map(fn ($location) => ['@type' => 'Place', 'address' => [
                '@type' => 'PostalAddress', 'addressLocality' => $location->district,
                'addressRegion' => $location->state, 'addressCountry' => 'IN',
            ]])->values()->all(),
        ];
    }
}
