<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/examples/dashboard/dashboard.php';

use function Portfolio\Dashboard\{selection, replay, fleet, history, h, human, diagnostic, readableDetail, observationHistory, incidentSummaries, durationLabel, fingerprintStatus};

test('Dashboard defaults and all eleven replay steps are bounded', static function (): void {
    same(['uptime',4],selection(''));
    foreach (['uptime'=>8,'integrity'=>3] as $mode=>$count) {
        for ($i=0;$i<$count;$i++) same([$mode,$i],selection('scenario='.$mode.'-'.$i));
    }
});
test('Dashboard refuses invalid, duplicate, encoded and unexpected query parameters', static function (): void {
    foreach (['scenario=integrity-3','scenario=uptime-8','scenario=uptime-0&scenario=uptime-1','scenario[]=uptime-0','scenario=../../','scenario=uptime%2D0','url=example.com','scenario=uptime-0&x=1'] as $query) {
        raises(static fn()=>selection($query), RuntimeException::class);
    }
    raises(static fn()=>replay('unknown'),RuntimeException::class);
});
test('Dashboard uses real CLI incident transitions and suppression', static function (): void {
    $runs=replay('uptime'); same(8,count($runs));
    same([[],['new'],[],['reminder'],['changed'],[],['verification_gap'],['recovered','verification_restored']],array_map(static fn($r)=>array_column($r['events'],'type'),$runs));
    same('transport_tls',$runs[4]['active_issues']['site-a.example.com']['code']);
    same(true,$runs[3]['monitoring_gap_exceeded']);
    same(['changed','reminder','new'],array_column(history($runs,4),'type'));
    same([],history($runs,0));
});
test('Dashboard uses real integrity divergence and recovery', static function (): void {
    $runs=replay('integrity'); same(3,count($runs));
    same([[],['new'],['recovered']],array_map(static fn($r)=>array_column($r['events'],'type'),$runs));
    same($runs[0]['fingerprints'],$runs[2]['fingerprints']);
    check($runs[1]['fingerprints']['site-a.example.com']!==$runs[1]['fingerprints']['site-b.example.org']);
    same($runs[0]['core_fingerprints'],$runs[1]['core_fingerprints']);
    same(['recovered','new'],array_column(history($runs,2),'type'));
});
test('Dashboard derives fleet status rather than inferring success from missing incidents', static function (): void {
    $hosts=['site-a.example.com','site-b.example.org'];
    $runs=replay('uptime');
    same(['incident','healthy'],array_column(fleet($runs[4],$hosts),'state'));
    same(['healthy','healthy'],array_column(fleet($runs[7],$hosts),'state'));
    $uncertain=$runs[7];$uncertain['observations']=[];$uncertain['unverified_targets']=[$hosts[0]];
    same(['unverified','unverified'],array_column(fleet($uncertain,$hosts),'state'));
});
test('Dashboard fixture replay does not mutate checked-in configuration or fixtures', static function (): void {
    $root=dirname(__DIR__);$config=$root.'/config/demo.json';$asset=$root.'/examples/fixtures/sites/site-a.example.com/wp-content/plugins/elementor-pro/synthetic-asset.txt';
    $before=[hash_file('sha256',$config),hash_file('sha256',$asset)];replay('integrity');replay('uptime');
    same($before,[hash_file('sha256',$config),hash_file('sha256',$asset)]);
});
test('Dashboard HTML escaping and display labels', static function (): void {
    same('&lt;script&gt;&quot;&amp;',h('<script>"&'));
    same('Transport TLS',human('transport_tls'));
    same(['Matching files','Changed plugin files','Files restored'], \Portfolio\Dashboard\displayScenarios('integrity'));
    same(['Consistent fleet','Fingerprint divergence','Restored matching fingerprints'], \Portfolio\Dashboard\scenarios()['integrity']);
    same(\Portfolio\Dashboard\scenarios()['uptime'], \Portfolio\Dashboard\displayScenarios('uptime'));
});
test('Dashboard publication scanner accepts only exact reviewed screenshot bytes and paths', static function (): void {
    $root=dirname(__DIR__);$d=tmp();
    try {
        mkdir($d.'/docs/screenshots',0700,true);
        $paths=['docs/screenshots/dashboard-uptime.png','docs/screenshots/dashboard-integrity.png'];
        foreach($paths as $rel) copy($root.'/'.$rel,$d.'/'.$rel);
        $scan=static function() use($root,$d):int {
            $p=proc_open([PHP_BINARY,$root.'/tools/publication_scan.php','--release',$d],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
            check(is_resource($p));fclose($pipes[0]);stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return proc_close($p);
        };
        same(0,$scan());
        $first=$d.'/'.$paths[0];$second=$d.'/'.$paths[1];$original=(string)file_get_contents($first);
        file_put_contents($first,$original.'extra');same(1,$scan());
        copy($second,$first);same(1,$scan());file_put_contents($first,$original);same(0,$scan());
        copy($first,$d.'/other.png');same(1,$scan());unlink($d.'/other.png');
        rename($first,$d.'/renamed.png');same(1,$scan());rename($d.'/renamed.png',$first);same(0,$scan());
        unlink($first);symlink($second,$first);same(1,$scan());
    } finally {deleteTree($d);}
});

test('Dashboard historical observations include unknowns but never future steps', static function (): void {
    $hosts=['site-a.example.com','site-b.example.org'];$runs=replay('uptime');
    $history=observationHistory($runs,6,$hosts);same(7,count($history));
    same(['healthy','incident','incident','incident','incident','unverified','unverified'],array_map(static fn($r)=>$r['fleet'][$hosts[0]]['state'],$history));
    same(array_fill(0,7,'healthy'),array_map(static fn($r)=>$r['fleet'][$hosts[1]]['state'],$history));
    same('unverified_redirect',$history[5]['fleet'][$hosts[0]]['code']);same([], $runs[5]['events']);
    same(['verification_gap'],array_column($runs[6]['events'],'type'));same(['recovered','verification_restored'],array_column($runs[7]['events'],'type'));
});
test('Dashboard episode span survives changed fault and suspended verification', static function (): void {
    $hosts=['site-a.example.com','site-b.example.org'];$runs=replay('uptime');
    same([],incidentSummaries($runs,0,$hosts));
    $open=incidentSummaries($runs,4,$hosts)[$hosts[0]];same(23400,$open['span']);same('TLS connection failure',$open['transition']);same('changed',$open['last_event']);same(null,$open['end']);
    $unknown=incidentSummaries($runs,6,$hosts)[$hosts[0]];same('unverified',$unknown['state']);same(28800,$unknown['span']);same('Unverified redirect',$unknown['transition']);same(null,$unknown['end']);
    $recovered=incidentSummaries($runs,7,$hosts)[$hosts[0]];same(30600,$recovered['span']);same('recovered',$recovered['last_event']);same('healthy',$recovered['state']);same('8h 30m',durationLabel($recovered['span']));
});
test('Dashboard displays readable diagnostic text with plugin-specific findings', static function (): void {
    same('TLS connection failure',diagnostic('transport_tls'));
    same('Secure connection could not be established',readableDetail('transport_tls','Transport tls'));
    same('Elementor Pro differs across sites · Elementor Pro differs from approved baseline',readableDetail('integrity_problem','fleet_pro_fingerprint_divergence, pro_baseline_fingerprint_mismatch'));
});
test('Dashboard approved Core and Pro fingerprints are independently compared', static function (): void {
    $config=json_decode((string)file_get_contents(dirname(__DIR__).'/config/demo.json'),true,64,JSON_THROW_ON_ERROR)['integrity'];
    $runs=replay('integrity');$host='site-a.example.com';
    same('healthy',fingerprintStatus($runs[1]['core_fingerprints'][$host],$config['core_baseline_sha256']));
    same('incident',fingerprintStatus($runs[1]['fingerprints'][$host],$config['baseline_sha256']));
    same('healthy',fingerprintStatus($runs[2]['fingerprints'][$host],$config['baseline_sha256']));
    same('unverified',fingerprintStatus(null,$config['baseline_sha256']));
    same('30m',durationLabel(incidentSummaries($runs,2,[$host])[$host]['span']));
});

test('Every dashboard check has contextual guidance and familiar event labels', static function (): void {
    foreach (['uptime'=>8,'integrity'=>3] as $mode=>$count) {
        for ($i=0;$i<$count;$i++) {
            [$title,$body]=\Portfolio\Dashboard\scenarioContext($mode,$i);
            check($title !== '' && $body !== '');
        }
    }
    same('Incident opened',\Portfolio\Dashboard\eventLabel('new'));
    same('Failure changed',\Portfolio\Dashboard\eventLabel('changed'));
    same('Incident recovered',\Portfolio\Dashboard\eventLabel('recovered'));
    same('Verification restored',\Portfolio\Dashboard\eventLabel('verification_restored'));
});

test('Dashboard duration labels omit zero-minute suffixes', static function (): void {
    same('24h', durationLabel(86400));
    same('6h', durationLabel(21600));
    same('8h 30m', durationLabel(30600));
});
