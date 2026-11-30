<?php
namespace Grav\Plugin\TNTSearch;

use TeamTNT\TNTSearch\Support\Highlighter;

/**
 * Snippets and highlights for an index built with FoldingTokenizer: a search for "cafe"
 * finds and marks "Café" in the original text, accent and capital letter included.
 *
 * The text is folded one character at a time, remembering which original character each
 * folded byte came from, so a match in the folded text maps back to the original. Meant
 * for plain text, which is what the plugin passes (titles and tag-stripped content).
 */
class FoldingHighlighter extends Highlighter
{
    public function highlight($text, $needle, $tag = 'em', $options = [])
    {
        $this->options = array_merge($this->options, $options);
        [$chars, , $folded, $map] = $this->foldText((string) $text);

        $marked = [];
        foreach ($this->foldWords((string) $needle) as $word) {
            $length = strlen($word);
            for ($pos = strpos($folded, $word); $pos !== false; $pos = strpos($folded, $word, $pos + $length)) {
                $start = $this->charAt($map, $pos);
                $end = $this->charAt($map, $pos + $length - 1) + 1;
                if ($this->options['wholeWord'] && ($this->isWordChar($chars[$start - 1] ?? '') || $this->isWordChar($chars[$end] ?? ''))) {
                    continue;
                }
                for ($i = $start; $i < $end; $i++) {
                    $marked[$i] = true;
                }
            }
        }

        if (!$marked) {
            return $text;
        }

        $attributes = '';
        foreach ($this->options['tagOptions'] as $attr => $value) {
            $attributes .= ' ' . $attr . '="' . $value . '"';
        }

        $out = '';
        $open = false;
        foreach ($chars as $i => $char) {
            if (isset($marked[$i]) !== $open) {
                $open = !$open;
                $out .= $open ? '<' . $tag . $attributes . '>' : '</' . $tag . '>';
            }
            $out .= $char;
        }

        return $open ? $out . '</' . $tag . '>' : $out;
    }

    public function _extractLocations($words, $fulltext)
    {
        [, $offsets, $folded, $map] = $this->foldText((string) $fulltext);

        $locations = [];
        foreach ($this->foldWords(implode(' ', (array) $words)) as $word) {
            $length = strlen($word);
            for ($pos = strpos($folded, $word); $pos !== false; $pos = strpos($folded, $word, $pos + $length)) {
                $locations[] = $offsets[$this->charAt($map, $pos)];
            }
        }

        $locations = array_unique($locations);
        sort($locations);

        return $locations;
    }

    /**
     * Fold text one character (grapheme) at a time.
     *
     * @param string $text
     * @return array [characters, where each character starts in the original text (in
     *               characters, as mb_substr counts), the folded text, folded byte offset => character]
     */
    protected function foldText(string $text): array
    {
        static $cache = [];

        $chars = preg_match_all('/\X/u', $text, $matches) ? $matches[0] : [];
        $offsets = [];
        $folded = '';
        $map = [];
        $offset = 0;
        foreach ($chars as $i => $char) {
            $offsets[$i] = $offset;
            $offset += mb_strlen($char, 'UTF-8');
            $map[strlen($folded)] = $i;
            $folded .= $cache[$char] ?? ($cache[$char] = FoldingTokenizer::fold($char));
        }

        return [$chars, $offsets, $folded, $map];
    }

    /**
     * The search words, split the way the tokenizer splits them, and folded.
     *
     * @param string $needle
     * @return string[]
     */
    protected function foldWords(string $needle): array
    {
        $words = preg_split($this->tokenizer->getPattern(), FoldingTokenizer::fold($needle), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_unique($words);
    }

    /**
     * The original character a folded byte came from (one character can fold to several, like ß to ss).
     */
    protected function charAt(array $map, int $byte): int
    {
        while ($byte > 0 && !isset($map[$byte])) {
            $byte--;
        }

        return $map[$byte] ?? 0;
    }

    protected function isWordChar(string $char): bool
    {
        return $char !== '' && preg_match('/^[\p{L}\p{N}]/u', $char) === 1;
    }
}
