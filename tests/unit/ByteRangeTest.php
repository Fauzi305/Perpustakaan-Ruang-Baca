<?php
use App\Libraries\ByteRange;
use PHPUnit\Framework\TestCase;
final class ByteRangeTest extends TestCase {
 public static function validRanges():array{return [['',100,[0,99]],['bytes=0-4',100,[0,4]],['bytes=90-',100,[90,99]],['bytes=-10',100,[90,99]],['bytes=-200',100,[0,99]],['bytes=0-1000',100,[0,99]]];}
 /** @dataProvider validRanges */
 public function testValidRanges(string $header,int $size,array $expected):void{$this->assertSame($expected,ByteRange::parse($header,$size));}
 public static function invalidRanges():array{return [['bytes=',100],['bytes=-0',100],['bytes=100-',100],['bytes=8-2',100],['bytes=0-1,4-5',100],['items=1-2',100],['',0]];}
 /** @dataProvider invalidRanges */
 public function testInvalidRanges(string $header,int $size):void{$this->expectException(OutOfRangeException::class);ByteRange::parse($header,$size);}
}
