<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Bridge\HttpRateLimiter;

use Closure;
use GalacticShrine\Ender\HttpFoundation\Request;
use GalacticShrine\Ender\HttpFoundation\Response;
use GalacticShrine\Ender\HttpKernel\MiddlewareInterface;
use GalacticShrine\Ender\HttpKernel\RequestHandlerInterface;
use GalacticShrine\Ender\RateLimiter\RateLimiter;
use GalacticShrine\Translation\Contracts\TranslatableMessage;
use GalacticShrine\Translation\Contracts\TranslatorInterface;

/** Rate limits based on a trusted server-side key resolver. */
final readonly class RateLimitMiddleware implements MiddlewareInterface
{
    /** @param Closure(Request):string $KeyResolver */
    public function __construct(
        private RateLimiter $Limiter,
        private Closure $KeyResolver,
        private int $Limit,
        private int $WindowSeconds,
        private ?TranslatorInterface $Translator = null,
        private string $Locale = 'en',
    ) {}

    public function Process(Request $Request, RequestHandlerInterface $Handler): Response
    {
        $Key = ($this->KeyResolver)($Request);
        $Decision = $this->Limiter->Attempt($Key, $this->Limit, $this->WindowSeconds);
        if (!$Decision->Allowed) {
            $Text = (new TranslatableMessage('ender.rate_limiter.too_many_requests', [],
                'Too many requests. Please try again later.', 'security'))
                ->Render($this->Translator, $this->Locale);
            return new Response($Text, 429, [
                'content-type' => 'text/plain; charset=UTF-8',
                'cache-control' => 'no-store',
                'retry-after' => (string) $Decision->RetryAfter,
            ]);
        }
        return $Handler->Handle($Request);
    }
}
