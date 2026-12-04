<?php

namespace App\Http\Requests\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class DashboardRange extends FormRequest
{
    public function rules(): array
    {
        return [
            'range' => ['sometimes', 'required', 'in:today,last-7-days,last-30-days,this-month,last-month,this-year'],
            'from' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'required', 'date_format:Y-m-d'],
        ];
    }

    public function period(): array
    {
        $timezone = 'Asia/Kolkata';
        $today = CarbonImmutable::today($timezone);
        [$defaultFrom, $defaultTo] = match ($this->validated('range')) {
            'today' => [$today, $today],
            'last-7-days' => [$today->subDays(6), $today],
            'this-month' => [$today->startOfMonth(), $today],
            'last-month' => [$today->subMonthNoOverflow()->startOfMonth(), $today->startOfMonth()->subDay()],
            'this-year' => [$today->startOfYear(), $today],
            default => [null, $today],
        };
        $to = CarbonImmutable::parse($this->validated('to', $defaultTo->toDateString()), $timezone)->startOfDay();
        $from = CarbonImmutable::parse($this->validated('from', ($defaultFrom ?? $to->subDays(29))->toDateString()), $timezone)->startOfDay();

        if ($from > $to || $from->diffInDays($to) >= 366) {
            throw ValidationException::withMessages(['from' => 'Choose a date range of up to 366 days in chronological order.']);
        }

        return [$from, $to->addDay()];
    }
}
