<?php

declare(strict_types=1);

namespace App\Services\Matching;

use RuntimeException;

/**
 * Ошибка матчинга: ключ не настроен или API вернул неожиданный ответ.
 */
final class MatcherException extends RuntimeException {}
