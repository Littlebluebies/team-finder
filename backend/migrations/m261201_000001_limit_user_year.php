<?php

use yii\db\Migration;

/**
 * RMUTT bachelor programmes run 4–5 years; year 5 now means "ปี 5 ขึ้นไป".
 */
class m261201_000001_limit_user_year extends Migration
{
    public function safeUp()
    {
        $this->update('user', ['year' => 5], ['>', 'year', 5]);
        $this->dropCheck('ck_user_year', 'user');
        $this->addCheck('ck_user_year', 'user', 'year BETWEEN 1 AND 5');
    }

    public function safeDown()
    {
        $this->dropCheck('ck_user_year', 'user');
        $this->addCheck('ck_user_year', 'user', 'year BETWEEN 1 AND 8');
    }
}
