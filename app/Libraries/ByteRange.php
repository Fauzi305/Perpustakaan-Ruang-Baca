<?php
namespace App\Libraries;
final class ByteRange {
 /** @return array{0:int,1:int} */
 public static function parse(string $header,int $size):array {
  if($size<1)throw new \OutOfRangeException('Empty file');
  if($header==='')return [0,$size-1];
  if(!preg_match('/^bytes=(\d*)-(\d*)$/D',$header,$m)||($m[1]===''&&$m[2]===''))throw new \OutOfRangeException('Invalid range');
  if($m[1]===''){$suffix=(int)$m[2];if($suffix<=0)throw new \OutOfRangeException('Invalid suffix');$start=max(0,$size-$suffix);$end=$size-1;}
  else{$start=(int)$m[1];$end=$m[2]===''?$size-1:min($size-1,(int)$m[2]);}
  if($start>=$size||$end<$start)throw new \OutOfRangeException('Unsatisfiable range');return [$start,$end];
 }
}
