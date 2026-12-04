<?php

namespace App\Support\MasterData;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class Catalog
{
    public const TYPES = [
        'departments' => 'Departments',
        'organizations' => 'Organizations',
        'job-categories' => 'Job categories',
        'qualifications' => 'Qualifications',
        'specializations' => 'Specializations',
        'qualification-aliases' => 'Qualification aliases',
        'reservation-categories' => 'Reservation categories',
        'states' => 'States',
        'districts' => 'Districts',
        'employment-types' => 'Employment types',
        'examination-types' => 'Examination types',
    ];

    public readonly string $table;

    public function __construct(public readonly string $type)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $this->table = $type === 'specializations' ? 'qualification_specializations' : str_replace('-', '_', $type);
    }

    public function query(): Builder
    {
        return DB::table($this->table);
    }

    public function identity(): string
    {
        return $this->type === 'qualification-aliases' ? 'normalized_alias' : 'slug';
    }

    public function nameColumn(): string
    {
        return $this->type === 'qualification-aliases' ? 'alias' : 'name_en';
    }

    public function fields(): array
    {
        $fields = $this->type === 'qualification-aliases' ? ['alias' => ['text', true, 255]] : [
            'name_en' => ['text', true, 255],
            'name_gu' => ['text', false, 255],
            'slug' => ['slug', true, 160],
        ];
        $extra = match ($this->type) {
            'departments' => [
                'short_name' => ['text', false, 80], 'parent_id' => ['relation', false, 'departments'],
                'description' => ['textarea', false, 4000], 'official_website_url' => ['url', false, 2048],
            ],
            'organizations' => [
                'department_id' => ['relation', false, 'departments'], 'short_name' => ['text', false, 80],
                'acronym' => ['text', false, 40], 'organization_type' => ['text', false, 80],
                'jurisdiction' => ['text', false, 80], 'official_website_url' => ['url', false, 2048],
                'description' => ['textarea', false, 4000], 'verification_status' => ['select', false, ['unverified', 'verified']],
            ],
            'job-categories' => [
                'parent_id' => ['relation', false, 'job-categories'], 'description' => ['textarea', false, 4000],
                'icon' => ['text', false, 60],
            ],
            'qualifications' => [
                'short_name' => ['text', false, 80], 'level' => ['text', false, 40],
                'stream' => ['text', false, 80], 'description' => ['textarea', false, 4000],
            ],
            'specializations' => ['qualification_id' => ['relation', true, 'qualifications']],
            'qualification-aliases' => [
                'qualification_id' => ['relation', true, 'qualifications'],
                'language' => ['select', false, ['en', 'gu']],
                'verification_status' => ['select', false, ['unverified', 'verified', 'ambiguous', 'rejected']],
                'source_id' => ['relation', false, 'sources'],
            ],
            'reservation-categories' => [
                'parent_id' => ['relation', false, 'reservation-categories'], 'code' => ['text', false, 32],
                'jurisdiction' => ['text', false, 80], 'classification' => ['select', false, ['vertical', 'horizontal']],
                'description' => ['textarea', false, 4000],
            ],
            'states' => ['code' => ['text', true, 12]],
            'districts' => ['state_id' => ['relation', true, 'states'], 'code' => ['text', false, 32]],
            default => [],
        };

        return $fields + $extra + ($this->type === 'qualification-aliases' ? [] : ['sort_order' => ['number', false, 65535]]) + [
            'is_active' => ['boolean', false, null],
        ];
    }

    public function rules(bool $partial = false, ?int $id = null): array
    {
        $rules = [];
        foreach ($this->fields() as $field => [$kind, $required, $specification]) {
            $specific = match ($kind) {
                'relation' => ['integer', Rule::exists(str_replace('-', '_', $specification), 'id')],
                'boolean' => ['boolean'],
                'number' => ['integer', 'min:0', 'max:'.$specification],
                'select' => ['string', Rule::in($specification)],
                'slug' => ['string', 'max:'.$specification, 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', Rule::unique($this->table)->ignore($id)],
                'url' => ['string', 'max:'.$specification, 'url:http,https'],
                default => ['string', 'max:'.$specification],
            };
            if ($field === 'code' && $this->type === 'states') {
                $specific[] = Rule::unique('states')->ignore($id);
            }
            $rules[$field] = [$partial ? 'sometimes' : 'bail', $required ? 'required' : ($kind === 'boolean' || $kind === 'number' ? 'filled' : 'nullable'), ...$specific];
        }

        return $rules;
    }

    public function metadata(): array
    {
        return [
            'type' => $this->type,
            'label' => self::TYPES[$this->type],
            'name_column' => $this->nameColumn(),
            'fields' => $this->fields(),
        ];
    }
}
