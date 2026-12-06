<?php
/**
 * Shared helpers for the cafeteria pages.
 */

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('product_image_src')) {
    /**
     * Product/flavor images can be:
     *   - a bare filename stored in /images  (old data)
     *   - a relative path stored in /uploads (new uploads)
     */
    function product_image_src($image): string {
        $image = trim((string)$image);
        if ($image === '') {
            return 'images/default.png';
        }
        if (str_contains($image, '/')) {
            return $image;
        }
        return 'images/' . rawurlencode($image);
    }
}

if (!function_exists('money')) {
    function money($value): string {
        return number_format((float)$value, 2);
    }
}

if (!function_exists('status_label')) {
    function status_label($status): string {
        $status = strtolower((string)$status);
        $labels = [
            'pending'   => 'Pending',
            'preparing' => 'Preparing',
            'ready'     => 'Ready',
            'completed' => 'Completed',
        ];
        return $labels[$status] ?? (string)$status;
    }
}
