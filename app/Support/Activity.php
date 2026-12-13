<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

/** The site's history: who changed what, and what visitors did. Never allowed to break the thing being recorded. */
class Activity
{
    /** Fields whose values are never written to the history. */
    private const HIDDEN = '/password|secret|token|remember|two_factor/i';

    public static function log(string $category, string $action, string $description, ?string $subject = null, ?string $url = null, array $changes = []): void
    {
        try {
            $admin = auth('admin')->user();
            ActivityLog::create([
                'admin_user_id' => $admin?->getKey(),
                'actor_name' => $admin?->name,
                'category' => $category,
                'action' => $action,
                'description' => Str::limit($description, 490, ''),
                'subject_label' => $subject ? Str::limit($subject, 240, '') : null,
                'subject_url' => $url,
                'changes' => $changes ?: null,
                'ip_address' => request()?->ip(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** What a save changes: [field => [from, to]], long text shortened. Call after fill(), before save(). */
    public static function diff(Model $record): array
    {
        $changes = [];
        foreach ($record->getDirty() as $field => $to) {
            if (preg_match(self::HIDDEN, $field) || in_array($field, ['updated_at', 'created_at'], true)) {
                continue;
            }
            $changes[$field] = ['from' => self::show($record->getOriginal($field)), 'to' => self::show($to)];
        }

        return $changes;
    }

    /** The same, for plain old and new arrays (settings). */
    public static function compare(array $old, array $new): array
    {
        $changes = [];
        foreach ($new as $field => $to) {
            if (($old[$field] ?? null) != $to && ! preg_match(self::HIDDEN, $field)) {
                $changes[$field] = ['from' => self::show($old[$field] ?? null), 'to' => self::show($to)];
            }
        }

        return $changes;
    }

    private static function show(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $value = trim(strip_tags((string) $value));

        return $value === '' ? '(empty)' : Str::limit($value, 300);
    }
}
