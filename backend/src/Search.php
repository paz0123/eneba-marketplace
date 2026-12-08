<?php
declare(strict_types=1);

namespace App;

/**
 * Typo-tolerant name search, no search engine needed.
 *
 * score(query, title) returns 0 (no match) .. ~1.2 (best). The ideas, in the order they are tried:
 *   1. The whole query appears inside the title        -> strong match ("witcher 3" in "the witcher 3 wild hunt")
 *   2. Every query WORD must match some title word (AND), where a word matches if it is
 *        a. a prefix of a title word                   -> partial names ("eld" -> "elden")
 *        b. within a small edit distance of a word     -> typos ("cyberpnk", "witcheer", "hollow nite")
 *           (levenshtein: number of inserts/deletes/replacements; allowed distance grows with word length)
 *   3. Space-insensitive containment ("godofwar" -> "god of war")
 *   4. Last resort: trigram overlap of the two strings (catches heavily scrambled input)
 */
final class Search
{
    public static function score(string $query, string $titleNorm, string $extraNorm = ''): float
    {
        $q = Text::normalize($query);
        if ($q === '') {
            return 1.0;
        }

        // 1. whole query inside the title
        if (str_contains($titleNorm, $q)) {
            return str_starts_with($titleNorm, $q) ? 1.2 : 1.0;
        }

        // 2. word-by-word AND match, against title words plus extra words (platform, publisher)
        $haystackWords = array_values(array_filter(explode(' ', $titleNorm . ' ' . $extraNorm)));
        $total = 0.0;
        $queryWords = array_values(array_filter(explode(' ', $q)));
        foreach ($queryWords as $qw) {
            $best = 0.0;
            foreach ($haystackWords as $hw) {
                $best = max($best, self::wordSimilarity($qw, $hw));
            }
            if ($best === 0.0) {
                $total = -1.0;       // one query word matched nothing: not a result
                break;
            }
            $total += $best;
        }
        if ($total > 0) {
            return round(0.9 * ($total / count($queryWords)), 4);
        }

        // 3. ignoring spaces
        $compactQ = str_replace(' ', '', $q);
        $compactT = str_replace(' ', '', $titleNorm);
        if (strlen($compactQ) >= 4 && str_contains($compactT, $compactQ)) {
            return 0.85;
        }

        // 4. trigram overlap (Jaccard) on space-free strings
        if (strlen($compactQ) >= 5) {
            $a = self::trigrams($compactQ);
            $b = self::trigrams($compactT);
            $inter = count(array_intersect_key($a, $b));
            $union = count($a + $b);
            $jaccard = $union > 0 ? $inter / $union : 0.0;
            // Dividing by the smaller set lets a short, scrambled query still hit a long title
            $containment = min(count($a), count($b)) > 0 ? $inter / min(count($a), count($b)) : 0.0;
            $sim = max($jaccard, $containment * 0.8);
            if ($sim >= 0.55) {
                return round(0.6 * $sim, 4);
            }
        }
        return 0.0;
    }

    /** 0 = no match, up to 0.95 = prefix, lower for typos. */
    private static function wordSimilarity(string $qw, string $hw): float
    {
        if ($qw === $hw) {
            return 1.0;
        }
        $ql = strlen($qw);
        if ($ql >= 2 && str_starts_with($hw, $qw)) {
            return 0.95;                                  // partial name
        }
        $allowed = $ql <= 3 ? 0 : ($ql <= 6 ? 1 : 2);    // longer words tolerate more typos
        if ($allowed === 0) {
            return 0.0;
        }
        // compare against the whole word AND against the same-length prefix (typo + still typing)
        $d = min(
            self::distance($qw, $hw),
            self::distance($qw, substr($hw, 0, $ql)),
            $ql + 1 <= strlen($hw) ? self::distance($qw, substr($hw, 0, $ql + 1)) : 99,
        );
        if ($d > $allowed) {
            return 0.0;
        }
        return 0.8 - 0.1 * $d;
    }

    /**
     * Edit distance where swapping two neighbouring letters costs 1 ("rnig" -> "ring"),
     * which is the most common real typo. (Optimal string alignment / restricted Damerau-Levenshtein.)
     */
    private static function distance(string $a, string $b): int
    {
        $n = strlen($a);
        $m = strlen($b);
        if ($n === 0 || $m === 0) {
            return max($n, $m);
        }
        $d = [];
        for ($i = 0; $i <= $n; $i++) {
            $d[$i][0] = $i;
        }
        for ($j = 0; $j <= $m; $j++) {
            $d[0][$j] = $j;
        }
        for ($i = 1; $i <= $n; $i++) {
            for ($j = 1; $j <= $m; $j++) {
                $cost = $a[$i - 1] === $b[$j - 1] ? 0 : 1;
                $d[$i][$j] = min($d[$i - 1][$j] + 1, $d[$i][$j - 1] + 1, $d[$i - 1][$j - 1] + $cost);
                if ($i > 1 && $j > 1 && $a[$i - 1] === $b[$j - 2] && $a[$i - 2] === $b[$j - 1]) {
                    $d[$i][$j] = min($d[$i][$j], $d[$i - 2][$j - 2] + 1);   // transposition
                }
            }
        }
        return $d[$n][$m];
    }

    /** @return array<string,true> */
    private static function trigrams(string $s): array
    {
        $s = "  $s ";
        $out = [];
        for ($i = 0, $n = strlen($s) - 2; $i < $n; $i++) {
            $out[substr($s, $i, 3)] = true;
        }
        return $out;
    }
}
