<?php

it('loads typed assets and blocks an unauthorised inline script in the portfolio document', function () {
    $page = visit('/')->assertSee('Grinton Smelt Mill')->assertNoJavaScriptErrors()->assertNoConsoleLogs();

    $page->assertScript('Array.from(document.scripts).some(script => script.src.startsWith(location.origin + "/build/"))');

    $types = $page->script(<<<'JS'
        async () => Promise.all([
            document.querySelector('script[type=module][src]').src,
            document.querySelector('link[rel=stylesheet]').href,
            '/unavailable.svg',
        ].map(async url => (await fetch(url)).headers.get('content-type').split(';')[0]))
        JS);
    expect($types[0])->toBeIn(['text/javascript', 'application/javascript'])
        ->and($types[1])->toBe('text/css')
        ->and($types[2])->toBe('image/svg+xml');

    $blocked = $page->script(<<<'JS'
        async () => {
            const violation = new Promise(resolve => {
                document.addEventListener('securitypolicyviolation', event => {
                    resolve([event.effectiveDirective, event.blockedURI, event.disposition]);
                }, { once: true });
            });
            const script = document.createElement('script');
            script.textContent = 'window.inlineRan = true';
            document.head.append(script);
            return window.inlineRan ? 'executed' : violation;
        }
        JS);

    expect($blocked)->toBe(['script-src-elem', 'inline', 'enforce']);
});
