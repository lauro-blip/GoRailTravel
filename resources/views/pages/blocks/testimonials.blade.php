{{-- This page's own quotes. Switching a review off in the admin removes it here too. --}}
@php
    $known = \App\Models\Testimonial::get()->keyBy(fn ($t) => rtrim($t->author, '.'));
    $quotes = $known->contains(fn ($t) => $t->is_published && $t->verified_at)
        ? collect($block['cards'] ?? [])
            ->reject(fn ($c) => ($row = $known->get(rtrim($c['title'], '.'))) && ! ($row->is_published && $row->verified_at))
            ->map(fn ($c) => (object) ['author' => $c['title'], 'body' => $c['text'], 'review_date' => $c['label'] ?? '', 'image' => $c['image'] ?? null])
        : collect();
@endphp
@includeWhen($quotes->isNotEmpty(), 'home.testimonials', ['testimonials' => $quotes])
