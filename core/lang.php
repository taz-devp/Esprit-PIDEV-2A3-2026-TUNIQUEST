<?php
/**
 * Langue du site : FR (textes d'origine) ou EN.
 * Les pages restent écrites en français ; en EN, la page terminée est traduite avec lang/en.json, sans Internet.
 * Ajouter une phrase : "texte français": "English text". {n} remplace un nombre, {x} un texte variable.
 * Un texte absent du fichier reste en français. public/js/lang.js applique les mêmes règles aux textes créés en JavaScript.
 */
function tq_lang(): string
{
    return ($_COOKIE['tq_lang'] ?? '') === 'en' ? 'en' : 'fr';
}

/** Lien de la page actuelle dans une autre langue. */
function tq_lang_url(string $lang): string
{
    $q = $_GET;
    unset($q['lang']);
    return basename($_SERVER['SCRIPT_NAME'] ?? 'index.php') . '?' . http_build_query($q + ['lang' => $lang]);
}

/** Bouton FR / EN (en-tête du site et menu du back office). */
function tq_lang_switch(): string
{
    $html = '<div class="tq-lang" role="group" aria-label="Langue">';
    foreach (['fr' => 'Français', 'en' => 'English'] as $code => $name) {
        $html .= '<a href="' . htmlspecialchars(tq_lang_url($code), ENT_QUOTES, 'UTF-8') . '" lang="' . $code . '" title="' . $name . '"'
            . (tq_lang() === $code ? ' class="on" aria-current="true"' : '') . '>' . strtoupper($code) . '</a>';
    }
    return $html . '</div>';
}

/** Clic sur FR ou EN : le choix est gardé un an, puis la même page s'affiche. */
function tq_lang_start(): void
{
    if (in_array($_GET['lang'] ?? '', ['fr', 'en'], true) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
        setcookie('tq_lang', $_GET['lang'], ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
        $q = $_GET;
        unset($q['lang']);
        header('Location: ' . basename($_SERVER['SCRIPT_NAME']) . ($q ? '?' . http_build_query($q) : ''));
        exit;
    }
    if (tq_lang() === 'en') {
        ob_start('tq_translate_page');
    }
}

/** @return array{exact: array<string,string>, patterns: array<string,string>} */
function tq_dictionary(): array
{
    static $dict = null;
    if ($dict === null) {
        $dict = ['exact' => [], 'patterns' => []];
        foreach (json_decode((string) @file_get_contents(dirname(__DIR__) . '/lang/en.json'), true) ?: [] as $fr => $en) {
            if (str_contains($fr, '{x}')) {
                $dict['patterns']['~^' . str_replace(['\{x\}', '\{n\}'], ['(.+?)', '(\d+(?:[.,   ]\d+)*)'], preg_quote($fr, '~')) . '$~u'] = $en;
            } else {
                $dict['exact'][$fr] = $en;
            }
        }
    }
    return $dict;
}

/** Traduit un texte simple ; retourne le texte reçu si la traduction n'existe pas. */
function tq_t(string $text): string
{
    return tq_lang() === 'en' ? (tq_translate($text) ?? $text) : $text;
}

function tq_translate(string $text, int $depth = 0): ?string
{
    if ($depth > 4 || !preg_match('/\p{L}/u', $text)) {
        return null;
    }
    if (!preg_match('/^(\s*)(.*?)(\s*)$/su', $text, $m)) {
        return null;
    }
    [, $before, $core, $after] = $m;
    $key = str_replace("\u{2019}", "'", (string) preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $core));
    $dict = tq_dictionary();
    $wrap = static fn(string $s): string => $before . $s . $after;
    if (isset($dict['exact'][$key])) {
        return $wrap($dict['exact'][$key]);
    }
    // nombres : "3 jour(s)" cherche "{n} jour(s)"
    $numbers = [];
    $generic = preg_replace_callback('/\d+(?:[.,  ]\d+)*/u', static function (array $n) use (&$numbers): string {
        $numbers[] = $n[0];
        return '{n}';
    }, $key);
    if ($numbers && isset($dict['exact'][$generic])) {
        return $wrap((string) preg_replace_callback('/\{n\}/', static function () use (&$numbers): string {
            return (string) array_shift($numbers);
        }, $dict['exact'][$generic]));
    }
    foreach ($dict['patterns'] as $regex => $en) {
        if (preg_match($regex, $key, $p)) {
            array_shift($p);
            return $wrap((string) preg_replace_callback('/\{[xn]\}/', static function () use (&$p, $depth): string {
                $v = (string) array_shift($p);
                return tq_translate($v, $depth + 1) ?? $v;
            }, $en));
        }
    }
    if (preg_match('/^(.+\S)(\.\.\.|…)$/u', $key, $cut) && ($t = tq_translate($cut[1], $depth + 1)) !== null) {
        return $wrap($t . $cut[2]);   // description raccourcie à la fin
    }
    // "Billet : Festival", "Sud · 3 jours", "A → B" : chaque partie est traduite
    foreach ([' · ', ' | ', ' → ', ' : ', ' — ', ' – ', ' - ', ' / ', ', ', ' & '] as $sep) {
        if (str_contains($key, $sep)) {
            $done = false;
            $parts = array_map(static function (string $part) use ($depth, &$done): string {
                $t = tq_translate($part, $depth + 1);
                $done = $done || $t !== null;
                return $t ?? $part;
            }, $sep === ' : ' ? explode($sep, $key, 2) : explode($sep, $key));
            if ($done) {
                return $wrap(implode($sep === ' : ' ? ': ' : $sep, $parts));
            }
        }
    }
    // signes autour du texte : "+ Ajouter", "Email *", "(facultatif)"
    if (preg_match('/^([^\p{L}\p{N}{]*)(.+?)([^\p{L}\p{N})}]*)$/u', $key, $s) && ($s[1] !== '' || $s[3] !== '')) {
        $t = tq_translate($s[2], $depth + 1);
        if ($t !== null) {
            return $wrap($s[1] . $t . ltrim($s[3], $s[3] !== '' && str_contains(':?!', trim($s[3])[0] ?? '-') ? ' ' : ''));
        }
    }
    return null;
}

