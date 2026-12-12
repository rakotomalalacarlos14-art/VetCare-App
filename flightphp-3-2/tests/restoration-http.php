<?php

/** php tests/restoration-http.php — parcours HTTP sur une base temporaire (port 8096). */
declare(strict_types=1);
const BASE = 'http://127.0.0.1:8096';
$checks = 0;
function check(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
function http(array &$cookies, string $path, ?array $data = null): array {
    $cookie = implode('; ', array_map(fn ($k, $v) => "$k=$v", array_keys($cookies), $cookies));
    $context = stream_context_create(['http' => [
        'method' => $data === null ? 'GET' : 'POST', 'follow_location' => 0,
        'ignore_errors' => true, 'timeout' => 10,
        'header' => "Content-Type: application/x-www-form-urlencoded\r\nCookie: $cookie\r\n",
        'content' => $data === null ? '' : http_build_query($data),
    ]]);
    $body = (string) file_get_contents(BASE . $path, false, $context);
    $headers = $http_response_header ?? [];
    $location = '';
    foreach ($headers as $header) {
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $header, $m)) $cookies[$m[1]] = $m[2];
        if (preg_match('/^Location:\s*(\S+)/i', $header, $m)) $location = $m[1];
    }
    preg_match('/\s(\d{3})\s/', $headers[0] ?? '', $m);
    return [(int) ($m[1] ?? 0), $body, $location];
}
function token(string $body): string {
    preg_match('/name="csrf_token" value="([^"]+)"/', $body, $m);
    return $m[1] ?? '';
}
function login(string $email): array {
    $cookies = [];
    [, $body] = http($cookies, '/connexion');
    [$status] = http($cookies, '/connexion', ['csrf_token'=>token($body),'email'=>$email,'password'=>'password']);
    check($status === 303, 'Connexion du compte de test');
    return $cookies;
}
$tmp = sys_get_temp_dir() . '/vetcare-restoration-' . bin2hex(random_bytes(4));
mkdir($tmp);
$db = new PDO('sqlite:' . $tmp . '/test.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$db->exec("UPDATE clients SET deleted_at=CURRENT_TIMESTAMP WHERE id=1");
$db->exec("UPDATE products SET deleted_at=CURRENT_TIMESTAMP WHERE id=1");
$db->exec("UPDATE orders SET deleted_at=CURRENT_TIMESTAMP WHERE id=1");
$db->exec("UPDATE clients SET last_name='<script>restore-test</script>' WHERE id=1");
for ($i=10; $i<22; $i++) $db->exec("INSERT INTO clients (id,first_name,last_name,deleted_at) VALUES ($i,'Temp','Corbeille',CURRENT_TIMESTAMP)");
$server = proc_open([PHP_BINARY,'-S','127.0.0.1:8096','-t',__DIR__ . '/../public'],
    [1=>['file',"$tmp/server.log",'a'],2=>['file',"$tmp/server.log",'a']],$pipes,null,
    ['VETCARE_DB'=>"$tmp/test.sqlite",'VETCARE_MAIL_LOG'=>"$tmp/mails.log"] + getenv());
try {
    for ($i=0; $i<50; $i++) {
        $socket = @fsockopen('127.0.0.1',8096);
        if ($socket) { fclose($socket); break; }
        usleep(100000);
    }
    $anon=[];
    [$status,, $location]=http($anon,'/corbeille/clients/1/restaurer');
    check($status===303 && $location==='/connexion','Visiteur redirigé');
    foreach (['utilisateur@example.com','gestionnaire@example.com'] as $email) {
        $cookies=login($email);
        foreach ([null,[]] as $data) {
            [$status]=http($cookies,'/corbeille/clients/1/restaurer',$data);
            check($status===403,'GET et POST interdits aux non-administrateurs');
        }
    }
    $admin=login('admin@example.com');
    [$status,$body]=http($admin,'/corbeille?page=2');
    check($status===200 && str_contains($body,'/restaurer'),'Lien de restauration dans la corbeille');
    [$status,$body]=http($admin,'/corbeille/clients/1/restaurer');
    check($status===200 && str_contains($body,'Confirmer la restauration'),'Page de confirmation');
    check(str_contains($body,'&lt;script&gt;restore-test&lt;/script&gt;') && !str_contains($body,'<script>restore-test</script>'),'Nom échappé');
    check(str_contains($body,'href="/corbeille?page=2"'),'Annuler conserve la page');
    check((int)$db->query("SELECT COUNT(*) FROM audit_logs WHERE action='restore'")->fetchColumn()===0,'GET sans mutation');
    $csrf=token($body);
    [$status]=http($admin,'/corbeille/clients/1/restaurer',[]);
    check($status===403,'CSRF requis');
    [$status,$body]=http($admin,'/corbeille/commandes/1/restaurer',['csrf_token'=>$csrf]);
    check($status===409 && str_contains($body,'Restaurez d’abord'),'Référence client bloquante expliquée');
    [$status,, $location]=http($admin,'/corbeille/clients/1/restaurer',['csrf_token'=>$csrf]);
    check($status===303 && $location==='/corbeille?page=2','Restauration POST puis GET avec contexte');
    [$status,$body]=http($admin,$location);
    check($status===200 && str_contains($body,'L’élément a été restauré'),'Message de succès');
    check($db->query('SELECT deleted_at FROM clients WHERE id=1')->fetchColumn()===null,'Client restauré');
    check($db->query('SELECT deleted_at FROM orders WHERE id=1')->fetchColumn()!==null,'Pas de restauration en cascade');
    [$status,$body]=http($admin,'/corbeille/commandes/1/restaurer',['csrf_token'=>$csrf]);
    check($status===409 && str_contains($body,'produits'),'Produit archivé bloquant expliqué');
    [$status]=http($admin,'/corbeille/produits/1/restaurer',['csrf_token'=>$csrf]);
    check($status===303,'Produit restauré');
    [$status]=http($admin,'/corbeille/commandes/1/restaurer',['csrf_token'=>$csrf]);
    check($status===303,'Commande restaurée après ses références');
    check($db->query('SELECT status FROM orders WHERE id=1')->fetchColumn()==='draft','Statut conservé');
    check((int)$db->query('SELECT SUM(quantity*unit_price) FROM order_lines WHERE order_id=1')->fetchColumn()===70000,'Total conservé');
    $row=$db->query("SELECT * FROM audit_logs WHERE action='restore' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    check((int)$row['actor_id']===3 && $row['target_type']==='orders' && (int)$row['target_id']===1,'Trace exacte');
    foreach (['clients/1','clients/99999','users/1'] as $target) {
        [$status]=http($admin,"/corbeille/$target/restaurer",['csrf_token'=>$csrf]);
        check($status===404,'Cible absente, déjà restaurée ou type interdit');
    }
    check((int)$db->query("SELECT COUNT(*) FROM audit_logs WHERE action='restore'")->fetchColumn()===3,'Un événement par restauration réussie');
    [$status,$body]=http($admin,'/admin/journal?action=restore');
    check($status===200 && str_contains($body,'Restauration') && str_contains($body,'3 actions'),'Filtre restauration dans le journal');
    check($db->query('PRAGMA foreign_key_check')->fetchAll()===[],'Références valides');
    echo "$checks contrôles HTTP réussis.\n";
} finally {
    proc_terminate($server); proc_close($server); $db=null;
    foreach (glob("$tmp/*") as $file) unlink($file);
    rmdir($tmp);
}
