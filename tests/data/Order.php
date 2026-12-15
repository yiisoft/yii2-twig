<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yiiunit\twig\data;

use Override;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Connection;

/**
 * Class Order
 *
 * @property integer $id
 * @property integer $customer_id
 * @property integer $created_at
 * @property string $total
 * @property-read Order $customer
 */
class Order extends ActiveRecord
{
    private static ?Connection $db = null;

    #[Override]
    public static function getDb(): Connection
    {
        return self::$db ??= new Connection(['dsn' => 'sqlite::memory:']);
    }

    public static function setUp(): void
    {
        static::getDb()->createCommand(<<<SQL
CREATE TABLE "order" (
  id INTEGER NOT NULL,
  customer_id INTEGER NOT NULL,
  created_at INTEGER NOT NULL,
  total decimal(10,0) NOT NULL,
  PRIMARY KEY (id)
);
SQL
        )->execute();
    }

    #[Override]
    public static function tableName(): string
    {
        return 'order';
    }

    /** @return ActiveQuery<Order> */
    public function getCustomer(): ActiveQuery
    {
        return $this->hasOne(Order::class, ['id' => 'customer_id']);
    }
}
