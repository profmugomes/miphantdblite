<?php
// Copyright (c) 2024-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved. (https://profmugomes.com.br)

// Licensed under the PolyForm Perimeter License 1.0.1.
// See LICENSE.md for details.

declare(strict_types=1);

namespace MiPhantDBLite;

class database
{
    protected mixed $sConecta;
    protected mixed $sResult;
    protected mixed $sData;

    protected bool $sPrepare = false;
    protected bool $sFechaResult = true;

    // Select
    protected array $sColumns = [];

    // Select, Insert, Update e Delete
    protected array $sTable = [];

    // Insert e Update
    protected array $sValores = [];

    // Where para Select, Update e Delete
    protected array $sWhere = [];
    private bool $sWhereColumn = false;
    private bool $sAnd = true;
    private bool $sLike = false;
    private bool $sIn = false;

    protected array $sOrders = [];
    private bool $sAsc = true;

    protected string $sLimit = '';

    public const READWRITE = \SQLITE3_OPEN_READWRITE;
    public const CREATEONLY = \SQLITE3_OPEN_CREATE;
    public const READONLY = \SQLITE3_OPEN_READONLY;

    public function __construct(string|array $data, int $options = \SQLITE3_OPEN_READWRITE | \SQLITE3_OPEN_CREATE)
    {
        try {
            $sFilename = is_array($data) ? $data['filename'] : $data;
            $this->sConecta = new \SQLite3($sFilename, $options);
        } catch (\SQLite3Exception $ex) {
            $this->log($ex);
            exit;
        }
    }

    public function activatePrepared():self {
        $this->sPrepare = true;
        return $this;
    }

    public function column(string $name):self {
        $this->sColumns[] = $name;
        return $this;
    }

    public function table(string $name):self {
        $this->sTable[] = $name;
        return $this;
    }

    public function or():self {
        $this->sAnd = false;
        return $this;
    }

    public function like():self {
        $this->sLike = true;
        return $this;
    }

    public function compareColumns():self {
        $this->sWhereColumn = true;
        return $this;
    }

    public function in():self {
        $this->sIn = true;
        return $this;
    }

    public function where(string $name, string|int $value, string $nickname = ''):self {
        $sAndOr = ($this->sAnd) ? ' AND ' : ' OR ';
        $this->sWhere[] = [
            'nickname' => $nickname,
            'nome' => $name,
            'valor' => $value,
            'andor' => $sAndOr,
            'like' => $this->sLike,
            'column' => $this->sWhereColumn,
            'in' => $this->sIn
        ];

        $this->sAnd = true;
        $this->sLike = false;
        $this->sWhereColumn = false;
        $this->sIn = false;
        return $this;
    }

    #[\Deprecated(
        message: 'Utilize diretamente o order para definir a ordem',
        since: '5.1.0'
    )]
    public function desc():self {
        $this->sAsc = false;
        return $this;
    }

    public function order(string $name, bool $order = true):self {
        if (!$this->sAsc) {
            $order = false;
        }
        
        $sOrder = ($order) ? ' ASC ' : ' DESC ';

        $this->sOrders[] = [
            'nome' => $name,
            'ordem' => $sOrder
        ];

        $this->sAsc = true;
        return $this;
    }

    public function limit(int $page = 0, int $amount = 1):self {
        $this->sLimit = sprintf('%d,%d', $page, $amount);
        return $this;
    }

    protected function getWhere(): string {
        $sql = '';

        if (!empty($this->sWhere)) {
            $sql .= ' WHERE ';

            $sIn = 1;
            foreach ($this->sWhere as $row) {
                if (empty($row['column'])) {
                    if ($this->sPrepare) {
                        $nickname = $row['nickname'] ?: $row['nome'];
                        if (empty($row['like'])) {
                            if ($row['in']) {
                                $sql .= $row['nome'] . '=:' . $nickname . $sIn . $row['andor'];
                                $sIn += 1;
                            } else {
                                $sql .= $row['nome'] . '=:' . $nickname . $row['andor'];
                            }
                        } else {
                            $sql .= $row['nome'] . ' LIKE :' . $nickname . $row['andor'];
                        }
                    } else {
                        if (empty($row['like'])) {
                            if (is_int($row['valor'])) {
                                $sql .= $row['nome'] . '=' . $row['valor'] . $row['andor'];
                            } else {
                                $sql .= $row['nome'] . '="' . $row['valor'] . '"';
                            }
                        } else {
                            if (is_int($row['valor'])) {
                                $sql .= $row['nome'] . ' LIKE '. $row['valor'] . $row['andor'];
                            } else {
                                $sql .= $row['nome'] . ' LIKE "%' . $row['valor'] . '%"' . $row['andor'];
                            }
                        }
                    }
                } else {
                    if (empty($row['like'])) {
                        $sql .= $row['nome'] . '=' . $row['value'] . $row['andor'];
                    } else {
                        $sql .= $row['nome'] . ' LIKE ' . $row['value'] . $row['andor'];
                    }
                }
            }

            $sql = rtrim($sql, ' AND ');
            $sql = rtrim($sql, ' OR ');
        }

        return $sql;
    }

    protected function getOrder(): string {
        $sql = '';
        if (!empty($this->sOrders)) {
            $sql .= ' ORDER BY ';
            foreach ($this->sOrders as $row) {
                $sql .= $row['nome'] . ' ' . $row['ordem'] . ',';
            }

            $sql = rtrim($sql, ',');
        }
        return $sql;
    }

    protected function getLimit(): string {
        $sql = (empty($this->sLimit)) ? '' : " LIMIT {$this->sLimit} ";
        return $sql;
    }
    
    protected function log(mixed $ex) {
        error_log($ex->__toString);
    }

    public function close():void {
        if ($this->sFechaResult) {
            if ($this->sPrepare) {
                $this->sData = null;
                $this->sResult->Close();
            } else {
                $this->sResult = null;
            }
        }

        $this->sConecta->close();
    }
}
