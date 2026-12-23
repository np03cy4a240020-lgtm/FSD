<?php

function formatDuration(int $weeks): string {
    return $weeks === 1 ? '1 week' : $weeks . ' weeks';
}

function getCoursesByLevel(array $courses, string $level): array {
    return array_filter(
        $courses,
        fn ($course) => ($course['category']['Level'] ?? '') === $level
    );
}

function getCourseSummaries(array $courses): array {
    return array_map(
        fn ($course) =>
            $course['title'] . ' (' . formatDuration((int) ($course['category']['Length'] ?? 0)) . ')',
        $courses
    );
}

function getTotalWeeks(array $courses): int {
    return array_reduce(
        $courses,
        fn ($total, $course) => $total + (int) ($course['category']['Length'] ?? 0),
        0
    );
}