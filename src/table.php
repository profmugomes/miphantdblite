<?php
// Copyright (c) 2024-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved. (https://profmugomes.com.br)

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

declare(strict_types=1);

namespace MiPhantDBLite;

class table extends database
{
    public bool $ctInteger = false;
    public bool $ctNull = false;
    public bool $ctPrimaryKey = false;
    public bool $ctAutoIncrement = false;
    public string|bool $ctDefaultValue = '';

    private array $ctColumn = [];

    private function clean():void
    {
        $this->ctInteger = false;
        $this->ctNull = false;
        $this->ctAutoIncrement = false;
        $this->ctPrimaryKey = false;
        $this->ctDefaultValue = '';
    }

    private function cleanAll():void
    {
        $this->clean();
        $this->ctColumn = [];
        $this->sTable = [];
    }

    public function setInt():self
    {
        $this->ctInteger = true;
        return $this;
    }

    public function setNull():self
    {
        $this->ctNull = true;
        return $this;
    }

    public function primaryKey():self
    {
        $this->ctPrimaryKey = true;
        return $this;
    }

    public function autoIncrement():self
    {
        $this->ctAutoIncrement = true;
        return $this;
    }

    public function defaultValue(string $value):self
    {
        $this->ctDefaultValue = $value;
        return $this;
    }

    public function insertColumn(string $name):self
    {
        $sql = $name;
        $sql .= ($this->ctInteger) ? ' INTEGER' : ' TEXT';
        $sql .= ($this->ctNull) ? ' NULL' : ' NOT NULL';
        $sql .= ($this->ctPrimaryKey) ? ' PRIMARY KEY' : '';
        $sql .= ($this->ctAutoIncrement) ? ' AUTOINCREMENT' : '';

        $this->ctColumn[] = $sql;

        $this->ctInteger = false;
        $this->ctNull = false;
        $this->ctPrimaryKey = false;
        $this->ctAutoIncrement = false;
        $this->ctDefaultValue = false;
        return $this;
    }

    public function create():void
    {
        try {
            $sql = 'CREATE TABLE IF NOT EXISTS ' . $this->sTable[0] . ' (' . implode(',', $this->ctColumn) . ');';
            $this->sConecta->exec($sql);
            $this->cleanAll();
        } catch (\SQLite3Exception $ex) {
            error_log($ex->__toString());
        }
    }

    public function exec(string $sql):void
    {
        $this->sConecta->exec($sql);
    }
}
