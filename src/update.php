<?php
// Copyright (c) 2024-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved. (https://profmugomes.com.br)

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

declare(strict_types=1);

namespace MiPhantDBLite;

class update extends database
{
    #[\Deprecated(
    message: 'Utilize o método change',
    since: '5.1.0'
    )]
    public function updateValue(string $name, string $value, string $nickname = ''):self
    {
        $this->sValores[] = [
            'nickname' => $nickname,
            'nome' => $name,
            'valor' => $value
        ];

        return $this;
    }
    
    public function change(string $name, string $value, string $nickname = ''): self {
        $this->updateValue($name, $value, $nickname);
        return $this;
    }

    public function update():self
    {
        try {
            $sql = 'UPDATE ' . $this->sTable[0] . ' SET ';
            if ($this->sPrepare) {
                foreach ($this->sValores as $row) {
                    $nickname = $row['nickname'] ?: $row['nome'];
                    $sql .= $row['nome'] . '=:' . $nickname . ',';
                }
            } else {
                foreach ($this->sValores as $row) {
                    $sql .= "{$row['nome']}='{$row['valor']}',";
                }
            }

            $sql = rtrim($sql, ',');
            $sql .= $this->getWhere();

            if ($this->sPrepare) {
                if ($this->sResult = $this->sConecta->prepare($sql)) {
                    foreach ($this->sValores as $row) {
                        $nickname = $row['nickname'] ?: $row['nome'];
                        $this->sResult->bindParam(':' . $nickname, $row['valor']);
                    }

                    foreach ($this->sWhere as $row) {
                        $nickname = $row['nickname'] ?: $row['nome'];
                        $this->sResult->bindParam(':' . $nickname, $row['valor']);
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
        $this->sWhere = [];
        return $this;
    }
}
