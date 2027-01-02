<?php

namespace App\Enums;

use App\Enums\Concerns\TranslatesLabel;

enum Gender: string
{
    use TranslatesLabel;

    case Male = 'male';
    case Female = 'female';

    public function label(): string
    {
        return match ($this) {
            self::Male => __('enums.gender.male'),
            self::Female => __('enums.gender.female'),
        };
    }
}
