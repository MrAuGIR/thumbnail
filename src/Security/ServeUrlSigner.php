<?php

namespace MrAuGir\Thumbnail\Security;

/**
 * Signs `thumbnail_serve` URLs so that only URLs rendered by the application can trigger a
 * generation.
 *
 * Without it, the public serve endpoint converts — and caches on disk, forever — any `src`
 * a client sends: one file per distinct source, so a crawler or an attacker varying the URL
 * (`…/a.jpg?x=1`, `?x=2`, …) fills the disk or the inode quota, allow-list or not.
 *
 * The signature is an HMAC of the converter and the source, keyed by the configured secret
 * (`%kernel.secret%` by default). An empty secret disables signing (every request is accepted),
 * which is what `thumbnail.sign_urls: false` wires.
 */
final class ServeUrlSigner
{
    /** Query parameter carrying the signature. */
    public const PARAMETER = 's';

    /** Hex chars kept from the SHA-256 HMAC: 128 bits, plenty against forgery, short in the HTML. */
    private const LENGTH = 32;

    public function __construct(private readonly string $secret)
    {
    }

    public function isEnabled(): bool
    {
        return '' !== $this->secret;
    }

    /**
     * Signature for a converter/source pair, or null when signing is disabled.
     */
    public function sign(string $converter, string $source): ?string
    {
        if (!$this->isEnabled()) {
            return null;
        }

        return substr(hash_hmac('sha256', $converter."\0".$source, $this->secret), 0, self::LENGTH);
    }

    /**
     * Whether the request may generate a thumbnail: always true when signing is disabled.
     */
    public function verify(string $converter, string $source, ?string $signature): bool
    {
        if (!$this->isEnabled()) {
            return true;
        }

        return null !== $signature && hash_equals((string) $this->sign($converter, $source), $signature);
    }
}
