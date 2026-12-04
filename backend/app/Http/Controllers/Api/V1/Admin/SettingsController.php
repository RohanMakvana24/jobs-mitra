<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Support\AdminAudit;
use App\Support\AdminPrivileges;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SettingsController extends ManagementController
{
    private const GENERAL = ['website_name', 'website_description', 'default_language', 'default_timezone', 'contact_email', 'public_maintenance_message'];

    private const SEO = ['default_seo_title', 'default_seo_description'];

    public function show(): JsonResponse
    {
        $settings = DB::table('platform_settings')->whereIn('key', [...self::GENERAL, ...self::SEO])
            ->pluck('value', 'key')->map(fn (?string $value) => $value === null ? null : json_decode($value, true));
        $display = $settings->all() + [
            'website_name' => config('app.name'),
            'default_language' => config('app.locale'),
            'default_timezone' => config('app.display_timezone', 'Asia/Kolkata'),
        ];

        return $this->result([
            'general' => Arr::only($display + array_fill_keys(self::GENERAL, ''), self::GENERAL),
            'seo' => Arr::only($display + array_fill_keys(self::SEO, ''), self::SEO),
            'features' => [],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $section = $request->validate(['section' => ['required', Rule::in(['general', 'seo'])]])['section'];
        $keys = $section === 'general' ? self::GENERAL : self::SEO;
        $data = $request->validate([
            'values' => ['required', 'array:'.implode(',', $keys), 'min:1'],
            'values.website_name' => ['sometimes', 'required', 'string', 'max:120'],
            'values.website_description' => ['nullable', 'string', 'max:500'],
            'values.default_language' => ['sometimes', 'required', Rule::in(['en', 'gu'])],
            'values.default_timezone' => ['sometimes', 'required', 'timezone'],
            'values.contact_email' => ['nullable', 'email', 'max:254'],
            'values.public_maintenance_message' => ['nullable', 'string', 'max:500'],
            'values.default_seo_title' => ['nullable', 'string', 'max:120'],
            'values.default_seo_description' => ['nullable', 'string', 'max:320'],
        ]);

        DB::transaction(function () use ($request, $data) {
            AdminPrivileges::lock();
            $actor = AdminPrivileges::actor($request->user()->id, 'admin.settings');
            foreach ($data['values'] as $key => $value) {
                $encoded = json_encode($value, JSON_THROW_ON_ERROR);
                $previous = DB::table('platform_settings')->where('key', $key)->first(['id', 'value']);
                if ($previous && json_decode($previous->value ?? 'null', true) === $value) {
                    continue;
                }

                DB::table('platform_settings')->upsert([
                    'key' => $key,
                    'value' => $encoded,
                    'value_type' => 'string',
                    'created_at' => now(),
                    'updated_at' => now(),
                ], ['key'], ['value', 'value_type', 'updated_at']);
                $id = $previous?->id ?? DB::table('platform_settings')->where('key', $key)->value('id');
                AdminAudit::record($actor->id, 'admin.settings.updated', 'platform_setting', $id,
                    $previous ? ['key' => $key] : null, ['key' => $key]);
            }
        }, 3);

        return $this->show();
    }
}
