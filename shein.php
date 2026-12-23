<?php
/**
 * SHEIN GOD — single-file PHP auto earner (Puppy Keep)
 * Run: php shein_god.php              (loops forever, 25s interval)
 *      php shein_god.php status       (one state print)
 *      php shein_god.php once         (one full pass)
 * Web: put on any PHP host, open in browser -> runs one pass per request.
 *
 * Replace $AT below with a fresh SHEIN cookie AT value (from logged-in browser).
 */

$AT = getenv('SHEIN_AT') ?: 'MDEwMDE.eyJiIjo3LCJnIjoxNzk4MDQ3MjMwLCJyIjoiMmhvYWhnIiwidCI6MiwibSI6NDAyMDM1ODEzMywibCI6MTc5ODA0NzIzMH0.affb15504de1ca0c.8aa0218cb461fd99511135c895e0df8bc3c95c535aafd37cf43a40e825eacd82';
$BASE = 'https://api-shein.shein.com';
$API  = $BASE . '/ugapi/oldUser/generalizationCall/tesla-api';
$SITE = 'andshus';
$ACT  = 'puppykeep1214';
$INTERVAL = (int)(getenv('SHEIN_INTERVAL') ?: 25);
$UA = 'Mozilla/5.0 (Linux; Android 17; Pixel 8 Pro) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Mobile Safari/537.36';
$PROXY = getenv('SHEIN_PROXY') ?: ''; // US proxy if host IP blocked: http://user:pass@host:port

function lg($s) { echo '[' . date('H:i:s') . '] ' . $s . "\n"; flush(); }

function call($path, $data = []) {
    global $AT, $API, $SITE, $UA, $PROXY;
    $body = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $url  = $API . $path . '?replaceBody=' . rawurlencode($body) . '&siteUid=' . $SITE;
    $hdr = [
        'content-type: application/json', 'accept: application/json', 'is-bff: true',
        'siteUid: ' . $SITE, 'language: en', 'currency: USD', 'localcountry: us',
        'Cookie: AT=' . $AT, 'User-Agent: ' . $UA, 'origin: https://api-shein.shein.com',
        'referer: https://api-shein.shein.com/ugrowth/game/dog/' . 'puppykeep1214?site_uid=' . $SITE . '&language=en',
    ];
    for ($try = 0; $try < 3; $try++) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $hdr,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_SSL_VERIFYPEER => false,
        ]);
        if ($PROXY !== '') curl_setopt($ch, CURLOPT_PROXY, $PROXY);
        $out = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        $j = json_decode((string)$out, true);
        if (is_array($j)) {
            $code = (string)($j['code'] ?? '');
            if (in_array($code, ['0001','500','429'], true) && $try < 2) { usleep(450000); continue; }
            return $j;
        }
        usleep(500000);
    }
    return ['code' => 'ERR', 'msg' => $err ?: 'curl fail'];
}

function rawpost($url, $data = [], $bodyEncode = false) {
    global $AT, $SITE, $PROXY;
    $body = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $u = $url;
    if ($bodyEncode) $u .= (strpos($url, '?') === false ? '?' : '&') . 'bodyEncode=' . rawurlencode($body);
    $hdr = [
        'content-type: application/json', 'accept: application/json',
        'siteUid: ' . $SITE, 'language: en', 'currency: USD', 'localcountry: us',
        'Cookie: AT=' . $AT, 'origin: https://api-shein.shein.com',
        'referer: https://api-shein.shein.com/ugrowth/game/dog/puppykeep1214?site_uid=' . $SITE,
    ];
    $ch = curl_init($u);
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $hdr,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_SSL_VERIFYPEER => false,
    ]);
    if ($PROXY !== '') curl_setopt($ch, CURLOPT_PROXY, $PROXY);
    $out = curl_exec($ch);
    curl_close($ch);
    $j = json_decode((string)$out, true);
    return is_array($j) ? $j : ['code' => 'ERR', 'msg' => 'raw fail'];
}

