<?php
// Copyright (c) 2024-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved. (https://profmugomes.com.br)

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

declare(strict_types=1);

namespace MiPhantDBLite;

class insert extends database
{
    #[\Deprecated(
    message: 'Utilize o método add',
    since: '5.1.0'
    )]
    public function insertValue(string $name, string $value, string $nickname = ''):self
    {
        $this->sValores[] = [
            'nickname' => $nickname,
            'nome' => $name,
            'valor' => $value
        ];

        return $this;
    }
    
    public function add(string $name, string $value, string $nickname = ''):self
    {
        $this->insertValue($name, $value, $nickname);
        
        return $this;
    }

    public function insert():self
    {
        try {
            $sql = 'INSERT INTO ' . $this->sTable[0] . ' (';

            foreach ($this->sValores as $row) {
                $sql .= $row['nome'] . ',';
            }
            $sql = rtrim($sql, ',');
            $sql .= ') VALUES (';
            if ($this->sPrepare) {
                foreach ($this->sValores as $row) {
                    $sql .= ':' . $row['nome'] . ',';
                }
            } else {
                foreach ($this->sValores as $row) {
                    $sql .= "'{$row['valor']}',";
                }
            }

            $sql = rtrim($sql, ',');
            $sql .= ')';

            if ($this->sPrepare) {
                if ($this->sResult = $this->sConecta->prepare($sql)) {
                    foreach ($this->sValores as $row) {
                        $this->sResult->bindParam(':' . $row['nome'], $row['valor']);
                    }

                    $this->sResult->execute();
                    $this->sFechaResult = true;
                } else {
                    $this->sFechaResult = false;
                }
            } else {
                $this->sConecta->query($sql);
                $this->sFechaResult = false;
            }
        } catch (\SQLite3Exception $ex) {
            $this->log($ex);
        }
        
        $this->sValores = [];
        return $this;
    }

    public function execute():void
    {
        $this->sResult->execute();
    }

    public function idInsert(): int
    {
        return $this->sConecta->lastInsertRowID();
    }
}
