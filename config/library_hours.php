<?php

function mgu_library_hours_ensure_display_columns(PDO $pdo): void
{
    $columns = [
        'show_on_banner' => 'TINYINT(1) NOT NULL DEFAULT 1',
        'show_on_hours' => 'TINYINT(1) NOT NULL DEFAULT 1',
        'show_on_contact' => 'TINYINT(1) NOT NULL DEFAULT 1',
    ];

    foreach ($columns as $column => $definition) {
        $exists = $pdo->query("SHOW COLUMNS FROM library_hours LIKE " . $pdo->quote($column))->fetchColumn();
        if ($exists !== false) {
            continue;
        }
        try {
            $pdo->exec("ALTER TABLE library_hours ADD COLUMN {$column} {$definition}");
        } catch (PDOException $exception) {
            error_log("Library hours display column {$column} is unavailable: " . $exception->getMessage());
        }
    }
}

function mgu_library_hours_for_surface(array $rows, string $surface): array
{
    $column = 'show_on_' . $surface;
    return array_values(array_filter($rows, static function (array $row) use ($column): bool {
        return !array_key_exists($column, $row) || (int) $row[$column] === 1;
    }));
}

function mgu_library_day_matches(string $day_range, int $day_number): bool
{
    $day_map = [
        'monday' => 1, 'tuesday' => 2, 'wednesday' => 3,
        'thursday' => 4, 'friday' => 5, 'saturday' => 6, 'sunday' => 7
    ];
    $abbr_map = [
        'mon' => 'monday', 'tue' => 'tuesday', 'wed' => 'wednesday',
        'thu' => 'thursday', 'fri' => 'friday', 'sat' => 'saturday', 'sun' => 'sunday'
    ];

    foreach (preg_split('/[,;&]+/', strtolower($day_range)) as $segment) {
        $segment = trim($segment);
        if ($segment === '') {
            continue;
        }

        if (preg_match('/[-–—]/', $segment)) {
            $parts = preg_split('/[-–—]/', $segment);
            if (count($parts) === 2) {
                $start_key = trim($parts[0]);
                $end_key = trim($parts[1]);
                $start = $day_map[$start_key] ?? $day_map[$abbr_map[substr($start_key, 0, 3)] ?? ''] ?? null;
                $end = $day_map[$end_key] ?? $day_map[$abbr_map[substr($end_key, 0, 3)] ?? ''] ?? null;
                if ($start !== null && $end !== null && (($start <= $end && $day_number >= $start && $day_number <= $end) || ($start > $end && ($day_number >= $start || $day_number <= $end)))) {
                    return true;
                }
            }
        }

        $day_key = trim($segment);
        $day = $day_map[$day_key] ?? $day_map[$abbr_map[substr($day_key, 0, 3)] ?? ''] ?? null;
        if ($day === $day_number) {
            return true;
        }
    }

    return false;
}

function mgu_library_time_minutes(string $time): ?int
{
    if (!preg_match('/^\s*(\d{1,2})(?::(\d{2}))?\s*(AM|PM)\s*$/i', $time, $matches)) {
        return null;
    }

    $hour = (int) $matches[1];
    $minute = isset($matches[2]) ? (int) $matches[2] : 0;
    $meridiem = strtoupper($matches[3]);
    if ($hour < 1 || $hour > 12 || $minute > 59) {
        return null;
    }
    if ($hour === 12) {
        $hour = 0;
    }
    if ($meridiem === 'PM') {
        $hour += 12;
    }

    return ($hour * 60) + $minute;
}

function mgu_library_time_range(string $timing): ?array
{
    if (strcasecmp(trim($timing), 'closed') === 0) {
        return null;
    }

    $parts = preg_split('/\s*(?:-|–|—)\s*/', trim($timing), 2);
    if (count($parts) !== 2) {
        return null;
    }

    $start = mgu_library_time_minutes($parts[0]);
    $end = mgu_library_time_minutes($parts[1]);
    return ($start === null || $end === null) ? null : [$start, $end];
}

function mgu_library_current_status(array $rows, ?DateTimeInterface $now = null): array
{
    $library_timezone = new DateTimeZone('Asia/Kolkata');
    $now = $now
        ? DateTimeImmutable::createFromInterface($now)->setTimezone($library_timezone)
        : new DateTimeImmutable('now', $library_timezone);
    $day_number = (int) $now->format('N');
    $current_minutes = ((int) $now->format('G') * 60) + (int) $now->format('i');
    $today_row = null;
    $is_open = false;
    $closes_at = null;

    foreach ($rows as $row) {
        $day_range = trim((string) ($row['day_range'] ?? ''));
        $timing = trim((string) ($row['timing'] ?? ''));
        if ($day_range === '' || !mgu_library_day_matches($day_range, $day_number)) {
            continue;
        }

        $today_row = $row;
        $range = mgu_library_time_range($timing);
        if ($range === null) {
            continue;
        }

        [$start, $end] = $range;
        $end_for_comparison = $end;
        $current_for_comparison = $current_minutes;
        if ($end <= $start) {
            $end_for_comparison += 1440;
            if ($current_minutes < $start) {
                $current_for_comparison += 1440;
            }
        }
        if ($current_for_comparison >= $start && $current_for_comparison < $end_for_comparison) {
            $is_open = true;
            $closes_at = $end;
        }
        break;
    }

    $day_label = $today_row['day_range'] ?? $now->format('l');
    $timing_label = $today_row['timing'] ?? 'Not available';
    return [
        'day_label' => $day_label,
        'timing_label' => $timing_label,
        'is_open' => $is_open,
        'status_label' => $is_open ? 'Open now' : 'Closed now',
        'closes_at' => $closes_at
    ];
}