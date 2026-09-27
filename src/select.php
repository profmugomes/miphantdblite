<?php
// Copyright (c) 2024-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved. (https://profmugomes.com.br)

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

declare(strict_types=1);

namespace MiPhantDBLite;

class select extends database
{
    protected array $sRows = [];

    public function select():void
    {
        try {
            $sql = 'SELECT ';
            $sql .= (empty($this->sColumns)) ? '*' : implode(', ', $this->sColumns);
            $sql .= ' FROM ' . implode(' INNER JOIN ', $this->sTable);
            $sql .= $this->getWhere() . $this->getOrder() . $this->getLimit();
 
            if ($this->sPrepare) {
                if ($this->sResult = $this->sConecta->prepare($sql)) {
                    $sIn = 1;
                    foreach ($this->sWhere as $row) {
                        if ($row['like']) {
                            $sLike = '%' . $row['valor'] . '%';
                            $this->sResult->bindParam(':' . $row['nome'], $sLike);
                        } else {
                            if ($row['in']) {
                                $this->sResult->bindParam(':' . $row['nome'] . $sIn, $row['valor']);
                                $sIn += 1;
                            } else {
                                $this->sResult->bindParam(':' . $row['nome'], $row['valor']);
                            }
                        }
                    }

                    $this->sData = $this->sResult->execute();
                    $this->sFechaResult = true;
                } else {
                    $this->sFechaResult = false;
                }
            } else {
                $this->sResult = $this->sConecta->query($sql);
                $this->sFechaResult = true;
            }
        } catch (\SQLite3Exception $ex) {
            error_log($ex->__toString());
        }
    }

    public function fetch():array|false
    {
        return ($this->sPrepare) ? $this->sData->fetchArray() : $this->sResult->fetchArray();
    }

    public function rows(array $values):void
    {
        $this->sRows = $values;
    }

    public function row(string $name): string|int
    {
        return empty($this->sRows[$name]) ? '' : $this->sRows[$name];
    }
}