/** Description d'image : un titre connu suivi d'autres mots ("Randonnée au Mont Chambi Activités"). */
function tq_translate_alt(string $text): ?string
{
    $words = explode(' ', str_replace("\u{2019}", "'", trim($text)));
    $dict = tq_dictionary()['exact'];
    if (count($words) <= 16 && !isset($dict[implode(' ', $words)])) {
        for ($i = count($words) - 1; $i > 0; $i--) {
            $title = implode(' ', array_slice($words, 0, $i));
            $title = $dict[$title] ?? ($i > 1 ? tq_translate($title, 4) : null);
            if ($title !== null) {
                $rest = implode(' ', array_slice($words, $i));
                return $title . ' ' . (tq_translate($rest) ?? $rest);
            }
        }
    }
    return tq_translate($text);
}

/** Traduit une page HTML complète (textes et attributs visibles). Les autres fichiers (PDF, CSV, JSON) ne changent pas. */
function tq_translate_page(string $html): string
{
    foreach (headers_list() as $h) {
        if (stripos($h, 'Content-Type:') === 0 && stripos($h, 'text/html') === false) {
            return $html;
        }
    }
    $parts = preg_split('~(<!--.*?-->|<(script|style|textarea)\b.*?</\2\s*>|<[a-z!/](?:"[^"]*"|\'[^\']*\'|[^\'">])*>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_OFFSET_CAPTURE);
    if ($parts === false) {
        return $html;
    }
    $dec = static fn(string $s): string => html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $enc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $out = '';
    $end = 0;
    foreach ($parts as [$part, $at]) {
        if ($at < $end) {
            continue;   // nom de balise capturé une deuxième fois
        }
        $end = $at + strlen($part);
        if ($part === '' || str_starts_with($part, '<!--') || preg_match('~^<(script|style)\b~i', $part)) {
            $out .= $part;
        } elseif ($part[0] !== '<') {
            $t = tq_translate($dec($part));
            $out .= $t === null ? $part : $enc($t);
        } else {
            $out .= preg_replace_callback('~^<[^>"\']*(?:(?:"[^"]*"|\'[^\']*\')[^>"\']*)*>~s', static function (array $tag) use ($dec, $enc): string {
                $names = preg_match('~\btype="(submit|button|reset)"~i', $tag[0]) ? 'placeholder|title|alt|aria-label|value|data-label' : 'placeholder|title|alt|aria-label|content|data-label';
                $s = preg_replace_callback('~(\s(?:' . $names . ')=")([^"]*)(")~i', static function (array $a) use ($dec, $enc): string {
                    $t = str_contains($a[1], ' alt=') ? tq_translate_alt($dec($a[2])) : tq_translate($dec($a[2]));
                    return $t === null ? $a[0] : $a[1] . $enc($t) . $a[3];
                }, $tag[0]);
                return stripos($s, '<html') === 0 ? preg_replace('~\blang="fr"~i', 'lang="en"', $s) : $s;
            }, $part);
        }
    }
    $js = '<script src="public/js/lang.js?v=' . (int) @filemtime(dirname(__DIR__) . '/public/js/lang.js') . '" data-dict="lang/en.json?v=' . (int) @filemtime(dirname(__DIR__) . '/lang/en.json') . '" defer></script>';
    $pos = strripos($out, '</body>');
    return $pos === false ? $out : substr_replace($out, $js, $pos, 0);
}
