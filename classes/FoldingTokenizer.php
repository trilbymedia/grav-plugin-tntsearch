<?php
namespace Grav\Plugin\TNTSearch;

use TeamTNT\TNTSearch\Support\Tokenizer;

/**
 * The default TNTSearch tokenizer with accents folded away, so "Café", "café" and "cafe"
 * are all indexed and searched as "cafe".
 *
 * An index records the tokenizer it was built with, and TNTSearch loads that same tokenizer
 * again for every search, so the folding always matches between indexing and searching.
 */
class FoldingTokenizer extends Tokenizer
{
    /** Latin letters that Unicode does not split into a base letter plus an accent */
    protected const LETTERS = [
        'ß' => 'ss', 'ı' => 'i', 'ł' => 'l', 'ø' => 'o', 'đ' => 'd',
        'ð' => 'd', 'ħ' => 'h', 'æ' => 'ae', 'œ' => 'oe', 'þ' => 'th',
    ];

    public function tokenize($text, $stopwords = [])
    {
        return parent::tokenize(static::fold((string) $text), $stopwords);
    }

    /**
     * Lower case the text and take the accents off Latin and Greek letters.
     *
     * Other scripts keep their marks, so Cyrillic "й" stays "й" and Devanagari vowel signs
     * are untouched. Without the intl Normalizer (Grav 1.7 on a server without ext-intl;
     * Grav 2 always ships a polyfill), only the case and the letters above are folded.
     *
     * @param string $text
     * @return string
     */
    public static function fold(string $text): string
    {
        if (preg_match('/[^\x00-\x7F]/', $text) === 1 && class_exists(\Normalizer::class)) {
            $decomposed = \Normalizer::normalize($text, \Normalizer::FORM_D);
            if (is_string($decomposed)) {
                $stripped = preg_replace('/(?<=[\p{Latin}\p{Greek}])[\x{0300}-\x{036F}]+/u', '', $decomposed);
                $text = \Normalizer::normalize($stripped ?? $decomposed, \Normalizer::FORM_C) ?: $text;
            }
        }

        return strtr(mb_convert_case($text, MB_CASE_FOLD, 'UTF-8'), static::LETTERS);
    }
}
