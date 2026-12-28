<?php
namespace App\Exceptions;
final class RedirectFlow extends \RuntimeException {
 public function __construct(public readonly string $target){parent::__construct('Redirect');}
}
