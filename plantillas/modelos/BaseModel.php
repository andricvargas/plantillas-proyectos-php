<?php
/**
 * BaseModel - Modelo Base
 * Proporciona funcionalidades comunes para todos los modelos
 * 
 * @author Tu Nombre
 * @version 1.0
 * @date 2025
 */

namespace App\Models;

abstract class BaseModel
{
    protected array $data = [];
    protected array $fillable = [];
    protected array $guarded = ['id', 'created_at', 'updated_at'];
    protected array $casts = [];
    protected array $hidden = ['password', 'password_hash'];

    public function __construct(array $data = [])
    {
        $this->fill($data);
    }

    /**
     * Llenar modelo con datos
     * 
     * @param array $data Datos a llenar
     * @return void
     */
    public function fill(array $data): void
    {
        foreach ($data as $key => $value) {
            if ($this->isFillable($key)) {
                $this->data[$key] = $this->castAttribute($key, $value);
            }
        }
    }

    /**
     * Verificar si un campo es llenable
     * 
     * @param string $key Campo a verificar
     * @return bool True si es llenable
     */
    protected function isFillable(string $key): bool
    {
        if (!empty($this->fillable)) {
            return in_array($key, $this->fillable);
        }

        if (!empty($this->guarded)) {
            return !in_array($key, $this->guarded);
        }

        return true;
    }

    /**
     * Aplicar cast a un atributo
     * 
     * @param string $key Campo
     * @param mixed $value Valor
     * @return mixed Valor con cast aplicado
     */
    protected function castAttribute(string $key, $value)
    {
        if (!isset($this->casts[$key])) {
            return $value;
        }

        $cast = $this->casts[$key];

        switch ($cast) {
            case 'int':
            case 'integer':
                return (int)$value;
            case 'float':
            case 'double':
                return (float)$value;
            case 'bool':
            case 'boolean':
                return (bool)$value;
            case 'string':
                return (string)$value;
            case 'array':
                return is_string($value) ? json_decode($value, true) : (array)$value;
            case 'json':
                return is_string($value) ? json_decode($value, true) : $value;
            case 'date':
                return $value instanceof \DateTime ? $value : new \DateTime($value);
            case 'datetime':
                return $value instanceof \DateTime ? $value : new \DateTime($value);
            default:
                return $value;
        }
    }

    /**
     * Obtener valor de propiedad
     * 
     * @param string $key Campo
     * @return mixed Valor del campo
     */
    public function __get(string $key)
    {
        return $this->data[$key] ?? null;
    }

    /**
     * Establecer valor de propiedad
     * 
     * @param string $key Campo
     * @param mixed $value Valor
     * @return void
     */
    public function __set(string $key, $value): void
    {
        if ($this->isFillable($key)) {
            $this->data[$key] = $this->castAttribute($key, $value);
        }
    }

    /**
     * Verificar si existe una propiedad
     * 
     * @param string $key Campo
     * @return bool True si existe
     */
    public function __isset(string $key): bool
    {
        return isset($this->data[$key]);
    }

    /**
     * Eliminar una propiedad
     * 
     * @param string $key Campo
     * @return void
     */
    public function __unset(string $key): void
    {
        unset($this->data[$key]);
    }

    /**
     * Convertir a array
     * 
     * @param bool $hidden Incluir campos ocultos
     * @return array Datos del modelo
     */
    public function toArray(bool $hidden = true): array
    {
        $data = $this->data;

        if ($hidden && !empty($this->hidden)) {
            $data = array_diff_key($data, array_flip($this->hidden));
        }

        return $data;
    }

    /**
     * Convertir a JSON
     * 
     * @param bool $hidden Incluir campos ocultos
     * @return string JSON del modelo
     */
    public function toJson(bool $hidden = true): string
    {
        return json_encode($this->toArray($hidden), JSON_UNESCAPED_UNICODE);
    }

    /**
     * Obtener todos los datos
     * 
     * @return array Datos del modelo
     */
    public function getAttributes(): array
    {
        return $this->data;
    }

    /**
     * Establecer múltiples atributos
     * 
     * @param array $attributes Atributos a establecer
     * @return void
     */
    public function setAttributes(array $attributes): void
    {
        foreach ($attributes as $key => $value) {
            $this->__set($key, $value);
        }
    }

    /**
     * Obtener un atributo específico
     * 
     * @param string $key Campo
     * @param mixed $default Valor por defecto
     * @return mixed Valor del campo o valor por defecto
     */
    public function getAttribute(string $key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }

    /**
     * Establecer un atributo específico
     * 
     * @param string $key Campo
     * @param mixed $value Valor
     * @return void
     */
    public function setAttribute(string $key, $value): void
    {
        $this->__set($key, $value);
    }

