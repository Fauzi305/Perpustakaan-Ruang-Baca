<?php
declare(strict_types=1);
// Local installation/launch helper. Never callable through HTTP.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root=dirname(__DIR__); chdir($root);
function say(string $text):void { echo $text.PHP_EOL; }
function quoted(string $value):string { return "'".str_replace(['\\',"'","\r","\n"],['\\\\',"\\'",'',''],$value)."'"; }
function configValues(string $file):array {
    $out=[];
    if (!is_file($file)) return $out;
    foreach (file($file,FILE_IGNORE_NEW_LINES) as $line) {
        if (preg_match('/^\s*([\w.]+)\s*=\s*(.*?)\s*$/',$line,$m)) {
            $v=$m[2];
            if (strlen($v)>1 && in_array($v[0],["'",'"'],true) && substr($v,-1)===$v[0]) $v=substr($v,1,-1);
            $out[$m[1]]=str_replace(["\\'",'\\\\'],["'",'\\'],$v);
        }
    }
    return $out;
}
function phpArgs():array {
    static $needsIntl=null;
    if($needsIntl===null){[$code]=runCommand([PHP_BINARY,'-r',"exit(extension_loaded('intl') ? 0 : 1);"]);$needsIntl=$code!==0;}
    // This affects only the child process; the XAMPP php.ini is not edited.
    return $needsIntl?[PHP_BINARY,'-d','extension=intl']:[PHP_BINARY];
}
function runCommand(array $args, ?string $inputFile=null, array $extraEnv=[]):array {
    global $root;
    $env=getenv();foreach($extraEnv as $k=>$v)$env[$k]=$v;
    $spec=[0=>$inputFile?['file',$inputFile,'r']:['pipe','r'],1=>['pipe','w'],2=>['pipe','w']];
    $proc=proc_open($args,$spec,$pipes,$root,$env,['bypass_shell'=>true]);
    if (!is_resource($proc)) throw new RuntimeException('Program pendukung tidak dapat dijalankan.');
    if (isset($pipes[0])) fclose($pipes[0]);
    $out=stream_get_contents($pipes[1]);fclose($pipes[1]);
    $err=stream_get_contents($pipes[2]);fclose($pipes[2]);
    return [proc_close($proc),(string)$out,(string)$err];
}
function connection(array $cfg,?string $database=null):PDO {
    $dsn='mysql:host='.$cfg['host'].';port='.$cfg['port'].';charset=utf8mb4';
    if ($database!==null)$dsn.=';dbname='.$database;
    return new PDO($dsn,$cfg['user'],$cfg['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
}
function writeEnvironment(array $cfg,string $database,string $url):void {
    global $root;
    $settings=['CI_ENVIRONMENT'=>'production','app.baseURL'=>$url,'database.default.hostname'=>$cfg['host'],'database.default.port'=>(string)$cfg['port'],'database.default.database'=>$database,'database.default.username'=>$cfg['user'],'database.default.password'=>$cfg['password'],'database.default.DBDriver'=>'MySQLi','database.default.charset'=>'utf8mb4','database.default.DBCollat'=>'utf8mb4_unicode_ci','cookie.secure'=>'false','cookie.httponly'=>'true','cookie.samesite'=>'Lax'];
    $text="# Konfigurasi lokal otomatis. Jangan dibagikan.\n";
    foreach($settings as $k=>$v)$text.=$k.' = '.quoted($v)."\n";
    $tmp=$root.'/.env.auto-tmp';
    if(file_put_contents($tmp,$text,LOCK_EX)===false||!rename($tmp,$root.'/.env'))throw new RuntimeException('Folder hasil ekstraksi tidak dapat ditulis. Pindahkan ke Documents lalu coba lagi.');
}
function freePort():int {
    for($port=8080;$port<=8099;$port++){
        $occupied=@fsockopen('localhost',$port,$connectError,$connectMessage,0.2);
        if($occupied){fclose($occupied);continue;}
        // Probe exactly the hostname used by the PHP server, including IPv6.
        $socket=@stream_socket_server('tcp://localhost:'.$port,$error,$message);
        if($socket){fclose($socket);return $port;}
    }
    throw new RuntimeException('Port 8080-8099 sedang terpakai. Tutup server percobaan lain lalu coba lagi.');
}
function copyPdfs(string $oldPath,string $destination):void {
    $source=$oldPath.'/backend/storage/pdf';
    if(!is_dir($source))return;
    foreach(glob($source.'/*.pdf')?:[] as $f){
        $name=basename($f);
        if(!preg_match('/^[a-f0-9]{32,40}\.pdf$/D',$name))continue;
        if(is_file($destination.'/'.$name))continue; // Immutable random filenames; never overwrite a destination document.
        if(!copy($f,$destination.'/'.$name))throw new RuntimeException('Penyalinan PDF gagal. Periksa izin folder writable.');
    }
}
function prepare():array {
    global $root;
    if(PHP_VERSION_ID<80200)throw new RuntimeException('Diperlukan XAMPP dengan PHP 8.2 atau lebih baru.');
    foreach(['intl','mbstring','pdo_mysql','mysqli','fileinfo'] as $ext)if(!extension_loaded($ext))throw new RuntimeException('Ekstensi PHP '.$ext.' belum tersedia di XAMPP.');
    foreach(['writable/setup','writable/uploads/pdf','writable/session','writable/logs','writable/cache','writable/rate-limits'] as $dir)if(!is_dir($root.'/'.$dir)&&!mkdir($root.'/'.$dir,0700,true))throw new RuntimeException('Folder aplikasi tidak dapat ditulis.');
    $lock=fopen($root.'/writable/setup/install.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Setup sedang berjalan di jendela lain. Tunggu sampai selesai.');
    $stateFile=$root.'/.local-setup.json';$state=is_file($stateFile)?json_decode((string)file_get_contents($stateFile),true):null;
    $env=configValues($root.'/.env');
    $oldPath=getenv('RB_SETUP_OLD_PATH')?:'C:/xampp/htdocs/perpustakaan';
    $cfg=['host'=>'127.0.0.1','port'=>3306,'user'=>'root','password'=>'','source'=>'perpustakaan'];
    // Read simple literal configuration values, without executing the old PHP file.
    foreach(['database.default.php','database.php'] as $file){
        $f=$oldPath.'/backend/config/'.$file;if(!is_file($f))continue;
        $text=(string)file_get_contents($f);
        preg_match_all('/\$(host|port|database|username|password)\s*=\s*([\'"])(.*?)\2\s*;/s',$text,$matches,PREG_SET_ORDER);
        foreach($matches as $m){$k=['database'=>'source','username'=>'user'][$m[1]]??$m[1];$cfg[$k]=$m[3];}
    }
    foreach(['host','port','user','password','source'] as $key){$v=getenv('RB_SETUP_'.strtoupper($key));if($v!==false)$cfg[$key]=$v;}
    $cfg['port']=(int)$cfg['port'];
    if(is_array($state)&&isset($state['database'])&&$env){
        foreach(['host'=>'hostname','port'=>'port','user'=>'username','password'=>'password'] as $k=>$s)$cfg[$k]=$env['database.default.'.$s]??$cfg[$k];
        $database=(string)$state['database'];
        if(($env['database.default.database']??'')!==$database)throw new RuntimeException('Konfigurasi database berubah. Gunakan panduan INSTALLATION.md agar data tidak tertimpa.');
        try{$db=connection($cfg,$database);}catch(Throwable){throw new RuntimeException('MySQL belum terhubung. Nyalakan MySQL di XAMPP, lalu klik BUKA_RUANG_BACA.bat lagi.');}
        say('Memakai data CI4 yang sudah terpasang.');
    }else{
        if(is_file($root.'/.env'))throw new RuntimeException('Folder ini sudah memiliki .env manual. Ekstrak paket otomatis ke folder BARU, lalu klik BUKA_RUANG_BACA.bat di sana.');
        if(!preg_match('/^[a-zA-Z0-9_]{1,50}$/D',$cfg['source']))throw new RuntimeException('Nama database sumber tidak didukung installer otomatis.');
        try{$db=connection($cfg);$source=connection($cfg,$cfg['source']);$source->query('SELECT id FROM pengguna LIMIT 1');}catch(Throwable){throw new RuntimeException('Database lama belum terhubung. Nyalakan MySQL di XAMPP. Installer mencari database perpustakaan dan konfigurasi folder C:\\xampp\\htdocs\\perpustakaan.');}
        say('Menyalin database lama. Data asli tidak diubah...');
        $database='perpustakaan_ci4_auto';
        $check=$db->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?');$check->execute([$database]);
        if($check->fetch())$database.='_'.date('Ymd_His').'_'.bin2hex(random_bytes(2));
        $mysqlDir=getenv('RB_SETUP_MYSQL_BIN')?:'C:/xampp/mysql/bin';
        $dump=$mysqlDir.'/mysqldump.exe';$mysql=$mysqlDir.'/mysql.exe';
        if(!is_file($dump)||!is_file($mysql))throw new RuntimeException('Program MySQL XAMPP tidak ditemukan di C:\\xampp\\mysql\\bin.');
        $backup=$root.'/writable/setup/backup_'.date('Ymd_His').'.sql';
        $args=['--host='.$cfg['host'],'--port='.(int)$cfg['port'],'--user='.$cfg['user'],'--default-character-set=utf8mb4'];
        [$code,$out,$error]=runCommand(array_merge([$dump],$args,['--single-transaction','--skip-lock-tables','--hex-blob','--result-file='.$backup,$cfg['source']]),null,['MYSQL_PWD'=>$cfg['password']]);
        if($code!==0||!is_file($backup)||filesize($backup)<20)throw new RuntimeException('Backup database gagal. Database asli tidak diubah. Periksa akses akun MySQL.');
        $db->exec('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        [$code,$out,$error]=runCommand(array_merge([$mysql],$args,[$database]),$backup,['MYSQL_PWD'=>$cfg['password']]);
        if($code!==0)throw new RuntimeException('Penyalinan database belum selesai. Backup aman di writable/setup. Database asli tidak diubah.');
        $verify=connection($cfg,$database);
        foreach(['pengguna','buku','peminjaman'] as $table){
            if((int)$source->query('SELECT COUNT(*) FROM `'.$table.'`')->fetchColumn()!==(int)$verify->query('SELECT COUNT(*) FROM `'.$table.'`')->fetchColumn())throw new RuntimeException('Jumlah data salinan tidak cocok. Database asli tetap aman.');
        }
        copyPdfs($oldPath,$root.'/writable/uploads/pdf');
        // Only the newly created destination database is ever passed to migration.
        writeEnvironment($cfg,$database,'http://localhost:8080/');
        [$code,$out,$error]=runCommand(array_merge(phpArgs(),['spark','migrate']));
        if($code!==0||!str_contains($out,'Migrations complete.')){
            // Preserve the configuration and partial copy for diagnosis/recovery.
            throw new RuntimeException('Migration belum selesai. Salinan database dan backup disimpan. Periksa writable/logs atau kirim pesan ini ke Ali.');
        }
        $state=['database'=>$database,'source'=>$cfg['source'],'installed'=>date(DATE_ATOM)];
        if(file_put_contents($stateFile,json_encode($state,JSON_PRETTY_PRINT),LOCK_EX)===false)throw new RuntimeException('Penanda instalasi tidak dapat disimpan.');
        say('Penyalinan data, PDF, dan konfigurasi selesai.');
    }
    $port=freePort();$url='http://localhost:'.$port.'/';writeEnvironment($cfg,$database,$url);
    flock($lock,LOCK_UN);fclose($lock);
    return ['url'=>$url,'port'=>$port,'database'=>$database];
}
try{
    say('RUANG BACA');say('Nyalakan MySQL di XAMPP sebelum membuka aplikasi.');
    $ready=prepare();
    if(in_array('--prepare-only',$argv,true)){say('SETUP_OK '.json_encode($ready));exit(0);}
    $log=$root.'/writable/logs/local-server.log';
    $process=proc_open(array_merge(phpArgs(),['-S','localhost:'.$ready['port'],'-t',$root.'/public',$root.'/vendor/codeigniter4/framework/system/rewrite.php']),[0=>['pipe','r'],1=>['file',$log,'a'],2=>['file',$log,'a']],$pipes,$root,null,['bypass_shell'=>true]);
    if(!is_resource($process))throw new RuntimeException('Server lokal tidak dapat dimulai.');
    fclose($pipes[0]);
    $online=false;
    for($attempt=0;$attempt<50;$attempt++){
        $socket=@fsockopen('localhost',$ready['port'],$e,$m,0.2);
        if($socket){fclose($socket);$online=true;break;}
        if(!proc_get_status($process)['running'])break;
        usleep(100000);
    }
    if(!$online){proc_terminate($process);throw new RuntimeException('Server gagal dimulai. Periksa writable/logs/local-server.log.');}
    say('Siap: '.$ready['url']);say('Browser akan terbuka. Biarkan jendela ini terbuka selama memakai Ruang Baca.');
    if(!getenv('RB_SETUP_NO_BROWSER'))pclose(popen('start "" "'.$ready['url'].'"','r'));
    proc_close($process);
}catch(Throwable $e){say('');say('BELUM BERHASIL: '.$e->getMessage());exit(1);}
