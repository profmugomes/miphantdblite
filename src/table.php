<?php
// Copyright (c) 2024-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved. (https://profmugomes.com.br)

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

declare(strict_types=1);

namespace MiPhantDBLite;

class table extends database
{
    private bool $ctInteger = false;
    private bool $ctReal = false;
    private bool $ctBlob = false;
    private bool $ctNull = false;
    private bool $ctPrimaryKey = false;
    private bool $ctAutoIncrement = false;
    private string|int|float $ctDefaultValue = '';
    
    public const TypeText = 'TEXT';
    public const TypeInteger = 'INTEGER';
    public const TypeReal = 'REAL';
    public const TypeBlob = 'BLOB';
    
    private array $ctColumn = [];

    private function clean():void
    {
        $this->ctInteger = false;
        $this->ctReal = false;
        $this->ctBlob = false;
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
    
    public function setReal():self
    {
        $this->ctReal = true;
        return $this;
    }
    
    public function setBlob():self
    {
        $this->ctBlob = true;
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

    public function defaultValue(string|int|float $value):self
    {
        $this->ctDefaultValue = $value;
        return $this;
    }

    public function insertColumn(string $name):self
    {
        $sql = $name;
        
        if ($this->ctReal) {
            $sql .= ' REAL';
        } elseif ($this->ctBlob) {
            $sql .= ' BLOB';
        } elseif ($this->ctInteger) {
            $sql .= ' INTEGER';
        } else {
            $sql .= ' TEXT';
        }
        
        if (is_float($this->ctDefaultValue) || is_integer($this->ctDefaultValue)) {
            $sDefaultValue = $this->ctDefaultValue;
        } else {
            $sDefaultValue = "'{$this->ctDefaultValue}'";
        }
        
        $sql .= (empty($this->ctDefaultValue)) ? '' : " DEFAULT $sDefaultValue";
        
        $sql .= ($this->ctNull) ? ' NULL' : ' NOT NULL';
        $sql .= ($this->ctPrimaryKey) ? ' PRIMARY KEY' : '';
        $sql .= ($this->ctAutoIncrement) ? ' AUTOINCREMENT' : '';
             
        $this->ctColumn[] = $sql;

        $this->ctInteger = false;
        $this->ctNull = false;
        $this->ctPrimaryKey = false;
        $this->ctAutoIncrement = false;
        $this->ctDefaultValue = '';
        
        return $this;
    }

    public function create():self
    {
        try {
            $sql = 'CREATE TABLE IF NOT EXISTS ' . $this->sTable[0] . ' (' . implode(',', $this->ctColumn) . ');';
            $this->sConecta->exec($sql);
        } catch (\SQLite3Exception $ex) {
            $this->log($ex);
        }
        
        $this->cleanAll();        
        return $this;
    }
    
    public function alterAdd():self {
        try {
            $sql = 'ALTER TABLE ' . $this->sTable[0] . ' ADD COLUMN ' . implode('', $this->ctColumn);
            $this->sConecta->exec($sql);
        } catch(\SQLite3Exception $ex) {
            $this->log($ex);
        }
        
        $this->cleanAll();
        return $this;
    }
    
    public function renameColumn(string $oldName, string $newName):self {
        try {
            $sql = 'ALTER TABLE ' . $this->sTable[0]
            . ' RENAME COLUMN ' . $oldName
            . ' TO ' . $newName;
            $this->sConecta->exec($sql);
        } catch(\SQLite3Exception $ex) {
            $this->log($ex);
        }
        
        $this->cleanAll();
        return $this;
    }
    
    public function alterType(string $column, string $newType):self {
        try {
            $table = $this->sTable[0];
            $tempTable = $table . '_new_' . time();
            
            // 1. Lê a estrutura atual da tabela
            $columns = [];
            $res = $this->sConecta->query('PRAGMA table_info(' . $table . ')');
            while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
                $columns[] = $row;
            }
            
            // 2. Monta a nova definição (só altera o tipo da coluna alvo)
            $newColumnsSql = [];
            $cols = [];
            
            foreach ($columns as $col) {
                $name = $col['name'];
                $type = ($name === $column) ? $newType : $col['type'];
                
                $def = $name . ' ' . $type;
                if (!empty($col['notnull'])) $def .= ' NOT NULL';
                if ($col['dflt_value'] !== null) $def .= ' DEFAULT ' . $col['dflt_value'];
                if (!empty($col['pk'])) $def .= ' PRIMARY KEY';
                
                $newColumnsSql[] = $def;
                $cols[] = $name;
            }
            
            $colsList = implode(', ', $cols);
            
            // 3. Rebuild em transação: cria nova tabela, copia, dropa a original e só então renomeia a nova para o nome original.
            $this->sConecta->exec('BEGIN TRANSACTION');
            
            $this->sConecta->exec(
                'CREATE TABLE ' . $tempTable
                . ' (' . implode(', ', $newColumnsSql) . ')'
            );
            
            $this->sConecta->exec(
                'INSERT INTO ' . $tempTable . ' (' . $colsList . ') '
                . 'SELECT ' . $colsList . ' FROM ' . $table
            );
            
            $this->sConecta->exec('DROP TABLE ' . $table);
            $this->sConecta->exec(
                'ALTER TABLE ' . $tempTable . ' RENAME TO ' . $table
            );
            
            $this->sConecta->exec('COMMIT');
        } catch(\SQLite3Exception $ex) {
            $this->sConecta->exec('ROLLBACK');
            $this->log($ex);
        }
        
        $this->cleanAll();
        return $this;
    }
    
    public function checkColumn():void {
        $txt = false;
        try {
            $sNome = explode(' ', $this->ctColumn[0])[0];
            
            $sql = 'PRAGMA table_info(' . $this->sTable[0] . ')';
            if ($query = $this->sConecta->query($sql)) {
                
                while ($row = $query->fetchArray(SQLITE3_ASSOC)) {
                    if ($row['name'] == $sNome) {
                        $txt = true;
                        break;
                    }
                }
                $query->finalize();
            }
        } catch(\SQLite3Exception $ex) {
            $this->log($ex);
        }
        
        if (!$txt) {
            $this->alterAdd();
            return;
        }
        
        $this->cleanAll();
    }

    public function exec(string $sql):void
    {
        $this->sConecta->exec($sql);
    }
}
