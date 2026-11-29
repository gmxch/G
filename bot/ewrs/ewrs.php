<?php

return (new class {
    
    use Base, Mimic;
    
    private $api;
    private $acc;
    private $banner;
    private array $ctx;
    private array $hcf;
    
    private string $host = 'https://earncryptowrs.in';
    private string $r = '/?r=5621';
    private string $ip = '';
    private string $domain;
    
    private string $mail, $pass;
    
    private bool $claim = true;
    private bool $SLDONE = true;
    private bool $ADDONE = false;
    private array $headersCF = [];
    
    public function __construct() {
        $this->api = onKeys();
        $this->domain = parse_url($this->host, PHP_URL_HOST);
        
        $this->acc = Config::credential(['ua' => fn() => Config::uagent('nolinux')], false, ['login', 'PROXY']);
        putenv("PROXY=" . $this->acc['PROXY']);
        
        Proxy::load();
        Check::Geo();
        
        $this->mail = $this->acc['login'];
        
        Inf::setup(
            $this->acc['ua'],
            Config::cookie($this->mail),
            $this->ip,
            false, 
            $this->mail
        );
        
        $b = $this->banner = Banner::getInstance();
        $b->show();
        $b->task1('ok', $this->mail);
        $b->task2('ok', "site: " . $this->host);
    }
    
    public function exec() {
        $claimed = 0;
        $habis = [];
        $curr = '';
        $skipped = [];
        
        $this->headersCF = inf::Nethead(array_merge($this->headersCF, $this->adcookie()));
        
        login:
            Proxy::load();
            Check::Geo();
        
        $this->generateFingerprint($this->acc['ua']);
        
        while (true) {
            $dash = null;
            $ret = 0;
            
            do {
                $ret++;
                $l = Inf::check("{$this->host}/app/dashboard", $this->headersCF, '/app/auth/validation');
                
                if ($l['ok']) {
                    $dash = $l['html'];
                    logx('Info', "logged in", false); 
                    _sle(3); _clr();
                    #var_dump($dash); die;
                    break;
                }
                
                if ($ret >= 10) $this->logger('err', "can't login", 'RETRY LIMIT REACHED, CHECK BROWSER', true);
                
                Logger::X('err', "logging in", false); 
                _sle(3); _clr();
                $po = null;
                
                $_0 = Net::X($this->host.$this->r, 'GET', null, Inf::$cookie, $this->headersCF, '', Inf::$uagent, d: true);
                $_0 = $this->checkCF($this->headersCF, $this->host, $_0);
                
                if (!empty($_0) && $_0 !== 99) {
                    $f = Scraper::payload($_0)[0] ?? null;
                    #var_dump($f); die;
                    
                    if (!empty($f)) {
                        $pa = $f['payload'];
                        $cre = [
                            'uid' => md5($this->mail),
                            'dv' => $this->__dv(),
                            'wallet' => $this->mail
                        ];
                        #$cap = $this->_cp($_0);
                        $cap = Solve::exec($_0, $this->host, $this->api, $pa);
                        if (isset($cap['trouble'])) continue;
                        
                        $po = array_merge($pa, $cap, $cre);
                        if (empty($po['private_ip'])) $po['private_ip'] = $this->get_PrivateIP();
                    }
                }
                
                if ($po) {
                    #var_dump($this->browserFingerprint);
                    #var_dump($po); die;
                    $ve = Net::X($f['url'], 'POST', $po, Inf::$cookie, $this->headersCF, $this->host.$this->r, Inf::$uagent);
                    #_put('ve.html', $ve); die;
                    
                    
                }
                
            } while (empty($dash));
            #_put('dash.html', $dash); die;
            
            $_fa = Scraper::_xP($dash, "//div[contains(@class,'gx-group')][.//span[normalize-space()='Faucets']]/div[contains(@class,'gx-sub')]/a/@href");
            #print_r($_fa);
            
            if ($this->claim) {
                foreach ($_fa as $fa) {
                    $_c = basename(parse_url($fa)['path']);
                    if (!empty($curr) && !str_contains($_c, $curr)) continue;
                    
                    if (isset($habis[$fa])) {
                        $curr = '';
                        continue;
                    }
                    
                    print(FGd['CYN']." ".ITAL.'processing  ');
                    Logger::X('err', $_c);
                    
                    $ret99 = 0;
                    while (true) {
                        #styler("waiting for next claim", fn() => _sle(10));
                        $ret99++;
                        $fau = Net::C($fa, 'GET', null, Inf::$cookie, $this->headersCF, $this->host, Inf::$uagent, d: true);
                        
                        if ($fau === 99) {
                            if ($ret99 >= 5) goto login;
                            continue;
                        }
                        $ret99 = 0;
                        
                        $fau = $this->checkCF($this->headersCF, $fa, $fau);
                        _put('fau.html', $fau);
                        
                        if ($ban = $this->isBan($fau)) {
                            if (!$this->SLDONE) {
                                $curr = $_c;
                                break;
                            }
                            styler("waiting for unlocked {$ban['tmr']}", fn() => _sle($ban['sleep']));
                            continue;
                        }
                        
                        $po = null;
                        if (!empty($fau) && $fau !== 99) {
                            $f = Scraper::payload($fau, 'faucetClaimForm')[0] ?? null;
                            if (str_contains($fau, '/app/auth/validation')) continue 2;
                            
                            if (!empty($f)) {
                                #var_dump($f);
                                $this->get_beacon($fau, $fa);
                                
                                $pa = $f['payload'];
                                $cre = [
                                    'dv' => $this->__dv()
                                ];
                                $cap = Solve::exec($fau, $this->host, $this->api, $pa);
                                
                                if (($pa['captcha']) == 'mcaptcha') $cap = $this->mCap($fa, $pa);
                                
                                #var_dump($cap);
                                if (isset($cap['trouble'])) continue;
                                
                                $po = array_merge($pa, $cap, $cre);
                                
                                
                                
                                
                            }
                            
                            
                            
                        }
                        
                        if (!empty($po)) {
                            $cla = Net::X($f['url'], 'POST', $po, Inf::$cookie, $this->headersCF, $fa, Inf::$uagent);
                            _put('cla.html', $cla);
                            
                            if (empty($cla) || ($cla === 99)) continue;
                            
                            $mf = Scraper::_jP($cla, "/Toast\.fire\(\s*\{.*?icon:\s*'([^']+)'.*?title:\s*'([^']+)'.*?text:\s*'([^']+)'/s") ?? [];
                            #var_dump($mf);
                            if (!empty($mf[2][0])) {
                                
                                $stt = $mf[1][0];
                                $msg = $mf[3][0];
                                $this->logger($stt, 'fct', $msg);
                                
                                if (preg_match('/sufficient|could not be processed/i', $msg)) {
                                    $habis[$fa] = true;
                                    break;
                                }
                                
                                if (preg_match('/blacklist|flagged|banned|nti fraud/i', $msg)) die;
                                
                                if (stripos($msg, 'Shortlink')) {
                                    if ($this->SLDONE) die;
                                    $curr = $_c;
                                    break 2;
                                }
                                
                            }
                            
                            
                            
                            
                        }
                        
                        styler("waiting for next claim", fn() => _sle(10));
                        
                    }
                    
                    
                    
                    
                    
                    
                    die;
                }
            }
            
            if (count($habis) === count($_fa)) $this->logger('ok', '', 'beres', 1);
            
        }
        
        
        
        
    }
    
    private function get_beacon($html, $reff) {
        $abs = Scraper::_get($html, 'var C=') ?: Scraper::_get($html, 'spcjs.php') ?: Scraper::_get($html, 'footerads.php');
        
        $key = [];
        if ($abs) {
            $C = json_decode((Scraper::_jP($abs, '/var C=(\{.*?\}),bad=/s')[1][0] ?? ''), 1);
            if (!$C) return $this->logger('err', 'beacon ads', "Nonce beacon json config");
            
            $nonce = $C['n'] ?? '';
            if (!preg_match('/^[a-f0-9]{24}$/', $nonce)) return $this->logger('err', 'beacon ads', "invalid Nonce: '$nonce'");
            
            $mode = $C['m'] ?? 'block';
            $gracePage = (int)($C['g'] ?? 0);
            $beacons = $C['b'] ?? [];
            $footer = $C['q'] ?? [];
            
            if (count($footer) < 3 || empty($footer[1]) || empty($footer[2])) return $this->logger('err', 'beacon ads', "Invalid Footerads config");
            
            $cleanUrl = $footer[1];
            $cleanVar = $footer[2];
            foreach ($beacons as $i => $b) {
                $b_u = $b[1];
                $b_v = $b[2];
                
                $key[] = $this->extractBcn(
                    Net::X(
                        $b_u,
                        'GET',
                        [
                            'n' => $nonce,
                            'v' => $b_v,
                            'r' => bin2hex(random_bytes(5))
                        ],
                        Inf::$cookie,
                        $this->headersCF,
                        $reff, Inf::$uagent
                    ),
                    $b_v
                );
                
            }
            
        }
        
        if ($key) {
            $tk = implode('', $key);
            
            if (strlen($tk) !== 24) {
                return;
            }
            
            $c_resp = Net::X(
                $cleanUrl,
                'GET',
                [
                    'n' => $nonce,
                    'c' => '1',
                    'k' => $tk,
                    'v' => $cleanVar,
                    'r' => bin2hex(random_bytes(5)),
                ],
                Inf::$cookie,
                $this->headersCF,
                $reff,
                Inf::$uagent
            );
            #var_dump($c_resp);
        }
        
    }
    
    private function extractBcn($response, $varname) {
        $var = preg_quote($varname, '/');
    
        if (preg_match('/window\.' . $var . '\s*=\s*["\']([a-f0-9]{8})["\']/i', $response, $m)) {
            return strtolower($m[1]) ?? '';
        }
    
        if (preg_match('/["\']([a-f0-9]{8})["\']/i', $response, $m)) {
            return strtolower($m[1]) ?? '';
        }
    
        return '';
    }
    
    private function mCap($reff, $form) {
        
        $hasil = $finalCbits = null;
        $payload = ['scope' => 'claim', 'peek' => 1];
        $M_0 = json_decode(
            Net::X("{$this->host}/mcaptcha/challenge",
            'POST',
            SolveUtils::webkitID($payload, $bon),
            Inf::$cookie, 
            ["Content-Type: multipart/form-data; boundary=$bon"],
            $reff,
            Inf::$uagent)
        ?: '', 1)['cbits'] ?? null;
        #var_dump($M_0);
        
        if ($M_0) {
            $M_1 = json_decode(
                Net::X("{$this->host}/mcaptcha/challenge",
                'POST',
                SolveUtils::webkitID(['scope' => 'claim'], $bon),
                Inf::$cookie, 
                ["Content-Type: multipart/form-data; boundary=$bon"],
                $reff,
                Inf::$uagent)
            ?: '', 1);
            #var_dump($M_1);
            
            if (!empty($M_1) && isset($M_1['cid']) && isset($M_1['title'])) {
                
                $main = Net::X($M_1['img'], 'GET', null, Inf::$cookie, $this->headersCF, $reff, Inf::$uagent);
                #_put('main.png', $main);
                $hint = Net::X($M_1['hint'], 'GET', null, Inf::$cookie, $this->headersCF, $reff, Inf::$uagent);
                #_put('hint.png', $hint);
                
                $text = $M_1['title'].' '.$M_1['keyword'];
                $sub = $M_1['sub'] ?? '';
                
                $payload_cap = [
                    'main' => base64_encode($main),
                    'hint' => base64_encode($hint),
                    'text' => $text,
                    'sub' => $sub
                ];
                
                $hasil = [
                    'scope' => 'claim',
                    'cid' => $M_1['cid']
                ];
                $solution = $this->igris($payload_cap);
                if ($solution) {

                    $cid  = $M_1['cid'];
                    $salt = $M_1['pow']['salt'];
                    $bits = $M_1['pow']['bits'];
                    
                    $setPOW = microtime(true);
                    $hasil['pow'] = (string)SolveUtils::Pow("{$cid}:{$salt}:", 4)['nonce'];
                    $endPOW = microtime(true);
                    
                    $hasil = array_merge($hasil, $this->__bh($solution['coords'], $payload_cap['main'], (int)round(($endPOW - $setPOW) * 1000)));
                    
                }
            } else if ($M_1['status'] == 'passed') $finalCbits = (int)($M_1['cbits'] ?? 13);
            
        }
        
        if ($hasil && isset($hasil['points'])) {
            #var_dump($hasil);
            
            # verif
            $M_2 = json_decode(Net::X(
                "{$this->host}/mcaptcha/verify",
                'POST',
                SolveUtils::webkitID($hasil, $bon),
                Inf::$cookie,
                ["Content-Type: multipart/form-data; boundary=$bon"],
                $reff,
                Inf::$uagent
            ) ?: '', true);
            #var_dump($M_2);
            if (isset($M_2['status']) || $M_2['status'] == 'ok') $finalCbits = (int)($verifyRes['cbits'] ?? $M_1['cbits'] ?? 13);
            
        }
        
        if ($finalCbits) {
            $claimToken = '';
            foreach ($form as $key => $val) {
                if (strlen($val) === 32 && $key !== 'csrf_test_name') {
                    $claimToken = $val;
                    break;
                }
            }
            
            #$claimToken = null;
            if (!empty($claimToken)) {
                return [
                    'mc_cpow' => (string)SolveUtils::Pow($claimToken . ':claim:', (int)ceil($finalCbits / 4))['nonce'],
                    'mc_hp' => '',
                    'captcha' => 'mcaptcha'
                ];
            }
            
        }
        return ['trouble' => 1];
    }
    
    private function igris($data, $solver_token = '') {
        
        $g1 = json_decode(Net::S(
            "https://monster-production-d4ac2a3f.up.railway.app/solve",
            'POST',
            [
                "scene" => $data['main'],
                "ref" => $data['hint'],
                "q" => [$data['text']],
                "s" => $data['sub']
            ],
            [
                "X-Solver-Token: $solver_token"
            ],
            json: 1
        )?: '', 1);
        #var_dump($g1);
        
        if (!empty($g1) && isset($g1['coords']) && isset($g1['points'])) return $g1;
        
        return null;
    }
    
    private function __bh($solverCoords, $imageBase64, $powMs) {
        $dimensi = getimagesizefromstring(base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $imageBase64)));
        $imageWidth  = $dimensi ? $dimensi[0] : 800;
        $imageHeight = $dimensi ? $dimensi[1] : 600;
    
        $screen = $this->get('screen');
        $nav = $this->get('navigator');
        $tz = $this->get('timezone');
    
        $env = [
            'wd' => ($nav['webdriver'] ?? false) ? 1 : 0,
            'lg' => count($nav['languages'] ?? ['en-US']),
            'sw' => $screen['width'] ?? 1920,
            'sh' => $screen['height'] ?? 1080,
            'ow' => $screen['outerWidth'] ?? 1920,
            'tp' => $nav['maxTouchPoints'] ?? 0,
            'hc' => $nav['hardwareConcurrency'] ?? 8,
            'dpr'=> $screen['devicePixelRatio'] ?? 1.0,
            'tz' => $tz['timezoneOffset'] ?? 0,
            'ac' => rand(5, 25)
        ];
    
        $taps = [];
        $points = [];
        $baseTime = rand(1000, 3000);
        foreach ($solverCoords as $index => $coord) {
            $rx = round($coord[0] / $imageWidth, 4);
            $ry = round($coord[1] / $imageHeight, 4);
    
            $taps[] = [
                $baseTime + ($index * rand(500, 1500)),
                (int)round($rx * 1000),
                (int)round($ry * 1000),
                1,
                ($env['tp'] > 0) ? 'touch' : 'mouse'
            ];
            $points[] = ['x' => $rx, 'y' => $ry];
        }
    
        $moves = [];
        foreach ($this->gen_Mouse() as $move) $moves[] = [$move['t'], (int)min($move['x'], $env['sw']), (int)min($move['y'], $env['sh'])];
    
        return [
            'bh' => json_encode(['v' => 1, 't' => $taps, 'm' => $moves, 'e' => $env, 'pw' => $powMs]),
            'points' => json_encode($points)
        ];
    }
    
    public function __dv() {
        $fp = $this->browserFingerprint;
        $n  = $fp['navigator'] ?? [];
        $s  = $fp['screen'] ?? [];
        $t  = $fp['timezone'] ?? [];
        $w  = $fp['webgl'] ?? [];
        $u  = $fp['device']['userAgentData'] ?? [];

        $ua = $n['userAgent'] ?? '';
        $isAndroid = stripos($ua, 'Android') !== false;
        $isMobile  = $this->_mobile($ua);
        $mob = $isMobile ? 1 : 0;
        $isChrome  = stripos($ua, 'Chrome') !== false;

        $pf  = $n['platform'] ?? 'Win32';
        $udp = $u['platform'] ?? 'Windows';

        $lg = implode(',', $n['languages'] ?? [$n['language'] ?? 'en-US']);

        $dvFonts = [
            'Arial','Calibri','Cambria','Segoe UI','Tahoma','Verdana',
            'Helvetica Neue','Roboto','Noto Sans','Ubuntu','DejaVu Sans',
            'Liberation Sans','San Francisco','Menlo','Consolas',
            'Courier New','Georgia','Times New Roman','Nirmala UI','Mangal',
        ];
        $have = array_map('strtolower', $fp['fonts']['fonts'] ?? []);
        $fo = '';
        foreach ($dvFonts as $f) $fo .= in_array(strtolower($f), $have, true) ? '1' : '0';

        /* WebGL */
        $glOk = !empty($w['renderer']) && !empty($w['vendor']);
        $glv  = $glOk ? (string)$w['vendor']   : '';
        $glr  = $glOk ? (string)$w['renderer'] : '';
        $glp  = $glOk ? substr(md5(implode(',', $w['extensions'] ?? [])), 0, 8) : '';

        /* canvas & audio */
        $cv = substr($fp['canvas']['hash'] ?? md5(''), 0, 8);
        $au = number_format(
            100 + (hexdec(substr($fp['audio']['hash'] ?? md5(''), 0, 6)) / 0xFFFFFF) * 50,
            6, '.', ''
        );

        $dv = [
            'v'      => 1,
            'wd'     => !empty($n['webdriver']) ? 1 : 0,
            'tz'     => $t['timezone']       ?? 'UTC',
            'tzo'    => (int)($t['timezoneOffset'] ?? 0),
            'lg'     => $lg,
            'pf'     => $pf,
            'mob'    => $mob,
            'udp'    => $udp,
            'hc'     => (int)($n['hardwareConcurrency'] ?? 8),
            'dm'     => (int)($n['deviceMemory']        ?? 8),
            'mtp'    => (int)($n['maxTouchPoints']      ?? 0),
            'sw'     => (int)($s['width']       ?? 1920),
            'sh'     => (int)($s['height']      ?? 1080),
            'aw'     => (int)($s['availWidth']  ?? 1920),
            'ah'     => (int)($s['availHeight'] ?? 1040),
            'cd'     => (int)($s['colorDepth']  ?? 24),
            'dpr'    => (float)($s['devicePixelRatio'] ?? ($isMobile ? 2.625 : 1)),
            'ow'     => (int)($s['outerWidth']  ?? $s['width']  ?? 1920),
            'oh'     => (int)($s['outerHeight'] ?? $s['height'] ?? 1080),
            'iw'     => (int)($s['innerWidth']  ?? 1903),
            'ih'     => (int)($s['innerHeight'] ?? 960),
            'glv'    => $glv,
            'glr'    => $glr,
            'glp'    => $glp,
            'gl'     => $glOk ? 1 : 0,
            'glc'    => 0,
            'cv'     => $cv,
            'fo'     => $fo,
            'pl'     => (int)($n['plugins'] ?? ($isChrome ? 5 : 0)),
            'pdf'    => !empty($n['pdfViewerEnabled']) ? 1 : 0,
            'cr'     => $isChrome ? 1 : 0,
            'ptr'    => $isMobile ? 'c' : 'f',
            'hv'     => $isMobile ? 0 : 1,
            'cookie' => !empty($n['cookieEnabled']) ? 1 : 0,
            't'      => (int)(microtime(true) * 1000),
            'au'     => $au,
        ];

        return base64_encode(json_encode($dv));
    }
    
})->exec();


