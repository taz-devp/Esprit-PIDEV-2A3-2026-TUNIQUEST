<?php
/**
 * Images COMMUNES du site. Si l'admin n'a pas mis de photo, on choisit une vraie photo
 * de public/images/photos/ d'après les mots du titre (la première ligne qui correspond gagne).
 * Auteurs et licences : core/photo_credits.php.
 */
function tq_scene(string $text, int $id = 0, string $default = 'medina'): string
{
    static $map = [
        'chambre|suite'                                   => ['chambre1', 'chambre2'],
        'faune|oiseau|flamant|ichkeul'                    => ['flamants'],
        'berb[èe]re|guermassa|tataouine|ksar|chenini|explorateur' => ['berbere'],
        'festival|jazz|concert|musi|spectacle|soir[ée]e|el jem' => ['concert'],
        'livre|book|lecture|auteur|conf[ée]rence'         => ['livres'],
        'photo'                                           => ['photo'],
        '[ée]co-?respons|environnement'                   => ['nature'],
        'poterie|potier|c[ée]rami|artisan|souvenir|tapis|cadeau|produit|r[ée]duction' => ['poterie'],
        'olive'                                           => ['jarres'],
        'bivouac|camping|\btente'                         => ['trek'],
        '4x4|quad|v[ée]hicule|transport|voiture'          => ['desert4x4'],
        'kerkennah|p[êe]che'                              => ['kerkennah'],
        'aventure sahara'                                 => ['dunes'],
        'city break'                                      => ['sidibou'],
        'oasis|chebika|tozeur|cascade'                    => ['oasis'],
        'circuit nord|errimel|cap blanc|dunes et sentiers' => ['epave'],
        'aiguilles'                                       => ['aiguilles'],
        'kroumirie|draham|for[êe]t|nord vert'             => ['foret'],
        'tabarka'                                         => ['aiguilles'],
        'ribat|sousse|monastir|borj|mahdia'               => ['ribat'],
        'culture|mus[ée]e|bardo|mosa'                     => ['musee'],
        'sidi bou|la marsa|hammamet'           => ['sidibou'],
        'carthage|dougga|ruines|antique|romain'           => ['carthage'],
        'port|bizerte'                                    => ['port'],
        'd[ée]sert|sahara|douz|dune|chott|matmata'        => ['dunes', 'trek'],
        'randonn|montagne|mont |chambi|outdoor|nature'    => ['nature'],
        'poisson|fruits de mer'                           => ['poisson'],
        'cuisine|gastronom|saveur|march[ée]'              => ['epices'],
        'table|couscous|brik|restaurant|tunisienne|m[ée]diterran' => ['sidibou', 'couscous', 'epices', 'legumes'],
        'h[ôo]tel|residence|h[ée]bergement'               => ['plage', 'piscine', 'piscine-nuit', 'bassin-nuit'],
        'plage|djerba|\bmer\b|c[ôo]te|baln'               => ['plage'],
        'd[ée]tente|spa|relax|bien-[êe]tre'               => ['piscine'],
        'm[ée]dina|tunis|souk|kairouan'                   => ['medina'],
        'visite|guide'                                    => ['sidibou'],
    ];
    // noms utilisés par les pages quand aucun mot ne correspond
    static $names = ['guide' => 'nature', 'trophee' => 'ribat', 'cadeau' => 'poterie', 'table1' => 'legumes', 'hotel1' => 'piscine'];
    foreach ($map as $words => $photos) {
        if (preg_match('/' . $words . '/iu', $text)) {
            return tq_photo($photos[$id % count($photos)]);
        }
    }
    return tq_photo($names[$default] ?? $default);
}

function tq_photo(string $name): string
{
    return 'public/images/photos/' . $name . '.jpg';
}

/** Photo choisie par l'admin, sinon photo du thème. */
function tq_image(?string $url, string $text, int $id = 0, string $default = 'medina'): string
{
    $url = trim((string) $url);
    return $url !== '' ? $url : tq_scene($text, $id, $default);
}

/** Balise <img> ; si une photo en ligne ne charge pas, la photo du thème prend sa place. */
function tq_img(?string $url, string $text, int $id = 0, string $default = 'medina', string $attrs = ''): string
{
    $h = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    $scene = tq_scene($text, $id, $default);
    $src = tq_image($url, $text, $id, $default);
    $fallback = $src !== $scene ? ' onerror="this.onerror=null;this.src=\'' . $h($scene) . '\'"' : '';
    return '<img src="' . $h($src) . '" alt="' . $h($text) . '" loading="lazy"' . $fallback . ' ' . $attrs . '>';
}

/** Photo envoyée par un formulaire : vérifiée puis copiée dans uploads/. Retourne [erreur|null, chemin|'']. */
function tq_upload(string $field): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_int($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, ''];
    }
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) {
        return ["Photo trop lourde ou envoi échoué (2 Mo maximum).", ''];
    }
    // Le type est lu dans le contenu du fichier, jamais dans le nom envoyé par le navigateur.
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if ($ext === null) {
        return ["Le fichier doit être une photo JPG, PNG ou WEBP.", ''];
    }
    $path = 'uploads/' . bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], dirname(__DIR__) . '/' . $path)) {
        return ["Impossible d'enregistrer la photo (dossier uploads).", ''];
    }
    return [null, $path];
}
