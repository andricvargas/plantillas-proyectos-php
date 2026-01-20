<?php
/**
 * BaseDAO - DAO Base
 * Proporciona funcionalidades comunes para todos los DAOs
 * 
 * @author Tu Nombre
 * @version 1.0
 * @date 2025
 */

namespace App\DAO;

use PDO;
use PDOException;

abstract class BaseDAO
{
    protected PDO $pdo;
    protected string $table;
    protected string $primaryKey = 'id';

    public function __construct()
    {
        $this->pdo = $this->getConnection();
    }

    /**
     * Obtener conexión a base de datos
     * 
     * @return PDO Conexión a la base de datos
     * @throws \Exception Si no se puede conectar
     */
    private function getConnection(): PDO
    {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $port = $_ENV['DB_PORT'] ?? '5432';
        $dbname = $_ENV['DB_DATABASE'] ?? 'proyecto';
        $username = $_ENV['DB_USERNAME'] ?? 'postgres';
        $password = $_ENV['DB_PASSWORD'] ?? '';

        $dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";
        
        try {
            return new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false
            ]);
        } catch (PDOException $e) {
            throw new \Exception("Error de conexión a la base de datos: " . $e->getMessage());
        }
    }

    /**
     * Ejecutar consulta preparada
     * 
     * @param string $sql Consulta SQL
     * @param array $params Parámetros de la consulta
     * @return \PDOStatement Statement ejecutado
     * @throws \Exception Si hay error en la consulta
     */
    protected function execute(string $sql, array $params = []): \PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new \Exception("Error en consulta SQL: " . $e->getMessage());
        }
    }

    /**
     * Obtener último ID insertado
     * 
     * @return int ID del último registro insertado
     */
    protected function getLastInsertId(): int
    {
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Iniciar transacción
     */
    public function beginTransaction(): void
    {
        $this->pdo->beginTransaction();
    }

    /**
     * Confirmar transacción
     */
    public function commit(): void
    {
        $this->pdo->commit();
    }

    /**
     * Revertir transacción
     */
    public function rollback(): void
    {
        $this->pdo->rollback();
    }

    /**
     * Ejecutar transacción
     * 
     * @param callable $callback Función a ejecutar en la transacción
     * @return mixed Resultado de la función
     * @throws \Exception Si hay error en la transacción
     */
    public function transaction(callable $callback)
    {
        $this->beginTransaction();
        
        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (\Exception $e) {
            $this->rollback();
            throw $e;
        }
    }

    /**
     * Obtener todos los registros
     * 
     * @param array $conditions Condiciones WHERE
     * @param array $orderBy Ordenamiento
     * @param int|null $limit Límite de registros
     * @param int|null $offset Offset
     * @return array Registros encontrados
     */
    public function findAll(array $conditions = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
    {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];

        // Agregar condiciones WHERE
        if (!empty($conditions)) {
            $whereClause = $this->buildWhereClause($conditions, $params);
            $sql .= " WHERE {$whereClause}";
        }

        // Agregar ordenamiento
        if (!empty($orderBy)) {
            $orderClause = $this->buildOrderClause($orderBy);
            $sql .= " ORDER BY {$orderClause}";
        }

        // Agregar límite y offset
        if ($limit !== null) {
            $sql .= " LIMIT {$limit}";
            if ($offset !== null) {
                $sql .= " OFFSET {$offset}";
            }
        }

        $stmt = $this->execute($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Obtener registro por ID
     * 
     * @param int $id ID del registro
     * @return array|null Registro encontrado o null
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id";
        $stmt = $this->execute($sql, ['id' => $id]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Obtener registro por campo
     * 
     * @param string $field Campo a buscar
     * @param mixed $value Valor a buscar
     * @return array|null Registro encontrado o null
     */
    public function findBy(string $field, $value): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$field} = :value";
        $stmt = $this->execute($sql, ['value' => $value]);
        
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Obtener múltiples registros por campo
     * 
     * @param string $field Campo a buscar
     * @param mixed $value Valor a buscar
     * @return array Registros encontrados
     */
    public function findAllBy(string $field, $value): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$field} = :value";
        $stmt = $this->execute($sql, ['value' => $value]);
        
        return $stmt->fetchAll();
    }

    /**
     * Contar registros
     * 
     * @param array $conditions Condiciones WHERE
     * @return int Número de registros
     */
    public function count(array $conditions = []): int
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        $params = [];

        if (!empty($conditions)) {
            $whereClause = $this->buildWhereClause($conditions, $params);
            $sql .= " WHERE {$whereClause}";
        }

        $stmt = $this->execute($sql, $params);
        $result = $stmt->fetch();
        
        return (int)($result['total'] ?? 0);
    }

    /**
     * Insertar registro
     * 
     * @param array $data Datos a insertar
     * @return int ID del registro insertado
     */
    public function insert(array $data): int
    {
        // Remover campos no permitidos
        $data = $this->filterData($data);
        
        if (empty($data)) {
            throw new \Exception('No hay datos para insertar');
        }

        $fields = array_keys($data);
        $placeholders = array_map(fn($field) => ":{$field}", $fields);

        $sql = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";

        $this->execute($sql, $data);
        return $this->getLastInsertId();
    }

    /**
     * Actualizar registro
     * 
     * @param int $id ID del registro
     * @param array $data Datos a actualizar
     * @return bool True si se actualizó
     */
    public function update(int $id, array $data): bool
    {
        // Remover campos no permitidos
        $data = $this->filterData($data);
        
        if (empty($data)) {
            throw new \Exception('No hay datos para actualizar');
        }

        $fields = array_keys($data);
        $setClause = implode(', ', array_map(fn($field) => "{$field} = :{$field}", $fields));

        $sql = "UPDATE {$this->table} SET {$setClause} WHERE {$this->primaryKey} = :id";
        
        $data['id'] = $id;
        $stmt = $this->execute($sql, $data);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Eliminar registro
     * 
     * @param int $id ID del registro
     * @return bool True si se eliminó
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id";
        $stmt = $this->execute($sql, ['id' => $id]);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Eliminar registros por condición
     * 
     * @param array $conditions Condiciones WHERE
     * @return int Número de registros eliminados
     */
    public function deleteWhere(array $conditions): int
    {
        $sql = "DELETE FROM {$this->table}";
        $params = [];

        if (!empty($conditions)) {
            $whereClause = $this->buildWhereClause($conditions, $params);
            $sql .= " WHERE {$whereClause}";
        }

        $stmt = $this->execute($sql, $params);
        return $stmt->rowCount();
    }

    /**
     * Verificar si existe registro
     * 
     * @param array $conditions Condiciones WHERE
     * @return bool True si existe
     */
    public function exists(array $conditions): bool
    {
        return $this->count($conditions) > 0;
    }

    /**
     * Obtener primer registro
     * 
     * @param array $conditions Condiciones WHERE
     * @param array $orderBy Ordenamiento
     * @return array|null Primer registro o null
     */
    public function first(array $conditions = [], array $orderBy = []): ?array
    {
        $results = $this->findAll($conditions, $orderBy, 1);
        return $results[0] ?? null;
    }

    /**
     * Buscar con LIKE
     * 
     * @param string $field Campo a buscar
     * @param string $value Valor a buscar
     * @param array $additionalConditions Condiciones adicionales
     * @return array Registros encontrados
     */
    public function search(string $field, string $value, array $additionalConditions = []): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$field} ILIKE :value";
        $params = ['value' => "%{$value}%"];

        if (!empty($additionalConditions)) {
            $whereClause = $this->buildWhereClause($additionalConditions, $params);
            $sql .= " AND {$whereClause}";
        }

        $stmt = $this->execute($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Construir cláusula WHERE
     * 
     * @param array $conditions Condiciones
     * @param array &$params Parámetros (por referencia)
     * @return string Cláusula WHERE
     */
    protected function buildWhereClause(array $conditions, array &$params): string
    {
        $clauses = [];
        $paramIndex = 0;

        foreach ($conditions as $field => $value) {
            if (is_array($value)) {
                // Para condiciones IN
                $placeholders = [];
                foreach ($value as $val) {
                    $paramKey = "param_{$paramIndex}";
                    $placeholders[] = ":{$paramKey}";
                    $params[$paramKey] = $val;
                    $paramIndex++;
                }
                $clauses[] = "{$field} IN (" . implode(', ', $placeholders) . ")";
            } else {
                // Para condiciones iguales
                $paramKey = "param_{$paramIndex}";
                $clauses[] = "{$field} = :{$paramKey}";
                $params[$paramKey] = $value;
                $paramIndex++;
            }
        }

        return implode(' AND ', $clauses);
    }

    /**
     * Construir cláusula ORDER BY
     * 
     * @param array $orderBy Ordenamiento
     * @return string Cláusula ORDER BY
     */
    protected function buildOrderClause(array $orderBy): string
    {
        $clauses = [];

        foreach ($orderBy as $field => $direction) {
            $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
            $clauses[] = "{$field} {$direction}";
        }

        return implode(', ', $clauses);
    }

    /**
     * Filtrar datos permitidos
     * 
     * @param array $data Datos a filtrar
     * @return array Datos filtrados
     */
    protected function filterData(array $data): array
    {
        // Campos no permitidos para insertar/actualizar
        $forbiddenFields = ['id', 'created_at', 'updated_at'];
        
        return array_filter($data, function($key) use ($forbiddenFields) {
            return !in_array($key, $forbiddenFields);
        }, ARRAY_FILTER_USE_KEY);
    }

    /**
     * Obtener nombre de la tabla
     * 
     * @return string Nombre de la tabla
     */
    public function getTableName(): string
    {
        return $this->table;
    }

    /**
     * Obtener nombre de la clave primaria
     * 
     * @return string Nombre de la clave primaria
     */
    public function getPrimaryKey(): string
    {
        return $this->primaryKey;
    }

    /**
     * Ejecutar consulta personalizada
     * 
     * @param string $sql Consulta SQL
     * @param array $params Parámetros
     * @return array Resultados
     */
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->execute($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Ejecutar consulta personalizada (una fila)
     * 
     * @param string $sql Consulta SQL
     * @param array $params Parámetros
     * @return array|null Resultado o null
     */
    public function queryOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->execute($sql, $params);
        $result = $stmt->fetch();
        return $result ?: null;
    }
}
