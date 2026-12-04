<?php

namespace App\Http\Requests\Admin;

use App\Support\Sources\SourceAdapterRegistry;
use App\Support\Sources\SourceUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SourceInput extends FormRequest
{
    public static function endpointRules(bool $creating): array
    {
        $required = $creating ? ['required'] : ['sometimes', 'required'];
        $rules = [
            'name' => [...$required, 'string', 'max:160'],
            'url' => [...$required, 'string', 'max:2048', self::publicUrl(...)],
            'endpoint_type' => [...$required, 'string', 'max:40', 'regex:/^[a-z][a-z0-9_]*$/D'],
            'adapter' => ['nullable', Rule::in(array_column(SourceAdapterRegistry::all(), 'id'))],
            'content_format' => ['nullable', 'in:html,json,xml,rss,pdf'],
            'is_enabled' => ['sometimes', 'boolean'],
            'priority' => ['sometimes', 'integer', 'between:0,1000'],
            'interval_minutes' => ['nullable', 'integer', 'between:15,10080'],
            'allowed_document_types' => ['nullable', 'array', 'max:8'],
            'allowed_document_types.*' => ['in:pdf,doc,docx,xls,xlsx,csv,txt,zip'],
            'historical_archive' => ['nullable', 'array:enabled,start_year,end_year'],
            'historical_archive.enabled' => ['required_with:historical_archive', 'boolean'],
            'historical_archive.start_year' => ['nullable', 'integer', 'between:1900,2100'],
            'historical_archive.end_year' => ['nullable', 'integer', 'between:1900,2100', 'gte:historical_archive.start_year'],
            'metadata' => ['nullable', 'array:description'],
            'metadata.description' => ['nullable', 'string', 'max:500'],
        ];

        return $rules + self::parserRules();
    }

    public static function parserRules(): array
    {
        $selector = ['nullable', 'string', 'max:200', 'not_regex:/[{};<>\x00-\x1f]/'];
        $mapping = ['nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9_.-]+$/D'];

        return [
            'parser' => ['nullable', 'array:schema_version,adapter,listing,mapping,pagination,documents'],
            'parser.schema_version' => ['sometimes', 'integer', 'in:1'],
            'parser.adapter' => ['nullable', Rule::in(array_column(SourceAdapterRegistry::all(), 'id'))],
            'parser.listing' => ['nullable', 'array:item_selector,title_selector,link_selector,link_attribute,date_selector'],
            'parser.listing.item_selector' => $selector,
            'parser.listing.title_selector' => $selector,
            'parser.listing.link_selector' => $selector,
            'parser.listing.date_selector' => $selector,
            'parser.listing.link_attribute' => ['nullable', 'string', 'regex:/^[a-z][a-z0-9_-]{0,39}$/D'],
            'parser.mapping' => ['nullable', 'array:items,title,url,date,adapter_key'],
            'parser.mapping.items' => $mapping,
            'parser.mapping.title' => $mapping,
            'parser.mapping.url' => $mapping,
            'parser.mapping.date' => $mapping,
            'parser.mapping.adapter_key' => $mapping,
            'parser.pagination' => ['nullable', 'array:type,next_selector,parameter,max_pages'],
            'parser.pagination.type' => ['nullable', 'in:none,next_link,page_parameter'],
            'parser.pagination.next_selector' => $selector,
            'parser.pagination.parameter' => $mapping,
            'parser.pagination.max_pages' => ['nullable', 'integer', 'between:1,30'],
            'parser.documents' => ['nullable', 'array:enabled,allowed_extensions'],
            'parser.documents.enabled' => ['sometimes', 'boolean'],
            'parser.documents.allowed_extensions' => ['nullable', 'array', 'max:8'],
            'parser.documents.allowed_extensions.*' => ['in:pdf,doc,docx,xls,xlsx,csv,txt,zip'],
        ];
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') && ! $this->route('id') ? ['required'] : ['sometimes', 'required'];
        $slug = Rule::unique('sources', 'slug');
        if ($this->route('id')) {
            $slug->ignore((int) $this->route('id'));
        }
        $rules = [
            'name' => [...$required, 'string', 'max:160'],
            'slug' => [...$required, 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug],
            'base_url' => [...$required, 'string', 'max:2048', self::publicUrl(...)],
            'source_type' => [...$required, 'in:official,unofficial'],
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'language' => ['nullable', 'regex:/^[a-z]{2,3}$/D'],
            'languages' => ['nullable', 'array', 'max:8'],
            'languages.*' => ['regex:/^[a-z]{2,3}$/D', 'distinct'],
            'priority' => ['sometimes', 'integer', 'between:0,1000'],
            'trust_level' => ['nullable', 'in:official_primary,official_supporting,unverified_discovery'],
            'reason' => ['nullable', 'string', 'max:500'],
            'config' => ['nullable', 'array:'.implode(',', array_filter(array_keys(self::configRules()), fn ($key) => ! str_contains($key, '.'))).',parser'],
            'endpoints' => ['sometimes', 'array', 'max:25'],
            'endpoints.*' => ['array:'.implode(',', array_filter(array_keys(self::endpointRules(true)), fn ($key) => ! str_contains($key, '.')))],
        ];
        foreach (self::configRules() + self::parserRules() as $key => $rule) {
            $rules['config.'.$key] = $rule;
        }
        foreach (self::endpointRules(true) as $key => $rule) {
            $rules['endpoints.*.'.$key] = $rule;
        }

        return $rules;
    }

    private static function configRules(): array
    {
        return [
            'adapter' => ['nullable', Rule::in(array_column(SourceAdapterRegistry::all(), 'id'))],
            'request_method' => ['sometimes', 'in:GET,HEAD'],
            'schedule_mode' => ['sometimes', 'in:manual,interval'],
            'interval_minutes' => ['sometimes', 'integer', 'between:15,10080'],
            'request_timeout_seconds' => ['sometimes', 'integer', 'between:1,30'],
            'max_retries' => ['sometimes', 'integer', 'between:0,5'],
            'max_concurrency' => ['sometimes', 'integer', 'between:1,3'],
            'max_pages_per_run' => ['sometimes', 'integer', 'between:1,30'],
            'max_documents_per_run' => ['sometimes', 'integer', 'between:0,50'],
            'request_delay_ms' => ['sometimes', 'integer', 'between:250,120000'],
            'allowed_domains' => ['nullable', 'array', 'max:16'],
            'allowed_domains.*' => ['string', 'max:253', 'distinct', function ($attribute, $value, $fail) {
                if (is_string($value) && SourceUrl::host($value) === null) {
                    $fail('Enter an exact public hostname.');
                }
            }],
            'allowed_document_types' => ['nullable', 'array', 'max:8'],
            'allowed_document_types.*' => ['in:pdf,doc,docx,xls,xlsx,csv,txt,zip'],
            'max_response_bytes' => ['sometimes', 'integer', 'between:1024,5242880'],
            'max_document_bytes' => ['sometimes', 'integer', 'between:1024,20971520'],
            'jitter_seconds' => ['sometimes', 'integer', 'between:0,900'],
            'paused_until' => ['nullable', 'date_format:Y-m-d\TH:i:s\Z'],
            'maintenance_window' => ['nullable', 'array:start,end'],
            'maintenance_window.start' => ['required_with:config.maintenance_window', 'date_format:H:i'],
            'maintenance_window.end' => ['required_with:config.maintenance_window', 'date_format:H:i', 'different:config.maintenance_window.start'],
        ];
    }

    private static function publicUrl($attribute, $value, $fail): void
    {
        if (is_string($value) && SourceUrl::normalize($value) === null) {
            $fail('Use a public HTTP or HTTPS URL with no credentials and the standard port.');
        }
    }
}
