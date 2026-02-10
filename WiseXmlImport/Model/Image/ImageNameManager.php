<?php

namespace CreationLabs\WiseXmlImport\Model\Image;

class ImageNameManager {
    public function __construct() {}

    /** Name-hash: supplier namespace + normalized original filename (URL-decoded, NFC, lowercase) */
    public function nameHash(string $supplierName, string $originalName): string
    {
        [$normalized, $extension] = $this->normalizeName($originalName);
        return hash('sha256', $supplierName . ':' . $normalized).'.'.$extension;
    }

    private function normalizeName(string $input): array
    {
        // 1) take just the path (no query/fragment), or the input if it's already a name
        $path = parse_url($input, PHP_URL_PATH) ?? $input;

        // 2) basename and URL-decode
        $base = urldecode(basename($path));              // e.g. "B66TSATABB_1.jpg"

        // 3) Unicode normalize
        if (class_exists('\Normalizer')) {
            $base = \Normalizer::normalize($base, \Normalizer::FORM_C);
        }

        // 4) Trim and normalize whitespace (keep underscores/digits!)
        $base = trim($base);
        $base = preg_replace('/\s+/u', '-', $base);      // spaces -> single hyphen

        // 5) Keep only safe filename chars (letters, digits, dot, underscore, dash)
        $base = preg_replace('/[^a-zA-Z0-9._-]+/u', '', $base);

        // 6) Lowercase + unify jpeg->jpg
        $ext       = strtolower(pathinfo($base, PATHINFO_EXTENSION));
        $nameNoExt = mb_strtolower(pathinfo($base, PATHINFO_FILENAME), 'UTF-8');
        if ($ext === 'jpeg') { $ext = 'jpg'; }

        // 7) IMPORTANT: DO NOT strip trailing _\d+ (supplier meaning). Preserve it.
        return [$nameNoExt, $ext];
    }
}
