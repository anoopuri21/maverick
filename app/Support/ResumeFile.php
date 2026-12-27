<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Inspects resume uploads using file contents, never the client MIME header.
 */
final class ResumeFile
{
    private const MIME_TYPES = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    public static function detect(UploadedFile $file): ?string
    {
        $path = $file->getRealPath();

        if (! is_string($path) || $path === '' || ! is_readable($path)) {
            return null;
        }

        try {
            $header = file_get_contents($path, false, null, 0, 8192);
            if ($header === false) {
                return null;
            }

            // The MIME supplied by an upload is only a hint. Detect the actual
            // container first so a renamed or spoofed MIME cannot approve it.
            if (str_starts_with($header, '%PDF-')) {
                $contents = file_get_contents($path);

                return is_string($contents) && str_contains($contents, '%%EOF') ? 'pdf' : null;
            }

            if (str_starts_with($header, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
                return self::isWordDocument($path) ? 'doc' : null;
            }

            if (str_starts_with($header, "PK\x03\x04") && self::isDocx($path)) {
                return 'docx';
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    public static function typeFromMime(string $mime): ?string
    {
        $mime = strtolower(trim(explode(';', $mime)[0]));

        return match ($mime) {
            'application/pdf' => 'pdf',
            'application/msword',
            'application/vnd.ms-word',
            'application/x-ole-storage',
            'application/cdfv2' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            default => null,
        };
    }

    public static function mime(string $type): ?string
    {
        return self::MIME_TYPES[$type] ?? null;
    }

    public static function isAllowedExtension(string $extension): bool
    {
        return in_array(strtolower(ltrim($extension, '.')), array_keys(self::MIME_TYPES), true);
    }

    /**
     * Keep a readable attachment name while making its extension agree with
     * the detected file type (for example, a PDF named resume.docx becomes
     * resume.pdf).
     */
    public static function normalizedName(UploadedFile $file, ?string $type = null): string
    {
        $originalName = str_replace('\\', '/', (string) $file->getClientOriginalName());
        $name = basename($originalName);
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? 'resume';
        $name = trim($name);

        if ($name === '' || $name === '.' || $name === '..') {
            $name = 'resume';
        }

        $type ??= self::detect($file);

        if ($type !== null && self::mime($type) !== null) {
            $base = pathinfo($name, PATHINFO_FILENAME);
            if ($base === '' || $base === '.' || $base === '..') {
                $base = 'resume';
            }

            $base = mb_substr($base, 0, 180 - strlen('.'.$type));
            $name = $base.'.'.$type;

            return $name;
        }

        return mb_substr($name, 0, 180);
    }

    private static function isWordDocument(string $path): bool
    {
        $contents = file_get_contents($path);
        if (! is_string($contents)) {
            return false;
        }

        // OLE directory entries store stream names as UTF-16LE. The ASCII
        // fallback also covers older/hand-crafted compound documents.
        $utf16Name = "W\0o\0r\0d\0D\0o\0c\0u\0m\0e\0n\0t\0";

        return str_contains($contents, 'WordDocument')
            || str_contains($contents, $utf16Name);
    }

    private static function isDocx(string $path): bool
    {
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($path) === true) {
                $contentTypes = $zip->getFromName('[Content_Types].xml');
                $document = $zip->getFromName('word/document.xml');
                $zip->close();

                return is_string($contentTypes) && is_string($document)
                    && self::validDocxParts($contentTypes, $document);
            }
        }

        return self::isDocxWithoutZipArchive($path);
    }

    /**
     * Read only the two required DOCX parts when ZipArchive is unavailable.
     * Central-directory sizes are used so data-descriptor archives work too.
     * Entry sizes are bounded before inflating untrusted upload data.
     */
    private static function isDocxWithoutZipArchive(string $path): bool
    {
        $contents = @file_get_contents($path);
        if (! is_string($contents)) {
            return false;
        }

        $parts = self::readDocxZipParts($contents);

        return $parts !== null && self::validDocxParts($parts[0], $parts[1]);
    }

    /** @return array{0: string, 1: string}|null */
    private static function readDocxZipParts(string $contents): ?array
    {
        $length = strlen($contents);
        $start = max(0, $length - 65557); // EOCD plus the largest ZIP comment.

        for ($offset = $length - 22; $offset >= $start; $offset--) {
            if (substr($contents, $offset, 4) !== "PK\x05\x06") {
                continue;
            }

            // Reject multi-disk and ZIP64 archives rather than guessing at
            // truncated 16-bit/32-bit offsets.
            if (
                self::uint16($contents, $offset + 4) !== 0
                || self::uint16($contents, $offset + 6) !== 0
                || self::uint16($contents, $offset + 8) !== self::uint16($contents, $offset + 10)
            ) {
                continue;
            }

            $entryCount = self::uint16($contents, $offset + 10);
            $centralSize = self::uint32($contents, $offset + 12);
            $centralOffset = self::uint32($contents, $offset + 16);
            $commentLength = self::uint16($contents, $offset + 20);

            if (
                $entryCount === 0 || $entryCount === 0xFFFF
                || $centralSize === 0xFFFFFFFF || $centralOffset === 0xFFFFFFFF
                || $offset + 22 + $commentLength !== $length
                || $centralOffset > $length || $centralSize > $length - $centralOffset
                || $centralOffset + $centralSize > $offset
            ) {
                continue;
            }

            return self::readCentralDirectory($contents, $centralOffset, $centralSize, $entryCount);
        }

        return null;
    }

    /** @return array{0: string, 1: string}|null */
    private static function readCentralDirectory(string $contents, int $offset, int $size, int $count): ?array
    {
        $end = $offset + $size;
        $entries = [];
        $names = ['[Content_Types].xml', 'word/document.xml'];

        for ($index = 0; $index < $count; $index++) {
            if ($offset + 46 > $end || substr($contents, $offset, 4) !== "PK\x01\x02") {
                return null;
            }

            $flags = self::uint16($contents, $offset + 8);
            $method = self::uint16($contents, $offset + 10);
            $crc = self::uint32($contents, $offset + 16);
            $compressedSize = self::uint32($contents, $offset + 20);
            $uncompressedSize = self::uint32($contents, $offset + 24);
            $nameLength = self::uint16($contents, $offset + 28);
            $extraLength = self::uint16($contents, $offset + 30);
            $commentLength = self::uint16($contents, $offset + 32);
            $localOffset = self::uint32($contents, $offset + 42);
            $recordLength = 46 + $nameLength + $extraLength + $commentLength;

            if (
                $recordLength > $end - $offset
                || $compressedSize === 0xFFFFFFFF || $uncompressedSize === 0xFFFFFFFF
                || $localOffset === 0xFFFFFFFF
            ) {
                return null;
            }

            $name = substr($contents, $offset + 46, $nameLength);
            $offset += $recordLength;

            if (! in_array($name, $names, true)) {
                continue;
            }
            if (array_key_exists($name, $entries)) {
                return null;
            }

            $entries[$name] = compact('flags', 'method', 'crc', 'compressedSize', 'uncompressedSize', 'localOffset', 'name');
        }

        if ($offset !== $end || ! isset($entries['[Content_Types].xml'], $entries['word/document.xml'])) {
            return null;
        }

        $parts = [];
        foreach ($names as $name) {
            $part = self::readZipEntry($contents, $entries[$name]);
            if ($part === null) {
                return null;
            }
            $parts[] = $part;
        }

        return $parts;
    }

    /** @param array{flags: int, method: int, crc: int, compressedSize: int, uncompressedSize: int, localOffset: int, name: string} $entry */
    private static function readZipEntry(string $contents, array $entry): ?string
    {
        // Encrypted entries cannot be validated without a password.
        if (($entry['flags'] & 0x0001) !== 0 || ($entry['flags'] & 0x0040) !== 0) {
            return null;
        }
        if (! in_array($entry['method'], [0, 8], true)) {
            return null;
        }

        $length = strlen($contents);
        $localOffset = $entry['localOffset'];
        if ($localOffset > $length - 30 || substr($contents, $localOffset, 4) !== "PK\x03\x04") {
            return null;
        }

        $nameLength = self::uint16($contents, $localOffset + 26);
        $extraLength = self::uint16($contents, $localOffset + 28);
        $dataOffset = $localOffset + 30 + $nameLength + $extraLength;
        $compressedSize = $entry['compressedSize'];
        $uncompressedSize = $entry['uncompressedSize'];
        $maximumSize = $entry['name'] === '[Content_Types].xml' ? 1048576 : 10485760;

        if (
            $dataOffset > $length || $compressedSize > $length - $dataOffset
            || $uncompressedSize > $maximumSize
        ) {
            return null;
        }

        $compressed = substr($contents, $dataOffset, $compressedSize);
        if ($entry['method'] === 0) {
            if ($compressedSize !== $uncompressedSize) {
                return null;
            }
            $xml = $compressed;
        } else {
            if (! function_exists('gzinflate')) {
                return null;
            }
            $xml = @gzinflate($compressed, $uncompressedSize + 1);
        }

        if (! is_string($xml) || strlen($xml) !== $uncompressedSize) {
            return null;
        }

        // crc32() may be signed on 32-bit PHP; normalize through pack/unpack.
        if (self::uint32(pack('V', crc32($xml)), 0) !== $entry['crc']) {
            return null;
        }

        return $xml;
    }

    private static function validDocxParts(string $contentTypes, string $document): bool
    {
        if (
            $contentTypes === '' || $document === ''
            || ! str_contains($contentTypes, 'wordprocessingml.document.main+xml')
            || preg_match('/PartName\s*=\s*["\']\/word\/document\.xml["\']/i', $contentTypes) !== 1
        ) {
            return false;
        }

        $namespaces = [
            'http://schemas.openxmlformats.org/wordprocessingml/2006/main',
            'https://schemas.openxmlformats.org/wordprocessingml/2006/main',
            'http://purl.oclc.org/ooxml/wordprocessingml/main',
            'https://purl.oclc.org/ooxml/wordprocessingml/main',
        ];

        if (class_exists(\DOMDocument::class)) {
            $dom = new \DOMDocument();
            $previous = libxml_use_internal_errors(true);

            try {
                $loaded = $dom->loadXML($document, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            } catch (\Throwable) {
                return false;
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }

            if (! $loaded || ! $dom->documentElement) {
                return false;
            }

            return $dom->documentElement->localName === 'document'
                && in_array($dom->documentElement->namespaceURI, $namespaces, true);
        }

        // DOM is optional on minimal hosts. Accept only a root Word document
        // element with a Word namespace; never trust entry names alone.
        $document = preg_replace('/^\xEF\xBB\xBF/', '', $document) ?? $document;
        if (preg_match('/^(?:\s*<\?xml[^>]*\?>\s*)?(?:<!--.*?-->\s*)*<(?:[A-Za-z_][A-Za-z0-9_.-]*:)?document\b([^>]*)>/is', $document, $matches) !== 1) {
            return false;
        }

        foreach ($namespaces as $namespace) {
            $pattern = '/\bxmlns(?::[A-Za-z_][A-Za-z0-9_.-]*)?\s*=\s*["\']'
                .preg_quote($namespace, '/').'["\']/i';
            if (preg_match($pattern, $matches[1]) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function uint16(string $value, int $offset): int
    {
        $unpacked = @unpack('v', substr($value, $offset, 2));

        return is_array($unpacked) ? (int) $unpacked[1] : 0;
    }

    private static function uint32(string $value, int $offset): int
    {
        $unpacked = @unpack('V', substr($value, $offset, 4));

        return is_array($unpacked) ? (int) $unpacked[1] : 0;
    }
}