function okj($r)  { return is_array($r) && (string)($r['code'] ?? '') === '0'; }
function gd($r)  { return (is_array($r) && isset($r['info']) && is_array($r['info']) && isset($r['info']['gameData']) && is_array($r['info']['gameData'])) ? $r['info']['gameData'] : []; }

function state() {
    $r = call('/index', ['actNameEn' => $GLOBALS['ACT'], 'shareCode' => '']);
    if (!okj($r)) return [null, $r];
    $i = $r['info']; $g = $i['gameData'];
    return [[
        'foods' => (int)($g['currentFoods'] ?? 0),
        'progress' => (float)($g['currentProgress'] ?? 0),
        'version' => $g['dataVersion'] ?? 0,
        'playStatus' => $i['playStatus'] ?? 0,
        'goods' => $i['goodsData'] ?? [],
        'raw' => $g,
    ], $r];
}

function comps() {
    $r = call('/getComponentList', ['actNameEn' => $GLOBALS['ACT'], 'site_uid' => $GLOBALS['SITE']]);
    $out = [];
    if (okj($r)) foreach (($r['info']['componentList'] ?? []) as $c) $out[(int)$c['componentType']] = $c;
    return $out;
}

function detail($types) {
    $r = call('/task/detail', ['actNameEn' => $GLOBALS['ACT'], 'componentType' => array_values($types)]);
    $out = [];
    if (okj($r)) foreach (($r['info'] ?? []) as $x) {
        $d = json_decode((string)($x['componentData'] ?? '{}'), true);
        $out[(int)$x['componentType']] = ['status' => $x['componentStatus'] ?? null, 'data' => is_array($d) ? $d : []];
    }
    return $out;
}

function taskList() {
    $r = call('/taskList', ['actNameEn' => $GLOBALS['ACT'], 'site_uid' => $GLOBALS['SITE']]);
    return okj($r) ? ($r['info']['componentList'] ?? []) : [];
}

function doTask($tt, $instr = null, $extra = []) {
    $b = ['actNameEn' => $GLOBALS['ACT'], 'site_uid' => $GLOBALS['SITE'], 'taskType' => $tt];
    if ($instr !== null) $b['instructionData'] = is_string($instr) ? $instr : json_encode($instr, JSON_UNESCAPED_SLASHES);
    foreach ($extra as $k => $v) $b[$k] = $v;
    return call('/doTask', $b);
}

function doCenter($tt, $instr = null) {
    $b = ['actNameEn' => $GLOBALS['ACT'], 'taskPositionType' => 2, 'taskType' => $tt, 'site_uid' => $GLOBALS['SITE']];
    if ($instr !== null) $b['instructionData'] = json_encode($instr, JSON_UNESCAPED_SLASHES);
    return call('/doTask', $b);
}

function feedDog($g, $times = 1, $sfb = null) {
    return call('/feed', ['actNameEn' => $GLOBALS['ACT'], 'site_uid' => $GLOBALS['SITE'], 'feedTimes' => $times,
        'superFoodBag' => $sfb, 'version' => $g['dataVersion'] ?? 0, 'gameData' => $g]);
}

function toolUse($g) {
    return call('/toolUse', ['actNameEn' => $GLOBALS['ACT'], 'site_uid' => $GLOBALS['SITE'], 'gameData' => $g]);
}

function jit($a = 120000, $b = 260000) { usleep(mt_rand($a, $b)); }

/* ---------------- faucets ---------------- */
function doSignin(&$done) {
    if (isset($done[8])) return;
    $c = comps();
    if (!isset($c[8])) return;
    $d = json_decode((string)($c[8]['componentData'] ?? '{}'), true);
    $r = doTask(8, null, ['version' => $d['version'] ?? 1]);
    if (okj($r)) lg('✅ signin ok foods=' . (gd($r)['currentFoods'] ?? '?'));
    else if ((string)$r['code'] === '33038') $done[8] = 1;
    jit(80000, 180000);
}

