# MiPhantDBLite

**MiPhantDBLite** é uma biblioteca leve, minimalista e fluente escrita em PHP para trabalhar com **SQLite3**, focada em simplicidade, baixo consumo de recursos e controle sobre o SQL gerado.

Sem ORM pesado, sem abstrações mágicas: apenas SQL claro, previsível e encadeável.

---

## ✨ Características

- Abstração leve sobre SQLite3.
- API fluente (encadeável).
- Suporte a SELECT, INSERT, UPDATE e DELETE.
- Suporte opcional a Prepared Statements.
- Construção dinâmica de WHERE, ORDER BY e LIMIT.
- Suporte a condições AND e OR.
- Suporte a LIKE.
- Criação e gerenciamento de tabelas via código.
- Definição de tipos TEXT, INTEGER, REAL e BLOB.
- Suporte a PRIMARY KEY e AUTOINCREMENT.
- Definição de valores DEFAULT.
- Definição de colunas NULL e NOT NULL.
- Adição de colunas em tabelas existentes.
- Renomeação de colunas.
- Alteração do tipo de dados de colunas por reconstrução da tabela.
- Verificação da existência de colunas.
- Execução de instruções SQL personalizadas.
- Zero dependências externas.
- Compatível com PHP 8.4 ou superior.

---

## 📦 Instalação

### Via Composer (recomendado)

```bash
composer require profmugomes/miphantdblite
```

### Manual

Copie os arquivos da pasta `MiPhantDBLite` para o seu projeto e utilize `require` de cada arquivo ou utilize o autoload após utilizar `composer install`.

---

## 🔌 Conexão com o banco SQLite

Para estabelecer uma conexão, instancie a classe correspondente à operação desejada.

```php
use MiPhantDBLite\select;

require dirname(__DIR__) . '/vendor/autoload.php';

$db = new select('database.sqlite');
```

Também é possível utilizar um array contendo o nome do arquivo:

```php
$data['filename'] = __DIR__ . '/database.sqlite';

$db = new select($data);
```

### Opções de abertura

A biblioteca disponibiliza constantes para configurar as opções de abertura do banco:

| Constante | Descrição |
|---|---|
| `database::READWRITE` | Abre o banco para leitura e escrita. |
| `database::CREATEONLY` | Permite criar o banco caso ele não exista. |
| `database::READONLY` | Abre o banco somente para leitura. |

Exemplo:

```php
$db = new select(
    'database.sqlite',
    database::READWRITE | database::CREATEONLY
);
```

O padrão do construtor é:

```php
SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE
```

---

## 📖 SELECT

A classe `select` permite consultar registros utilizando uma interface fluente.

```php
use MiPhantDBLite\select;

$select = new select(__DIR__ . '/database.sqlite');

$select->table('usuarios')
    ->column('id')
    ->column('nome')
    ->where('status', 'ativo')
    ->order('nome')
    ->limit(0, 10)
    ->select();

while ($row = $select->fetch()) {
    echo $row['nome'] . PHP_EOL;
}

$select->close();
```

### Selecionando todas as colunas

Quando nenhum campo é informado por `column()`, a biblioteca utiliza `SELECT *`.

```php
$select->table('usuarios')->select();
```

### ORDER BY

Por padrão, a ordenação é crescente (`ASC`).

```php
$select->table('usuarios')
    ->order('nome')
    ->select();
```

Para utilizar ordenação decrescente (`DESC`):

```php
$select->table('usuarios')
    ->order('nome', false)
    ->select();
```

### LIMIT

O método `limit()` recebe dois parâmetros:

- Primeiro: deslocamento (OFFSET).
- Segundo: quantidade de registros.

```php
$select->table('usuarios')
    ->limit(0, 10)
    ->select();
```

---

## 🔐 Prepared Statements

A biblioteca oferece suporte opcional a Prepared Statements por meio do método `activatePrepared()`.

Esse recurso permite trabalhar com valores dinâmicos utilizando parâmetros vinculados.

```php
use MiPhantDBLite\select;

$select = new select('database.sqlite');

$select->activatePrepared()
    ->table('usuarios')
    ->where('id', 1)
    ->select();

$row = $select->fetch();

$select->close();
```

### Benefícios

