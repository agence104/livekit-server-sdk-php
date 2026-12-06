<?php

namespace Agence104\LiveKit\Traits;

/**
 * Provides case conversion utilities between snake_case and camelCase.
 */
trait CaseConverter {

  /**
   * Convert snake_case to camelCase.
   *
   * @param string $string
   *   The snake_case string to convert.
   *
   * @return string
   *   The camelCase converted string.
   */
  protected function snakeToCamel(string $string): string {
    return lcfirst(str_replace('_', '', ucwords($string, '_')));
  }

  /**
   * Convert camelCase to snake_case.
   *
   * @param string $string
   *   The camelCase string to convert.
   *
   * @return string
   *   The snake_case converted string.
   */
  protected function camelToSnake(string $string): string {
    return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $string));
  }

  /**
   * Assign constructor properties, converting snake_case keys to camelCase.
   *
   * Keys are converted top-level only, so user-defined map values (headers,
   * attributes, tags) keep their original keys. Keys that do not match a
   * declared property are ignored. Each value is passed through
   * convertPropertyValue() before assignment.
   *
   * @param array $properties
   *   A list of properties with values to assign.
   */
  protected function assignProperties(array $properties): void {
    foreach ($properties as $property => $value) {
      $property = $this->snakeToCamel($property);
      if (property_exists($this, $property)) {
        $this->{$property} = $this->convertPropertyValue($property, $value);
      }
    }
  }

  /**
   * Convert a constructor value before assignment.
   *
   * Pass-through by default; classes override this to convert raw
   * constructor input (e.g. plain seconds to a Duration, arrays to option
   * objects). Receives the camelCase property name, so one override covers
   * both constructor key styles.
   *
   * @param string $property
   *   The camelCase property name.
   * @param mixed $value
   *   The raw value from the constructor.
   *
   * @return mixed
   *   The value to assign.
   */
  protected function convertPropertyValue(string $property, mixed $value): mixed {
    return $value;
  }

  /**
   * Return the properties that are set, keyed by snake_case name.
   *
   * @return array
   *   The non-NULL properties. Only top-level keys are converted, so
   *   user-defined map keys are kept as given.
   */
  protected function definedPropertiesToSnake(): array {
    return $this->toSnakeKeys(array_filter(
      get_object_vars($this),
      fn($value) => $value !== NULL
    ));
  }

  /**
   * Convert the top-level array keys from camelCase to snake_case.
   *
   * Nested values are left untouched, so user-defined map keys (headers,
   * attributes, tags) are kept as given.
   *
   * @param array $array
   *   The array with camelCase or snake_case keys.
   *
   * @return array
   *   The array with snake_case keys.
   */
  protected function toSnakeKeys(array $array): array {
    $result = [];
    foreach ($array as $key => $value) {
      $result[$this->camelToSnake($key)] = $value;
    }
    return $result;
  }

  /**
   * Convert array keys from camelCase to snake_case, recursively.
   *
   * @param array $array
   *   The array with camelCase keys.
   *
   * @return array
   *   The array with snake_case keys.
   */
  protected function convertArrayKeysToSnake(array $array): array {
    $result = [];
    foreach ($array as $key => $value) {
      $newKey = $this->camelToSnake($key);
      $result[$newKey] = is_array($value) ? $this->convertArrayKeysToSnake($value) : $value;
    }
    return $result;
  }

}
