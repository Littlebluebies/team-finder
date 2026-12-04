<?php

use yii\db\Migration;

/**
 * 6-digit email codes. Only the SHA-256 of a code is stored, like access tokens.
 * Existing accounts start unverified on purpose: everyone verifies once.
 */
class m261204_000001_add_email_verification extends Migration
{
    public function safeUp()
    {
        $this->addColumn('user', 'email_verified_at', $this->dateTime()->null());
        $this->addColumn('user', 'email_code_hash', $this->char(64)->null());
        $this->addColumn('user', 'email_code_expires_at', $this->dateTime()->null());
        $this->addColumn('user', 'email_code_sent_at', $this->dateTime()->null());
        $this->addColumn('user', 'email_code_attempts', $this->tinyInteger()->unsigned()->notNull()->defaultValue(0));
    }

    public function safeDown()
    {
        $this->dropColumn('user', 'email_code_attempts');
        $this->dropColumn('user', 'email_code_sent_at');
        $this->dropColumn('user', 'email_code_expires_at');
        $this->dropColumn('user', 'email_code_hash');
        $this->dropColumn('user', 'email_verified_at');
    }
}