function doCheckin() {
    $r = doTask(19);
    if (!okj($r)) {
        rawpost($GLOBALS['BASE'] . '/ugapi/oldUser/generalizationCall/prime-api/newcheckin/plus/check?bodyEncode=' . rawurlencode('{"check_from":"app","page_from":"puppykeep"}'), ['check_from' => 'app', 'page_from' => 'puppykeep']);
        $r = doTask(19);
    }
    if (okj($r)) lg('✅ checkin page task ok');
    jit(80000, 180000);
}

function doNaming(&$done) {
    $c = comps();
    if (!isset($c[83])) return;
    $d = json_decode((string)($c[83]['componentData'] ?? '{}'), true);
    if (!empty($d['petName'])) return;
    $r = doTask(83, ['petName' => 'Bo']);
    lg('naming: ' . $r['code']);
    jit(80000, 180000);
}

function doSimple($tt, &$done, $label = '') {
    if (isset($done[$tt])) return;
    $r = doTask($tt);
    if (okj($r)) lg("✅ $label$tt ok foods=" . (gd($r)['currentFoods'] ?? '?'));
    else {
        $code = (string)$r['code'];
        if ($code !== '33038') lg("$label$tt: $code " . ($r['msg'] ?? ''));
        if (in_array($code, ['33038','42601'], true)) $done[$tt] = 1;
    }
    jit(80000, 180000);
}

function doLucky() {
    $r = doTask(26, ['actionType' => 'claim']);
    if (okj($r)) lg('🍀 lucky prize ok foods=' . (gd($r)['currentFoods'] ?? '?'));
}

function doChests() {
    global $ACT, $SITE;
    $r = call('/friends/inviteHelpTask', ['actNameEn' => $ACT]);
    if (!okj($r)) return;
    $box = $r['info']['inviteMachineTaskData']['boxInviteMachineMission'] ?? [];
    $done = (int)($box['hasDoneTimes'] ?? 0); $limit = (int)($box['dailyCountLimit'] ?? 15); $cd = (int)($box['coolingDownSeconds'] ?? 0);
    if ($done >= $limit || $cd > 0) return;
    $rr = doTask(11);
    $tr = $rr['info']['taskResult'] ?? [];
    $rew = $tr['componentReward'] ?? 0;
    if (okj($rr) && $rew) lg('🎁 chest ' . ($done + 1) . "/$limit +{$rew}g foods=" . (gd($rr)['currentFoods'] ?? '?'));
}

function doFriends() {
    global $ACT;
    $d = call('/friends/dashboard', ['actNameEn' => $ACT]);
    if (!okj($d) || empty($d['info']['hasUnclaimedRewards'])) return;
    $s = call('/friends/search', ['actNameEn' => $ACT, 'pageNum' => 1, 'pageSize' => 20]);
    foreach (($s['info']['records'] ?? []) as $rec) {
        $mid = $rec['id'] ?? null; if (!$mid) continue;
        $r = call('/friends/claimReward', ['actNameEn' => $ACT, 'mutualId' => $mid]);
        if (okj($r)) lg('🤝 friend feed reward +' . ($r['info']['rewardsValue'] ?? 0) . 'g foods=' . (gd($r)['currentFoods'] ?? '?'));
    }
}

function doPlayaround() {
    global $ACT;
    $r = call('/playaround/dashboard', ['actNameEn' => $ACT]);
    if (!okj($r)) return;
    $tasks = $r['info']['taskList'] ?? [];
    foreach ($tasks as $t) {
        $sid = (int)$t['subTaskId']; $st = (int)($t['status'] ?? 0);
        if ($st === 0) {
            $rr = call('/playaround/interact', ['actNameEn' => $ACT, 'actionType' => 'checkin', 'subTaskId' => $sid]);
            if (okj($rr)) lg("🏅 playaround $sid check-in ok");
        } elseif ($st === 2) {
            $rr = call('/playaround/interact', ['actNameEn' => $ACT, 'actionType' => 'claim', 'subTaskId' => $sid]);
            if (okj($rr)) lg("🏅 playaround $sid CLAIMED " . ($t['reward'] ?? '?') . 'g');
        }
    }
}