- Proteção contra SQL Injection nos valores vinculados.
- Separação entre instruções SQL e dados.
- Maior segurança no processamento de informações externas.
- Melhor organização das consultas.

**Importante:** Prepared Statements protegem os valores vinculados, mas não substituem a validação de identificadores SQL, como nomes de tabelas e colunas.

---

## ➕ INSERT

A classe `insert` permite inserir registros em uma tabela.

```php
use MiPhantDBLite\insert;

$insert = new insert('database.sqlite');

$insert->activatePrepared()
    ->table('usuarios')
    ->add('nome', 'João')
    ->add('email', 'joao@email.com')
    ->insert()
    ->close();
```

### Recuperando o último ID inserido

Utilize `idInsert()` para recuperar o identificador da última inserção:

```php
$id = $insert->idInsert();
```

---

## ✏️ UPDATE

A classe `update` permite atualizar registros existentes.

```php
use MiPhantDBLite\update;

$update = new update('database.sqlite');

$update->activatePrepared()
    ->table('usuarios')
    ->change('nome', 'Maria')
    ->change('email', 'maria@email.com')
    ->where('id', 1)
    ->update()
    ->close();
```

O método `change()` recebe:

- Nome da coluna.
- Novo valor.
- Apelido opcional para o parâmetro.

---

## ❌ DELETE

A classe `delete` permite remover registros de uma tabela.

```php
use MiPhantDBLite\delete;

$delete = new delete('database.sqlite');

$delete->activatePrepared()
    ->table('usuarios')
    ->where('id', 1)
    ->delete()
    ->close();
```

**Atenção:** quando não existe uma condição WHERE, a instrução DELETE remove todos os registros da tabela.

---

## 🔎 Condições WHERE

O método `where()` permite adicionar condições às operações SELECT, UPDATE e DELETE.

```php
$select->table('usuarios')
    ->where('idade', 18)
    ->select();
```

### AND

As condições são combinadas com AND por padrão.

```php
$select->table('usuarios')
    ->where('idade', 18)
    ->where('status', 'ativo')
    ->select();
```

SQL gerado:

```sql
SELECT * FROM usuarios WHERE idade = 18 AND status = 'ativo';
```

### OR

Utilize `or()` para alterar a próxima condição para OR.

```php
$select->table('usuarios')
    ->where('idade', 18)
    ->or()
    ->where('idade', 21)
    ->select();
```

### LIKE

Utilize `like()` para realizar pesquisas utilizando LIKE.

```php
$select->activatePrepared()
    ->table('usuarios')
    ->like()
    ->where('nome', 'Maria')
    ->select();
```

Nesse exemplo, a biblioteca adiciona `%` antes e depois do valor informado.

---

## 🧱 Criação de tabelas

A classe `table` permite criar tabelas e definir suas colunas por meio de métodos encadeáveis.

```php
use MiPhantDBLite\table;

$table = new table('database.sqlite');

$table->table('usuarios')
    ->setInt()
    ->primaryKey()
    ->autoIncrement()
    ->insertColumn('id')
    ->insertColumn('nome')
    ->insertColumn('email')
    ->create()
    ->close();
```

### Tipos de dados

A biblioteca disponibiliza quatro tipos de dados:

| Método | Tipo SQLite |
|---|---|
| `setInt()` | INTEGER |
| `setReal()` | REAL |
| `setBlob()` | BLOB |
| Padrão | TEXT |

Exemplo:

```php
$table->table('produtos')
    ->setInt()->primaryKey()->autoIncrement()->insertColumn('id')
    ->insertColumn('nome')
    ->setReal()->insertColumn('preco')
    ->setBlob()->insertColumn('arquivo')
    ->create();
```

Também estão disponíveis as constantes:

```php
table::TypeText;
table::TypeInteger;
table::TypeReal;
table::TypeBlob;
```

### PRIMARY KEY e AUTOINCREMENT

Para definir uma chave primária:

```php
$table->setInt()->primaryKey()->insertColumn('id');
```

Para utilizar incremento automático:

```php
$table->setInt()->primaryKey()->autoIncrement()->insertColumn('id');
```

### NULL e NOT NULL

Por padrão, as colunas são criadas com `NOT NULL`.

Para permitir valores nulos:

```php
$table->setNull()->insertColumn('observacao');
```

### DEFAULT

Utilize `defaultValue()` para definir um valor padrão.

