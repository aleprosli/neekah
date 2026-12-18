<?php

use Illuminate\Support\Facades\Schema;

/*
 * MySQL rejects index and foreign key names longer than 64 characters, but the
 * suite runs on SQLite, which accepts any length. Laravel's generated names
 * ("{table}_{columns}_index") grow with the table and column names, so a long
 * composite index passes every test and then fails the production migration.
 */
it('keeps every index and foreign key name within the MySQL 64 character limit', function () {
    $tooLong = [];

    foreach (Schema::getTables() as $table) {
        $tableName = $table['name'];

        foreach (Schema::getIndexes($tableName) as $index) {
            if (strlen($index['name']) > 64) {
                $tooLong[] = $index['name'];
            }
        }

        foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
            $name = strtolower($tableName.'_'.implode('_', $foreignKey['columns']).'_foreign');

            if (strlen($name) > 64) {
                $tooLong[] = $name;
            }
        }
    }

    expect($tooLong)->toBe([]);
});