    /**
     * Verificar si el modelo está vacío
     * 
     * @return bool True si está vacío
     */
    public function isEmpty(): bool
    {
        return empty($this->data);
    }

    /**
     * Verificar si el modelo tiene datos
     * 
     * @return bool True si tiene datos
     */
    public function isNotEmpty(): bool
    {
        return !$this->isEmpty();
    }

    /**
     * Obtener solo campos específicos
     * 
     * @param array $fields Campos a obtener
     * @return array Datos filtrados
     */
    public function only(array $fields): array
    {
        return array_intersect_key($this->data, array_flip($fields));
    }

    /**
     * Obtener todos los campos excepto los especificados
     * 
     * @param array $fields Campos a excluir
     * @return array Datos filtrados
     */
    public function except(array $fields): array
    {
        return array_diff_key($this->data, array_flip($fields));
    }

    /**
     * Verificar si existe un campo
     * 
     * @param string $key Campo
     * @return bool True si existe
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    /**
     * Obtener campos llenables
     * 
     * @return array Campos llenables
     */
    public function getFillable(): array
    {
        return $this->fillable;
    }

    /**
     * Obtener campos protegidos
     * 
     * @return array Campos protegidos
     */
    public function getGuarded(): array
    {
        return $this->guarded;
    }

    /**
     * Obtener campos ocultos
     * 
     * @return array Campos ocultos
     */
    public function getHidden(): array
    {
        return $this->hidden;
    }

    /**
     * Obtener casts
     * 
     * @return array Casts configurados
     */
    public function getCasts(): array
    {
        return $this->casts;
    }

    /**
     * Validar modelo
     * 
     * @return array Errores de validación
     */
    abstract public function validate(): array;

    /**
     * Obtener reglas de validación
     * 
     * @return array Reglas de validación
     */
    abstract public function getValidationRules(): array;

    /**
     * Verificar si el modelo es válido
     * 
     * @return bool True si es válido
     */
    public function isValid(): bool
    {
        return empty($this->validate());
    }

    /**
     * Obtener errores de validación
     * 
     * @return array Errores de validación
     */
    public function getErrors(): array
    {
        return $this->validate();
    }

    /**
     * Limpiar datos del modelo
     * 
     * @return void
     */
    public function clear(): void
    {
        $this->data = [];
    }

    /**
     * Clonar modelo
     * 
     * @return static Nueva instancia del modelo
     */
    public function clone(): static
    {
        return new static($this->data);
    }

    /**
     * Convertir a string
     * 
     * @return string Representación string del modelo
     */
    public function __toString(): string
    {
        return $this->toJson();
    }

    /**
     * Serializar modelo
     * 
     * @return array Datos serializados
     */
    public function __serialize(): array
    {
        return $this->data;
    }

    /**
     * Deserializar modelo
     * 
     * @param array $data Datos deserializados
     * @return void
     */
    public function __unserialize(array $data): void
    {
        $this->data = $data;
    }

    /**
     * Obtener ID del modelo
     * 
     * @return int|null ID del modelo
     */
    public function getId(): ?int
    {
        return $this->data['id'] ?? null;
    }

    /**
     * Establecer ID del modelo
     * 
     * @param int $id ID del modelo
     * @return void
     */
    public function setId(int $id): void
    {
        $this->data['id'] = $id;
    }

    /**
     * Verificar si el modelo es nuevo
     * 
     * @return bool True si es nuevo
     */
    public function isNew(): bool
    {
        return !isset($this->data['id']) || empty($this->data['id']);
    }

    /**
     * Obtener fecha de creación
     * 
     * @return string|null Fecha de creación
     */
    public function getCreatedAt(): ?string
    {
        return $this->data['created_at'] ?? null;
    }

    /**
     * Obtener fecha de actualización
     * 
     * @return string|null Fecha de actualización
     */
    public function getUpdatedAt(): ?string
    {
        return $this->data['updated_at'] ?? null;
    }

    /**
     * Actualizar timestamp de actualización
     * 
     * @return void
     */
    public function touch(): void
    {
        $this->data['updated_at'] = date('Y-m-d H:i:s');
    }

    /**
     * Obtener nombre de la tabla
     * 
     * @return string Nombre de la tabla
     */
    public static function getTableName(): string
    {
        $class = get_called_class();
        $reflection = new \ReflectionClass($class);
        $instance = $reflection->newInstanceWithoutConstructor();
        
        return $instance->table ?? strtolower($reflection->getShortName());
    }

    /**
     * Obtener nombre de la clave primaria
     * 
     * @return string Nombre de la clave primaria
     */
    public static function getPrimaryKey(): string
    {
        $class = get_called_class();
        $reflection = new \ReflectionClass($class);
        $instance = $reflection->newInstanceWithoutConstructor();
        
        return $instance->primaryKey ?? 'id';
    }
}
