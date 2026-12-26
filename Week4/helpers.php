<?php

function h($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function text_length(string $value)
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return preg_match_all('/./us', $value, $matches);
}

function is_http_url(string $url): bool
{
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }

    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return $scheme === 'http' || $scheme === 'https';
}

function course_image_source($image): ?string
{
    if (!is_string($image) || $image === '') {
        return null;
    }

    if (preg_match('~^uploads/[a-f0-9]{32}\.(jpg|png|webp)$~i', $image)) {
        return $image;
    }

    return is_http_url($image) ? $image : null;
}

function course_tag_class(string $category): string
{
    switch (strtolower($category)) {
        case 'programming':
            return 'tag-purple';
        case 'data':
            return 'tag-green';
        default:
            return 'tag-blue';
    }
}

function empty_course_values(): array
{
    return [
        'title' => '',
        'description' => '',
        'image_url' => '',
        'image_alt' => '',
        'category' => '',
        'level' => 'Beginner',
        'duration_weeks' => '6',
        'course_link' => '',
    ];
}

function course_form_values(array $source): array
{
    return [
        'title' => trim((string) ($source['title'] ?? '')),
        'description' => trim((string) ($source['description'] ?? '')),
        'image_url' => trim((string) ($source['image_url'] ?? '')),
        'image_alt' => trim((string) ($source['image_alt'] ?? '')),
        'category' => trim((string) ($source['category'] ?? '')),
        'level' => trim((string) ($source['level'] ?? '')),
        'duration_weeks' => trim((string) ($source['duration_weeks'] ?? '')),
        'course_link' => trim((string) ($source['course_link'] ?? '')),
    ];
}

function validate_course_values(array $values): array
{
    $errors = [];
    $titleLength = text_length($values['title']);
    $descriptionLength = text_length($values['description']);
    $categoryLength = text_length($values['category']);
    $altLength = text_length($values['image_alt']);

    if ($values['title'] === '' || $titleLength === false || $titleLength > 150) {
        $errors[] = 'Enter a course title of up to 150 characters.';
    }
    if ($values['description'] === '' || $descriptionLength === false || $descriptionLength > 2000) {
        $errors[] = 'Enter a description of up to 2,000 characters.';
    }
    if ($values['category'] === '' || $categoryLength === false || $categoryLength > 80) {
        $errors[] = 'Enter a category of up to 80 characters.';
    }
    if (!in_array($values['level'], ['Beginner', 'Intermediate', 'Advanced'], true)) {
        $errors[] = 'Choose Beginner, Intermediate or Advanced.';
    }

    $weeks = filter_var(
        $values['duration_weeks'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 52]]
    );
    if ($weeks === false) {
        $errors[] = 'Enter a whole number from 1 to 52 for duration.';
    }

    if (!is_http_url($values['course_link']) || strlen($values['course_link']) > 500) {
        $errors[] = 'Enter a valid HTTP or HTTPS learning link.';
    }

    if ($values['image_url'] !== '') {
        $isUploadedPath = preg_match('~^uploads/[a-f0-9]{32}\.(jpg|png|webp)$~i', $values['image_url']) === 1;
        if (!$isUploadedPath && !is_http_url($values['image_url'])) {
            $errors[] = 'Enter an HTTP or HTTPS image URL, or upload an image file.';
        }
        if (strlen($values['image_url']) > 500) {
            $errors[] = 'The image URL must be 500 characters or fewer.';
        }
    }
    if ($altLength === false || $altLength > 255) {
        $errors[] = 'Image description must be 255 characters or fewer.';
    }

    return $errors;
}

function store_course_image(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }

    $allowedTypes = [
        'jpg' => ['mime' => 'image/jpeg', 'stored_extension' => 'jpg'],
        'jpeg' => ['mime' => 'image/jpeg', 'stored_extension' => 'jpg'],
        'png' => ['mime' => 'image/png', 'stored_extension' => 'png'],
        'webp' => ['mime' => 'image/webp', 'stored_extension' => 'webp'],
    ];
    $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));

    if ($file['error'] !== UPLOAD_ERR_OK
        || !isset($allowedTypes[$extension])
        || (int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return [null, 'Upload a JPG, PNG or WEBP image under 2 MB.'];
    }
    if (!class_exists('finfo')) {
        return [null, 'Image type validation is unavailable on this server.'];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if ($mime !== $allowedTypes[$extension]['mime']) {
        return [null, 'The image file type does not match its extension.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$extension]['stored_extension'];
    $directory = __DIR__ . '/uploads';
    $destination = $directory . '/' . $filename;
    if (!is_dir($directory) || !move_uploaded_file($file['tmp_name'], $destination)) {
        return [null, 'The image could not be saved.'];
    }

    return ['uploads/' . $filename, null];
}

function remove_course_image($image): void
{
    if (is_string($image)
        && preg_match('~^uploads/[a-f0-9]{32}\.(jpg|png|webp)$~i', $image)
        && is_file(__DIR__ . '/' . $image)) {
        unlink(__DIR__ . '/' . $image);
    }
}
