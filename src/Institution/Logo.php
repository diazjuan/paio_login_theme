<?php

/**
 * Logo of the institution, one file in the documents folder of the OpenEMR site.
 *
 * The file is outside the module, so a module update keeps it, and each instance has its own. Pages
 * get it as a data address inside an img element. It has no web address of its own, and browsers run
 * no script of an SVG shown this way.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */

namespace OpenEMR\Modules\PahoLoginTheme\Institution;

final class Logo
{
    /** In bytes. The logo is part of every load of the main screen and of the login page. */
    public const MAX_BYTES = 300 * 1024;

    /** File extension => media type. */
    private const TYPES = [
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];

    /**
     * @param string $folder Absolute path, no final slash. Created when the first logo is saved.
     */
    public function __construct(private readonly string $folder)
    {
    }

    /** @return self Logo of the current site. interface/globals.php must have run. */
    public static function ofSite(): self
    {
        $site = (string)($GLOBALS['OE_SITE_DIR'] ?? '');
        if ($site === '') {
            throw new \RuntimeException('The folder of the site is not known');
        }
        return new self($site . '/documents/paio_login_theme');
    }

    /** @return string|null Address for the src of an img element, null when there is no logo. */
    public function dataAddress(): ?string
    {
        foreach (self::TYPES as $extension => $type) {
            $path = $this->path($extension);
            if (!is_file($path)) {
                continue;
            }
            $content = file_get_contents($path);
            if ($content === false) {
                throw new \RuntimeException('The logo file cannot be read');
            }
            return 'data:' . $type . ';base64,' . base64_encode($content);
        }
        return null;
    }

    /**
     * Replace the logo. On an error the earlier one stays.
     *
     * @param string $content Content of an SVG, PNG, JPEG or WebP file.
     * @throws LogoRefused       When the content is too large or is not such an image.
     * @throws \RuntimeException When the file cannot be written.
     */
    public function save(string $content): void
    {
        if (strlen($content) > self::MAX_BYTES) {
            throw new LogoRefused(LogoRefused::TOO_LARGE);
        }
        $extension = self::extensionOf($content) ?? throw new LogoRefused(LogoRefused::NOT_AN_IMAGE);
        if (!is_dir($this->folder) && !mkdir($this->folder, 0700, true) && !is_dir($this->folder)) {
            throw new \RuntimeException('The logo folder cannot be created');
        }
        // Written under another name first, so a page never reads half a file.
        $temporary = $this->folder . '/new-' . bin2hex(random_bytes(8));
        if (file_put_contents($temporary, $content) !== strlen($content) || !rename($temporary, $this->path($extension))) {
            if (is_file($temporary)) {
                unlink($temporary);
            }
            throw new \RuntimeException('The logo file cannot be written');
        }
        $this->removeExcept($extension);
    }

    /**
     * Remove the logo, if there is one.
     *
     * @throws \RuntimeException When a file cannot be removed.
     */
    public function remove(): void
    {
        $this->removeExcept(null);
    }

    private function removeExcept(?string $kept): void
    {
        foreach (array_keys(self::TYPES) as $extension) {
            $path = $this->path($extension);
            if ($extension !== $kept && is_file($path) && !unlink($path)) {
                throw new \RuntimeException('The earlier logo file cannot be removed');
            }
        }
    }

    private function path(string $extension): string
    {
        return $this->folder . '/logo.' . $extension;
    }

    /** @return string|null Extension by content, as the name of an uploaded file proves nothing. */
    private static function extensionOf(string $content): ?string
    {
        if ($content === '') {
            return null;
        }
        // Reports content that is no image as a notice; the result false says the same.
        $image = @getimagesizefromstring($content);
        return match ($image[2] ?? null) {
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_WEBP => 'webp',
            default => self::isSvg($content) ? 'svg' : null,
        };
    }

    private static function isSvg(string $content): bool
    {
        // Entities can make a small file grow without limit when it is read.
        if (stripos($content, '<!ENTITY') !== false) {
            return false;
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new \DOMDocument();
            return $document->loadXML($content, LIBXML_NONET)
                && $document->documentElement?->localName === 'svg'
                && $document->documentElement->namespaceURI === 'http://www.w3.org/2000/svg';
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
