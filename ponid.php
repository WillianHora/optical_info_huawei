<?php 

define('DB_HOST', 'localhost');
define('DB_NAME', 'teste');
define('DB_USER', 'teste');
define('DB_PASS', 'teste'); 
define('DB_CHARSET', 'utf8mb4');

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, 
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       
    PDO::ATTR_EMULATE_PREPARES   => false,                 
];

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    die("Erro ao conectar ao banco de dados: " . $e->getMessage());
}

$dadosParaOLT = [];
$data = [  
    "slotno"     => 1,
    "ponno"      => 0,
    "onu_numero" => 0
];

try {
    $sql = "SELECT slotno,ponno,onu_numero, mac FROM radpop_radio_cliente_fibra WHERE ponid = '0/1/0' AND id_transmissor = 1;";
    $stmt = $pdo->query($sql);
    $dadosParaOLT = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Erro ao executar a consulta: " . $e->getMessage());
}

 echo "<pre>"; 
 print_r($data);
 echo "</pre>";


$host = "192.168.25.134";   
$port = 7004;              
$user = "admin";        
$pass = "admin";        


$fp = fsockopen($host, $port, $errno, $errstr, 10);
if (!$fp) {
    die("Erro ao conectar: $errstr ($errno)");
}

fread($fp, 1024);
fwrite($fp, "$user\n");
sleep(1);
fread($fp, 1024);
fwrite($fp, "$pass\n");
sleep(1);
fread($fp, 1024);

fwrite($fp, "enable\n");
sleep(1);
fread($fp, 1024);

fwrite($fp, "config\n");
sleep(1);
fread($fp, 1024);


foreach ($data as $row) {
    $slot   = $row['slotno'];
    $pon    = $row['ponno'];
    $onu    = $row['onu_numero'];

    
    $cmd1 = "interface gpon 0/$slot";
    fwrite($fp, $cmd1 . "\n");
    sleep(1);
    echo fread($fp, 4096);

    $cmd2 = "display ont info $pon $onu";
    fwrite($fp, $cmd2 . "\n");
    sleep(2);
    echo fread($fp, 8192);

    $sn = null;
    if (preg_match("/SN\s*:\s*([0-9A-F]+)/", $outputInfo, $m)) {
        $sn = $m[1];
    }

  
    $cmd3 = "display ont optical-info $pon $onu";
    fwrite($fp, $cmd3 . "\n");
    sleep(2); 
    echo fread($fp, 8192);

     if (preg_match("/OLT Rx ONT optical power\(dBm\)\s*:\s*([-\d\.]+)/", $outputOptical, $m)) {
        $tx = $m[1];
    }

    $resultados[] = [
        "mac" => $sn,
        "rx"  => $rx,
        "tx"  => $tx
    ];


    fwrite($fp, "quit\n");
    sleep(1);
    fread($fp, 1024);
}

fclose($fp);

 
?>
