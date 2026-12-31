<?php
/**
 * app/config/moderation.php
 * Paramètres de la modération automatique des avis (ContentModerator).
 * Modifiable sans toucher au code : ajoutez simplement des mots à la liste.
 */
return [
    // Mots interdits (minuscules, sans accents). La détection ignore la casse, les accents,
    // les lettres répétées ("idiiiot") et le "leet speak" ("1diot", "m3rde").
    'profanity' => [
        'idiot', 'idiote', 'imbecile', 'stupid', 'stupide', 'moron', 'dumb',
        'connard', 'connasse', 'con', 'salaud', 'salope', 'pute', 'putain', 'merde', 'enculer', 'encule', 'batard',
        'fuck', 'fucking', 'shit', 'bitch', 'asshole', 'bastard', 'dick', 'crap',
    ],
    'max_caps_ratio'      => 0.70,   // au-delà de 70 % de majuscules (texte d'au moins 15 lettres) => "cris"
    'min_letters_for_caps' => 15,
    'max_repeated_chars'  => 5,      // "aaaaaa", "!!!!!!"
    'max_word_repeat'     => 5,      // le même mot répété 5 fois ou plus
    'min_digits_phone'    => 8,      // suite de 8 chiffres ou plus = numéro de téléphone (spam / démarchage)
];
