<x-mail::message>
# Daily exceptional deals

Hello {{ $user->name }},

Here are today's exceptional investment opportunities:

@foreach ($deals as $deal)
- **{{ $deal->property->address }}** — Rank: {{ number_format((float) $deal->composite_rank, 2) }}, Investment: {{ number_format((float) $deal->investment_score, 2) }}
@endforeach

<x-mail::button :url="url('/deals')">
View all deals
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
