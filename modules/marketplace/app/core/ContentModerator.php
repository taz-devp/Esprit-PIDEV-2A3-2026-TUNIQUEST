<?php
declare(strict_types=1);

/**
 * Modération automatique du texte d'une annonce (règles, sans service externe : fonctionne hors ligne).
 *
 * check($text) => ['flagged' => bool, 'reasons' => string[]]
 * $allowContactInfo = true : n'est pas signalé un email / téléphone (annonces : les coordonnées sont normales).
 * Un texte "flagged" n'est pas refusé : l'annonce est enregistrée avec le statut "en_attente" et n'apparaît
 * au Front Office qu'après validation par un administrateur (Back Office > Annonces).
 */
final class ContentModerator
{
    private static ?array $config = null;

    /** @return array{flagged: bool, reasons: string[]} */
    public static function check(string $text, bool $allowContactInfo = false): array
    {
        $cfg = self::config();
        $reasons = [];

        // 1) Insultes (normalisation : minuscules, sans accents, leet speak, lettres répétées)
        $plain = self::stripAccents(mb_strtolower($text, 'UTF-8'));
        $leet  = strtr($plain, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's']);
        $bad = [];
        foreach ($cfg['profanity'] as $w) {
            $bad[self::collapse($w)] = true;
        }
        $tokens = preg_split('/[^a-z]+/', $leet, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($tokens as $t) {
            // le mot lui-même, ou son pluriel ("idiots", "connards")
            if (isset($bad[self::collapse($t)]) || isset($bad[self::collapse(rtrim($t, 'sx'))])) {
                $reasons[] = 'Offensive language ("' . $t . '")';
                break;
            }
        }

        // 2) Liens, emails, numéros de téléphone (spam / démarchage)
        if (preg_match('~(https?://|www\.|\b[a-z0-9-]+\.(com|net|org|tn|fr|io|me|info|biz|xyz|shop)\b)~i', $text)) {
            $reasons[] = 'Contains a link';
        }
        if (!$allowContactInfo && preg_match('/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i', $text)) {
            $reasons[] = 'Contains an email address';
        }
        if (!$allowContactInfo && preg_match('/(?:\d[\s.\-]?){' . (int) $cfg['min_digits_phone'] . ',}/', $text)) {
            $reasons[] = 'Contains a phone number';
        }

        // 3) Caractères répétés, MAJUSCULES, mot répété
        if (preg_match('/(.)\1{' . (int) $cfg['max_repeated_chars'] . ',}/u', $text)) {
            $reasons[] = 'Repeated characters';
        }
        $letters = preg_replace('/[^\p{L}]/u', '', $text) ?? '';
        $nb = mb_strlen($letters, 'UTF-8');
        if ($nb >= $cfg['min_letters_for_caps']) {
            $upper = mb_strlen(preg_replace('/[^\p{Lu}]/u', '', $letters) ?? '', 'UTF-8');
            if ($upper / $nb > $cfg['max_caps_ratio']) {
                $reasons[] = 'Excessive capital letters';
            }
        }
        $words = array_filter(preg_split('/[^\p{L}]+/u', mb_strtolower($text, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: [],
            static fn(string $w): bool => mb_strlen($w, 'UTF-8') >= 3);
        if ($words) {
            $max = max(array_count_values($words));
            if ($max >= $cfg['max_word_repeat']) {
                $reasons[] = 'Repeated words (spam)';
            }
        }

        return ['flagged' => $reasons !== [], 'reasons' => $reasons];
    }

    /** Raisons => texte court stocké dans annonce.note_moderation (255 caractères max). */
    public static function note(array $reasons): ?string
    {
        return $reasons ? mb_substr(implode(' · ', $reasons), 0, 255, 'UTF-8') : null;
    }

    private static function collapse(string $s): string
    {
        return preg_replace('/(.)\1+/', '$1', $s) ?? $s;
    }

    private static function stripAccents(string $s): string
    {
        return strtr($s, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ÿ' => 'y', 'ñ' => 'n',
        ]);
    }

    private static function config(): array
    {
        return self::$config ??= require APP . '/config/moderation.php';
    }
}
