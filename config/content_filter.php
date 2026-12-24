<?php
/**
 * config/content_filter.php
 * Modération automatique (module 4) : détecte les mots interdits dans le commentaire d'une review.
 * Pour ajouter / retirer un mot, il suffit de modifier la liste BANNED_WORDS ci-dessous.
 *
 * La comparaison ignore la casse et les accents, et ne cherche que des MOTS ENTIERS
 * ("scam" est détecté, "scampi" non).
 */
class ContentFilter
{
    public const BANNED_WORDS = [
        // English
        'idiot', 'stupid', 'scam', 'scammer', 'fraud', 'shit', 'fuck', 'bitch', 'asshole', 'bastard',
        // Français
        'merde', 'connard', 'connasse', 'salope', 'arnaque', 'escroc', 'putain', 'enculé',
        // Tunisien (écriture latine)
        'zebi', 'zebbi',
    ];

    /** Met en minuscules et retire les accents (é -> e). */
    private static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        return $converted !== false && $converted !== '' ? $converted : $text;
    }

    /**
     * @return string|null le premier mot interdit trouvé, ou null si le texte est propre
     */
    public static function findBannedWord(string $text): ?string
    {
        $haystack = ' ' . preg_replace('/[^a-z0-9]+/', ' ', self::normalize($text)) . ' ';
        foreach (self::BANNED_WORDS as $word) {
            $needle = ' ' . preg_replace('/[^a-z0-9]+/', ' ', self::normalize($word)) . ' ';
            if (str_contains($haystack, $needle)) {
                return $word;
            }
        }
        return null;
    }
}
