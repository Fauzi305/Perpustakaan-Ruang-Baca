<?php
namespace App\Libraries;
/** Result facade for preserved templates; all execution uses CI's driver. */
final class QueryResult {
 public function __construct(private mixed $result,private int $affected){}
 public function fetch(): ?array {return is_object($this->result)?$this->result->getRowArray():null;}
 public function fetchAll(): array {return is_object($this->result)?$this->result->getResultArray():[];}
 public function rowCount(): int {return $this->affected;}
}
