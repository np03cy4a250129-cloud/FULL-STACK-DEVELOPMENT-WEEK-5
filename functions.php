<?php

const LEVELS = ['Beginner', 'Intermediate', 'Advanced'];

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function imageSrc($image) {
    if (str_starts_with($image, 'images/')) {
        return $image;
    }
    return 'uploads/' . rawurlencode($image);
}

function formatDuration($weeks) {
    return $weeks === 1 ? "1 week" : $weeks . " weeks";
}

function getCoursesByLevel($courses, $level) {
    return array_filter(
        $courses,
        fn($course) => $course["CourseLevel"] === $level
    );
}

function getCourseSummaries($courses) {
    return array_map(
        fn($course) => $course["CourseTitle"] . " (" . formatDuration((int) $course["CourseWeeks"]) . ")",
        $courses
    );
}

function getTotalWeeks($courses) {
    return array_reduce(
        $courses,
        fn($total, $course) => $total + (int) $course["CourseWeeks"],
        0
    );
}
