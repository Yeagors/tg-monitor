<?php

declare(strict_types=1);

namespace App\Services\Matching;

use App\Models\Filter;
use App\Models\Post;

/**
 * Дешёвый пре-фильтр: отсекает посты до вызова Claude.
 *
 * Если у фильтра заданы ключевые слова — пост считается кандидатом только
 * когда встречает хотя бы одно из них (регистронезависимо, OR). Если ключей
 * нет — кандидатом становится любой непустой пост (полагаемся на Claude).
 * Так экономим API-вызовы: модель зовём только на реально похожих постах.
 */
final class KeywordPrefilter
{
    /**
     * Проверяет, стоит ли отдавать пост в Claude по данному фильтру
     */
    public function passes(Filter $filter, Post $post): bool
    {
        $text = trim((string) $post->text);
        if ($text === '') {
            return false;
        }

        $keywords = array_filter(array_map('trim', $filter->keywords ?? []));
        if ($keywords === []) {
            return true;
        }

        $haystack = mb_strtolower($text);
        foreach ($keywords as $keyword) {
            if ($keyword !== '' && mb_strpos($haystack, mb_strtolower($keyword)) !== false) {
                return true;
            }
        }

        return false;
    }
}