function doMachine() {
    $d = detail([21]);
    $dat = $d[21]['data'] ?? null;
    if (!$dat) return;
    $tc = (int)($dat['totalClaimed'] ?? 0);
    foreach ([99, 50, 20, 10] as $amt) {
        $r = doTask(21, ['toClaim' => $amt, 'claimed' => $tc]);
        if (okj($r)) { lg("🏭 machine +{$amt}g (tc {$tc}) foods=" . (gd($r)['currentFoods'] ?? '?')); return; }
        if ((string)$r['code'] === '33038') return;
    }
}

function doFlowers() {
    $d = detail([62]);
    $dat = $d[62]['data'] ?? null;
    if (!$dat) return;
    $pots = $dat['potMap'] ?? [];
    foreach ($pots as $pid => $p) {
        $st = (int)($p['status'] ?? 0);
        if ($st === 2 || ($st === 1 && (int)($p['remainCD'] ?? 1) <= 0)) {
            $r = doTask(62, ['actionType' => 'claim', 'pot' => (int)$pid]);
            if (okj($r)) lg("🌸 flower claim $pid ok foods=" . (gd($r)['currentFoods'] ?? '?'));
            jit(80000, 160000);
        }
    }
    if ((int)($dat['planted'] ?? 0) < (int)($dat['plantLimit'] ?? 9)) {
        foreach ($pots as $pid => $p) {
            if ((int)($dat['planted'] ?? 0) >= (int)($dat['plantLimit'] ?? 9)) break;
            if ((int)($p['status'] ?? 0) === 0) {
                $r = doTask(62, ['actionType' => 'plant', 'pot' => (int)$pid]);
                if (okj($r)) { $dat['planted'] = (int)$dat['planted'] + 1; lg("🌸 flower plant $pid ok"); jit(80000, 160000); }
                else { lg("flower plant $pid: " . $r['code']); break; }
            }
        }
    }
}

function doMonopoly() {
    $d = detail([67]); $dat = $d[67]['data'] ?? null; if (!$dat) return;
    $claim = function ($subs) {
        foreach ($subs as $sub) {
            $r = doTask(67, ['actionType' => 'claim', 'subActions' => [$sub]]);
            if (okj($r)) lg("🎲 monopoly $sub ok foods=" . (gd($r)['currentFoods'] ?? '?'));
        }
    };
    if ((int)($dat['status'] ?? 0) === 0) { doTask(67, ['actionType' => 'start']); }
    $claim(['FEED_TASK','ADVANCE_ROLL_CLAIM','SIDE_QUEST','MAIN_QUEST']);
    for ($i = 0; $i < 12; $i++) {
        if ((int)($dat['availableDice'] ?? 0) <= 0) break;
        $steps = (int)($dat['sideQuest']['steps'] ?? 0);
        $r = doTask(67, ['actionType' => 'roll', 'steps' => $steps]);
        if (!okj($r)) break;
        $cd = $r['info']['taskResult']['componentData'] ?? null;
        if ($cd) $dat = json_decode($cd, true);
        lg('🎲 monopoly roll pos=' . ($dat['position'] ?? '?') . ' dice=' . ($dat['availableDice'] ?? '?'));
        jit(80000, 160000);
    }
    $claim(['FEED_TASK','ADVANCE_ROLL_CLAIM','SIDE_QUEST','MAIN_QUEST']);
}

function doAirdrop() {
    $d = detail([42]); $dat = $d[42]['data'] ?? null;
    if (!$dat || (int)($dat['coolingSeconds'] ?? 0) > 0) return;
    [$st] = state(); if (!$st) return;
    $g = $st['raw'];
    $r = doTask(42, ['currentFoods' => $g['currentFoods'] ?? 0, 'currentTools' => $g['currentTools'] ?? [],
        'moodValue' => ['moodValue' => $g['moodValue']['moodValue'] ?? null]]);
    if (okj($r)) lg('🎈 airdrop ok');
}

