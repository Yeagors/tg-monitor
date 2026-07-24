<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Ниша объявлений. От неё зависят дефолтные подсказки в форме фильтра
 * и акценты в промпте матчинга.
 */
enum Niche: string
{
    case Sale = 'sale';
    case Rent = 'rent';
    case Jobs = 'jobs';

    /**
     * Возвращает человекочитаемое название ниши
     */
    public function label(): string
    {
        return match ($this) {
            self::Sale => 'Продажа (авто/техника)',
            self::Rent => 'Аренда жилья',
            self::Jobs => 'Вакансии / фриланс',
        };
    }

    /**
     * Возвращает пример критериев для подсказки в форме
     */
    public function placeholder(): string
    {
        return match ($this) {
            self::Sale => 'Toyota Camry не старше 2018, до 2 млн, Москва или область, без ДТП, не перекуп',
            self::Rent => 'двушка в центре до 80к, не первый этаж, можно с котом, рядом с метро',
            self::Jobs => 'удалёнка, Laravel/PHP, senior, от 250к, без созвонов по ночам',
        };
    }

    /**
     * Возвращает массив опций для селектов
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