```php
$table->defaultValue('ativo')->insertColumn('status');
```

Para valores numéricos:

```php
$table->defaultValue(1)->insertColumn('quantidade');
```

---

## 🛠️ Alteração de tabelas

A classe `table` também oferece métodos para modificar estruturas existentes.

### Adicionar coluna

Utilize `alterAdd()` para adicionar uma nova coluna.

```php
$table->table('usuarios')->insertColumn('telefone')->alterAdd();
```

Também é possível definir propriedades:

```php
$table->table('usuarios')->setInt()->defaultValue('0')->insertColumn('idade')->alterAdd();
```

### Renomear coluna

Utilize `alterRenameColumn()` para alterar o nome de uma coluna existente.

```php
$table->table('usuarios')->alterRenameColumn('nome', 'nome_completo');
```

O método utiliza o recurso `ALTER TABLE ... RENAME COLUMN` do SQLite3.

### Alterar tipo de coluna

O SQLite não oferece suporte direto ao comando `ALTER COLUMN` para modificar o tipo de uma coluna.

Para contornar essa limitação, a MiPhantDBLite disponibiliza `alterType()`, que realiza a reconstrução da tabela.

```php
$table->table('usuarios')->alterType('idade', table::TypeText);
```

Também é possível utilizar os tipos diretamente:

```php
$table->table('usuarios')->alterType('idade', 'TEXT');
```

O procedimento consiste em:

1. Recuperar a estrutura atual da tabela.
2. Criar uma tabela temporária com a nova definição.
3. Copiar os registros existentes.
4. Remover a tabela original.
5. Renomear a tabela temporária para o nome original.
6. Finalizar a transação.

**Importante:** a implementação atual de `alterType()` reconstrói as colunas com base nas informações de `PRAGMA table_info`. Ela não preserva automaticamente todos os elementos da estrutura original, como índices, triggers, chaves estrangeiras, restrições UNIQUE e CHECK. Avalie essas limitações antes de utilizá-la em tabelas com estruturas complexas.

---

## 🔍 Verificação de existência de coluna

O método `checkColumn()` verifica se uma coluna já existe na tabela.

Caso a coluna não exista, a biblioteca executa `alterAdd()` para adicioná-la.

```php
$table->table('usuarios')->insertColumn('telefone')->checkColumn();
```

Esse método é útil para verificar e complementar estruturas de tabelas existentes.

---

## ⚙️ Execução de SQL personalizado

A classe `database` disponibiliza `exec()` para executar instruções SQL diretamente.

```php
use MiPhantDBLite\database;

$db = new database('database.sqlite');

$db->exec('CREATE TABLE IF NOT EXISTS configuracoes (
    id INTEGER PRIMARY KEY,
    nome TEXT
)');

$db->close();
```

Esse recurso permite executar instruções SQL que não estejam disponíveis diretamente pelos métodos da biblioteca.

---

## 🔒 Encerrando a conexão (`close`)

Utilize `close()` para liberar resultados ativos, finalizar consultas e prepared statements, e fechar a conexão com o banco de dados.

```php
$db->close();
```
**Boa prática:** embora o PHP finalize a conexão ao término do script, o uso explícito de `close()` é recomendado usar para que o banco de dados fique inacessível, evitando múltiplas conexões.

---

## 👤 Autor

**Murilo Gomes**

🔗 [https://www.profmugomes.com.br](https://www.profmugomes.com.br)

📺 [https://youtube.com/@profmugomes](https://youtube.com/@profmugomes)

---

## 🤝 Support

* GitHub Sponsors: [https://github.com/sponsors/profmugomes](https://github.com/sponsors/profmugomes)

---

## License

Copyright (c) 2025-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved.

This project is licensed under the PolyForm Perimeter License 1.0.1.

### Summary

This software is available for commercial and noncommercial use, subject to the terms of the PolyForm Perimeter License 1.0.1.

You may:

* ✔ Use the software for commercial and noncommercial purposes.
* ✔ Inspect and study the source code.
* ✔ Modify the software.
* ✔ Create derivative works based on the software.
* ✔ Redistribute the software and permitted modifications.

You may not:

* ✖ Provide a product that competes with the software.

See the full license terms at LICENSE.md.

This summary is provided for convenience only and does not replace or modify the full license terms.