function doWalkdog() {
    foreach (taskList() as $c) {
        if ((int)$c['componentType'] !== 79) continue;
        $d = json_decode((string)($c['componentData'] ?? '{}'), true);
        $now = (int)($d['currentTimeStamp'] ?? time() * 1000);
        foreach (($d['windows'] ?? []) as $w) {
            if (in_array((int)$w['status'], [0, 4], true) && (int)$w['startTime'] <= $now) {
                $instr = ['windowId' => $w['windowId'], 'action' => ((int)$w['status'] === 0 ? 'CLAIM' : 'MAKEUP'), 'version' => $d['version'] ?? '1223'];
                $r = doCenter(79, $instr);
                if (okj($r)) lg('🐕 walkdog win' . $w['windowId'] . ' ok foods=' . (gd($r)['currentFoods'] ?? '?'));
            }
        }
    }
}

function doFoodmarket() {
    $d = detail([58]); $dat = $d[58]['data'] ?? null; if (!$dat) return;
    $now = (int)($dat['currentTimeStamp'] ?? time() * 1000);
    if ($now < (int)($dat['startTime'] ?? 0) || $now > (int)($dat['endTime'] ?? 0)) return;
    foreach (($dat['stages'] ?? []) as $st) {
        if (empty($st['claim'])) {
            $r = call('/secKill', ['actNameEn' => $GLOBALS['ACT'], 'taskType' => 58, 'instructionData' => json_encode(['level' => $st['level']])]);
            lg('🛒 foodmarket ' . $st['level'] . ': ' . $r['code'] . ' ' . ($r['msg'] ?? ''));
        }
    }
}

function doTomorrow2() {
    $d = detail([49]); $dat = $d[49]['data'] ?? null;
    if (!$dat || (int)($dat['status'] ?? 0) === 0) return;
    $r = doTask(49);
    if (okj($r)) lg('🌙 tomorrow2 ok foods=' . (gd($r)['currentFoods'] ?? '?'));
}

function doEasywins() {
    $d = detail([44]); $dat = $d[44]['data'] ?? null; if (!$dat) return;
    doTask(44, ['actionType' => 'open', 'subscriptionStatus' => false]);
    $idx = (int)($dat['currentIndex'] ?? 0);
    foreach (($dat['steps'] ?? []) as $s) {
        if ((int)$s['index'] !== $idx) continue;
        $all = true;
        foreach (($s['tasks'] ?? []) as $t) if ((int)($t['currentTimes'] ?? 0) < (int)($t['times'] ?? 1)) { $all = false; break; }
        if ($all) {
            $r = doTask(44, ['actionType' => 'claim', 'currentIndex' => $idx]);
            if (okj($r)) lg('🎁 easywins step ' . $idx . ' claimed foods=' . (gd($r)['currentFoods'] ?? '?'));
        }
    }
}

