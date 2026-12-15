<?php
/** Evidence is append-only: corrections create revisions, preserving attribution and history. */
function sl_engKinds(): array
{
    return ['finding' => 'Code stability / risk map', 'test' => 'Test results', 'healing' => 'Healing activity',
        'refactor' => 'Refactor impact', 'document' => 'Living docs / memory cortex',
        'automation' => 'Evolution engine / automation sequences', 'deployment' => 'DORA deployment evidence', 'control' => 'ISO 27001 control'];
}
function sl_engControls(): array
{
    // ISO/IEC 27001:2022 Annex A identifiers; short operational labels, not the standard text.
    $groups = [
        5 => ['Security policies','Security roles','Segregation of duties','Management responsibilities','Authorities','Special interest groups','Threat intelligence','Project security','Asset inventory','Acceptable use','Return of assets','Information classification','Information labelling','Information transfer','Access control','Identity management','Authentication information','Access rights','Supplier relationships','Supplier agreements','ICT supply chain','Supplier monitoring','Cloud services','Incident preparation','Event assessment','Incident response','Learning from incidents','Evidence collection','Security during disruption','ICT continuity readiness','Legal and contractual obligations','Intellectual property','Protection of records','Privacy and personal data','Independent security review','Compliance review','Operating procedures'],
        6 => ['Screening','Employment terms','Security awareness','Disciplinary process','Termination responsibilities','Confidentiality agreements','Remote working','Event reporting'],
        7 => ['Physical perimeters','Physical entry','Offices and facilities','Physical monitoring','Environmental threats','Secure areas','Clear desk and screen','Equipment protection','Off-premises assets','Storage media','Supporting utilities','Cabling security','Equipment maintenance','Disposal and reuse'],
        8 => ['User endpoints','Privileged access','Information access restrictions','Source code access','Secure authentication','Capacity management','Malware protection','Vulnerability management','Configuration management','Information deletion','Data masking','Data leakage prevention','Information backup','Processing redundancy','Logging','Monitoring','Clock synchronisation','Privileged utilities','Software installation','Network security','Network services','Network segregation','Web filtering','Cryptography','Secure development lifecycle','Application security requirements','Secure architecture','Secure coding','Security testing','Outsourced development','Environment separation','Change management','Test information','Audit testing protection'],
    ];
    $out = [];
    foreach ($groups as $group => $titles) foreach ($titles as $i => $title) $out['A.' . $group . '.' . ($i + 1)] = $title;
    return $out;
}
function sl_engValidate(array $input): array
{
    $s = function ($key, $limit) use ($input) {
        $value = $input[$key] ?? '';
        if (!is_string($value) || strlen($value) > $limit) throw new InvalidArgumentException('Invalid ' . $key);
        return trim($value);
    };
    $r = [];
    foreach (['kind'=>20,'record_key'=>100,'title'=>190,'status'=>24,'severity'=>12,'owner'=>120,'evidence_url'=>1000,'notes'=>12000,'observed_at'=>19,'review_on'=>10] as $k=>$n) $r[$k]=$s($k,$n);
    if (!isset(sl_engKinds()[$r['kind']])) throw new InvalidArgumentException('Choose an evidence type.');
    if (!preg_match('/^[A-Za-z0-9_.:\/-]{1,100}$/', $r['record_key'])) throw new InvalidArgumentException('Use a stable record ID with letters, numbers, dots, slashes or hyphens.');
    if (!$r['title'] || !$r['owner'] || !$r['notes']) throw new InvalidArgumentException('Title, accountable owner and evidence notes are required.');
    if (!in_array($r['status'], ['open','in_progress','verified','failed','not_applicable'], true)) throw new InvalidArgumentException('Invalid status.');
    if (!in_array($r['severity'], ['critical','high','medium','low'], true)) throw new InvalidArgumentException('Invalid severity.');
    $url = parse_url($r['evidence_url']);
    if (!filter_var($r['evidence_url'], FILTER_VALIDATE_URL) || !in_array($url['scheme'] ?? '', ['https'], true) || isset($url['user']) || isset($url['pass'])) throw new InvalidArgumentException('Provide an HTTPS evidence link without credentials.');
    if ($r['kind'] === 'control' && !isset(sl_engControls()[$r['record_key']])) throw new InvalidArgumentException('Unknown Annex A control ID.');
    if ($r['kind'] !== 'control' && $r['status'] === 'not_applicable') throw new InvalidArgumentException('Not applicable is only for control assessments.');
    $r['observed_at'] = str_replace('T', ' ', $r['observed_at']);
    if (strlen($r['observed_at']) === 16) $r['observed_at'] .= ':00';
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $r['observed_at']);
    if (!$dt || $dt->format('Y-m-d H:i:s') !== $r['observed_at'] || $dt->getTimestamp() > time()+60) throw new InvalidArgumentException('Use a valid observation time, not a future time.');
    if ($r['review_on']) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $r['review_on']);
        if (!$date || $date->format('Y-m-d') !== $r['review_on']) throw new InvalidArgumentException('Invalid review date.');
    }
    if ($r['kind'] === 'control' && !$r['review_on']) throw new InvalidArgumentException('Control evidence needs a review date.');
    $m = [];
    $fields = ['test'=>['passes','failures','duration_s'], 'healing'=>['count'], 'refactor'=>['lines'], 'deployment'=>['lead_seconds','recovery_seconds']];
    foreach ($fields[$r['kind']] ?? [] as $field) {
        $v = $s($field, 20);
        if ($v === '') { $m[$field] = null; continue; }
        if (!preg_match('/^\d+(\.\d+)?$/', $v) || (float)$v > 1000000000) throw new InvalidArgumentException('Invalid measurement: ' . $field);
        if (in_array($field, ['passes','failures','count','lines'], true) && !preg_match('/^\d+$/', $v)) throw new InvalidArgumentException('Counts must be whole numbers.');
        $m[$field] = (float)$v;
    }
    $categories = ['healing'=>['auto','manual'], 'refactor'=>['legacy','modularized','upgraded'], 'deployment'=>['production','staging','development']];
    if (isset($categories[$r['kind']])) {
        $m['category'] = $s('category', 20);
        if (!in_array($m['category'], $categories[$r['kind']], true)) throw new InvalidArgumentException('Choose a valid category.');
    }
    if ($r['kind'] === 'test' && ($m['passes'] === null || $m['failures'] === null)) throw new InvalidArgumentException('Test evidence requires pass and failure counts.');
    if (in_array($r['kind'], ['healing','refactor'], true) && ($m[$r['kind']==='healing'?'count':'lines'] ?? null) === null) throw new InvalidArgumentException('Provide the measured count.');
    $r['measurements'] = json_encode($m, JSON_THROW_ON_ERROR);
    return $r;
}
/** Latest revision of each evidence record; no manufactured zero for missing sources. */
function sl_engRecords(?string $kind = null): array
{
    if (!cdp_devTableExists('cdb_dev_evidence')) return [];
    $where = $kind ? ' WHERE e.kind = :kind' : '';
    return cdp_devQ('SELECT e.* FROM cdb_dev_evidence e JOIN (SELECT MAX(id) id FROM cdb_dev_evidence GROUP BY kind, record_key) latest ON latest.id=e.id' . $where . ' ORDER BY e.observed_at DESC', $kind ? [':kind'=>$kind] : []);
}
function sl_engStats(array $records): array
{
    $out = ['severity'=>array_fill_keys(['critical','high','medium','low'],0), 'tests'=>[], 'healing'=>[], 'refactor'=>[], 'bugs'=>null,'lines'=>null,'auto'=>null,'manual'=>null,'deploys'=>0,'failed'=>0,'lead'=>[], 'recovery'=>[]];
    foreach ($records as $r) {
        $m = json_decode($r->measurements, true) ?: [];
        if ($r->kind==='finding' && $r->status!=='verified') $out['severity'][$r->severity]++;
        if (strtotime($r->observed_at)<time()-30*86400) continue;
        if ($r->kind==='test') $out['tests'][] = ['record'=>$r,'m'=>$m];
        if ($r->kind==='healing' && $r->status==='verified') {
            $out['healing'][]=$r; $out['bugs']=($out['bugs']??0)+($m['count']??0);
            $cat=$m['category']??'manual'; $out[$cat]=($out[$cat]??0)+($m['count']??0);
        }
        if ($r->kind==='refactor' && $r->status==='verified') {
            $cat=$m['category']??'legacy'; $out['refactor'][$cat]=($out['refactor'][$cat]??0)+($m['lines']??0); $out['lines']=($out['lines']??0)+($m['lines']??0);
        }
        if ($r->kind==='deployment' && ($m['category']??'')==='production' && in_array($r->status,['verified','failed'],true)) {
            $out['deploys']++; if ($r->status==='failed') $out['failed']++;
            if (isset($m['lead_seconds'])) $out['lead'][]=$m['lead_seconds'];
            if ($r->status==='failed' && isset($m['recovery_seconds'])) $out['recovery'][]=$m['recovery_seconds'];
        }
    }
    usort($out['tests'],fn($a,$b)=>($b['m']['failures']??0)<=>($a['m']['failures']??0));
    return $out;
}
/** Daily verified remediation totals; absent activity is a recorded-ledger zero, not service health. */
function sl_engHealingSeries(array $records): array
{
    $days=[];
    for($i=29;$i>=0;$i--) $days[date('Y-m-d',strtotime('-'.$i.' days'))]=0;
    foreach($records as $r) {
        $day=substr($r->observed_at,0,10);
        if($r->kind!=='healing' || $r->status!=='verified' || !isset($days[$day])) continue;
        $m=json_decode($r->measurements,true)?:[];
        $days[$day]+=(int)($m['count']??0);
    }
    return $days;
}
function sl_engHistory(bool $security): array
{
    if(!cdp_devTableExists('cdb_dev_evidence')) return [];
    return cdp_devQ("SELECT id,kind,record_key,status,owner,evidence_url,notes,actor_id,recorded_at FROM cdb_dev_evidence WHERE kind ".($security?'=':'<>')." 'control' ORDER BY id DESC LIMIT 100");
}
