<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\twig\data;

use yii\base\Model;

/**
 * Singer
 */
class Singer extends Model
{
    public ?string $firstName = null;
    public ?string $lastName = null;
    public ?string $test = null;
}