function doQuiz() {
    global $ACT, $BASE, $AT, $PROXY;
    $d = detail([59]); $dat = $d[59]['data'] ?? null; if (!$dat) return;
    $st = (int)($dat['status'] ?? 0);
    if ($st === 2) return; // locked: revival needs invites
    if ($st === 0) { $r = doTask(59, ['actionType' => 'start']); $cd = $r['info']['taskResult']['componentData'] ?? null; if ($cd) $dat = json_decode($cd, true); }
    for ($i = 0; $i < 60; $i++) {
        $q = $dat['currentQuestion'] ?? null; if (!$q) break;
        $keys = array_merge([$q['contentKey']], $q['optionKeys'] ?? []);
        $body = json_encode(['list' => $keys]);
        $ch = curl_init($BASE . '/ugrowth/api/common/getLanguage');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['content-type: application/json', 'Cookie: AT=' . $AT, 'referer: https://api-shein.shein.com/ugrowth/game/dog/puppykeep1214?site_uid=andshus&language=en'],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_SSL_VERIFYPEER => false]);
        if ($PROXY !== '') curl_setopt($ch, CURLOPT_PROXY, $PROXY);
        $lm = json_decode((string)curl_exec($ch), true); curl_close($ch);
        $lm = $lm['languages'] ?? [];
        $qt = $lm[$q['contentKey']] ?? ''; if ($qt === '') break;
        $opts = []; foreach ($q['optionKeys'] as $k) $opts[$k] = $lm[$k] ?? '';
        $pick = null;
        $ql = strtolower($qt);
        $neg = strpos(" $ql ", ' not ') !== false || strpos($ql, 'except') !== false || strpos($ql, 'worst') !== false;
        $silly = ['text message','formal letter','telepathy','opera','political debate','magic potion','sunbathing','colorful food','paint masterpiece','type on keyboard','moonwalk','roll their eyes','scales instead of fur','fly short distances','meowing','chirping','future meal','deep depression','complete indifference','goldfish','rock','nuclear submarine','writing poetry','climbing mountains','disco ball','tuba','snowshoe','ability to fly','invisibility','world domination','salsa',"can't bark",'two tails','snail','what the mother ate','favorite color','sloth','turtle','hanging upside down','selfies','karaoke','scuba','formal tuxedo','blue fur','microscopic','larger than a great dane','math genius','grow larger','stern letter','helicopter','pizza','submarine','wedding cake','cheetah','national anthem','dog translator','read','dance moves','napkin','yell at','ignore them','cat','poetry'];
        $isSilly = function ($t) use ($silly) { foreach ($silly as $s) if (strpos($t, $s) !== false) return true; return false; };
        if ($neg) { foreach ($opts as $k => $t) if ($isSilly(strtolower($t))) { $pick = $k; break; } }
        if (!$pick) { foreach ($opts as $k => $t) if (stripos($t, 'all of the above') !== false) { $pick = $k; break; } }
        if (!$pick) { $best = ''; foreach ($opts as $k => $t) if (!$isSilly(strtolower($t)) && strlen($t) > strlen($best)) { $best = $t; $pick = $k; } }
        if (!$pick) $pick = $q['optionKeys'][0];
        $r = doTask(59, ['actionType' => 'answer', 'optionKeys' => [$pick]]);
        if (!okj($r)) break;
        $cd = $r['info']['taskResult']['componentData'] ?? null; if (!$cd) break;
        $dat = json_decode($cd, true);
        lg('🧠 quiz stage=' . ($dat['currentStage'] ?? '?') . ' correct=' . (($dat['answerCorrect'] ?? false) ? 'yes' : 'no') . ' reward=' . ($dat['foodReward'] ?? 0));
        if (empty($dat['currentQuestion'])) break;
        jit(150000, 300000);
    }
}

function feedLoop($max = 10) {
    [$st] = state(); if (!$st) return;
    $g = $st['raw']; $fed = 0;
    while ((int)($g['currentFoods'] ?? 0) >= 100 && $fed < $max) {
        $r = feedDog($g, 1);
        if (!okj($r)) { if ((string)$r['code'] === '33002001') break; lg('feed: ' . $r['code'] . ' ' . ($r['msg'] ?? '')); break; }
        $g = gd($r) ?: $g; $fed++;
        jit(60000, 160000);
    }
    if ($fed) lg("🍖 fed x$fed foods=" . ($g['currentFoods'] ?? '?'));
    $r = toolUse($g);
    if (okj($r)) { $g = gd($r) ?: $g; lg('📈 toolUse +' . ($r['info']['addProgressTotal'] ?? 0) . ' progress=' . ($g['currentProgress'] ?? '?')); }
    doTask(3);
}

