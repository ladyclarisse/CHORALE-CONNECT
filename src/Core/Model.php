<?php
namespace App\Core;

class Model {
    protected static function db(): \PDO
    {
        return db();
    }
}
