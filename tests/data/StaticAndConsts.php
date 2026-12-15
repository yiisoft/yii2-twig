<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\twig\data;

class StaticAndConsts
{
    public const string FIRST_CONST = 'I am a const!';

    public static string $staticVar = 'I am a static var!';

    public static function sticFunction(string $var): string
    {
        return "I am a static function with param {$var}!";
    }
}