function exchangeNow() {
    [$st] = state(); if (!$st || $st['progress'] < 100) { lg('exchange skipped (prog<100)'); return false; }
    $aid = null;
    foreach ([true, false] as $cc) {
        $r = call('/exchange', ['actNameEn' => $GLOBALS['ACT'], 'addressId' => $aid, 'changeCredit' => $cc, 'changeCreditGoodsSource' => null, 'version' => 2]);
        lg('💳 exchange credit=' . ($cc ? '1' : '0') . ': ' . $r['code'] . ' ' . ($r['msg'] ?? ''));
        if (okj($r)) break;
        sleep(1);
    }
    [$st2] = state();
    if ($st2 && !empty($st2['goods']['exchangeSuccess'])) { lg('🎉 $30 CREDIT CLAIMED — DONE'); return true; }
    return false;
}

function runAll(&$done = []) {
    [$st, $r0] = state();
    if (!$st) { lg('state fail: ' . ($r0['code'] ?? '?') . ' ' . ($r0['msg'] ?? '')); return null; }
    lg("START foods={$st['foods']} progress={$st['progress']} status={$st['playStatus']}");
    doSignin($done); doCheckin(); doNaming($done);
    foreach ([17, 10, 14, 12, 29, 85, 54] as $tt) doSimple($tt, $done);
    doLucky(); doFriends(); doChests(); doPlayaround();
    doMonopoly(); doMachine(); doFlowers(); doAirdrop(); doWalkdog(); doFoodmarket(); doTomorrow2(); doEasywins(); doQuiz();
    feedLoop(10);
    [$st2] = state();
    if ($st2) {
        lg("END foods={$st2['foods']} progress={$st2['progress']}");
        if ($st2['progress'] >= 100) return exchangeNow();
    }
    return false;
}

/* ---------------- entry + SECURITY ---------------- */
$cmd = $argv[1] ?? ($_GET['cmd'] ?? 'loop');

// ---- password lock (web requests only; CLI/cron never needs it) ----
// Change this to a long random password. Login: user "shein" + this password (HTTP Basic), or ?pw=...
$AUTH_PASSWORD = getenv('SHEIN_PASS') ?: 'CHANGE-ME-9f4c2b7e1a6d8c3f5b0e2a9d4c7f1b6e';
$ALLOWED_IPS = []; // optional whitelist: ['1.2.3.4']
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    header('Content-Type: text/plain; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Cache-Control: no-store, private, max-age=0');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    if ($ALLOWED_IPS && !in_array($_SERVER['REMOTE_ADDR'] ?? '', $ALLOWED_IPS, true)) {
        http_response_code(403); exit("forbidden\n");
    }
    $u = $_SERVER['PHP_AUTH_USER'] ?? '';
    $pw = $_SERVER['PHP_AUTH_PW'] ?? ($_GET['pw'] ?? '');
    $okpw = ($pw !== '' && hash_equals($AUTH_PASSWORD, (string)$pw) && ($u === '' || $u === 'shein'));
    if (!$okpw) {
        usleep(700000); // slow brute force
        http_response_code(401);
        header('WWW-Authenticate: Basic realm="SHEIN-GOD", charset="UTF-8"');
        exit("authentication required\n");
    }
}

// single-instance lock (prevents overlapping cron runs)
$lockFh = @fopen(sys_get_temp_dir() . '/shein_god_' . md5($AT) . '.lock', 'c');
if ($lockFh && !flock($lockFh, LOCK_EX | LOCK_NB)) {
    echo "busy (another run in progress)\n"; exit(0);
}

if ($cmd === 'status') {
    [$st, $r] = state();
    if (!$st) { echo "fail: {$r['code']} {$r['msg']}\n"; exit(1); }
    echo "foods={$st['foods']} progress={$st['progress']} version={$st['version']} status={$st['playStatus']}\n";
    exit(0);
}

if ($cmd === 'once') {
    $done = [];
    runAll($done);
    exit(0);
}

// loop mode: runs forever (CLI) / one pass per HTTP request (web)
$done = [];
while (true) {
    $fin = runAll($done);
    if ($fin) break;
    if (PHP_SAPI !== 'cli') break;      // web request: one pass then return
    sleep(max(10, $INTERVAL));
}
