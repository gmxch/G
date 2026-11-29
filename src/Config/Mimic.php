<?php

trait Mimic {
    protected array $browserFingerprint = [];
    protected array $navigatorFingerprint = [];
    protected array $screenFingerprint = [];
    protected array $timezoneFingerprint = [];
    protected array $canvasFingerprint = [];
    protected array $webglFingerprint = [];
    protected array $audioFingerprint = [];
    protected array $fontFingerprint = [];
    protected array $behaviorFingerprint = [];

    private static array $_cache = [];
    protected bool $webViewProfile = false;
    
    public function setWebViewProfile($v) {
        $this->webViewProfile = $v; 
    }

    protected function generateFingerprint($userAgent) {
        $this->_nvgator($userAgent);
        $this->_screen($userAgent);
        $this->_tzone();
        $this->_canvas();
        $this->_webGL($userAgent);
        $this->_audio();
        $this->_fonts($userAgent);
        $this->_bhvior();
        $this->_basic($userAgent);
    }

    protected function _nvgator($ua) {
        $isMobile = $this->_mobile($ua);
        $isChrome = stripos($ua, 'Chrome')  !== false;
        $isFirefox = stripos($ua, 'Firefox') !== false;
        $langStr = LANGUAGE();
        $langs = array_values(array_filter(explode(',', $langStr)));
        if (empty($langs)) $langs = ['en-US'];
        $primary = $langs[0];

        $this->navigatorFingerprint = [
            'userAgent' => $ua,
            'platform' => $this->rand_pltform($ua),
            'vendor' => $this->rand_vendor($ua),
            'vendorSub' => '',
            'productSub' => $isChrome ? '20030107' : ($isFirefox ? '20100101' : ''),
            'product' => 'Gecko',
            'appName' => 'Netscape',
            'appVersion' => $this->rand_appver($ua),
            'appCodeName' => 'Mozilla',
            'language' => $primary,
            'languages' => $langs,
            'cookieEnabled' => true,
            'doNotTrack' => $this->get_DNT(),
            'hardwareConcurrency' => $this->get_concur(),
            'deviceMemory' => $this->get_Dmem(),
            'maxTouchPoints' => $isMobile ? $this->get_Touch($ua) : 0,
            'onLine' => true,
            'webdriver' => false,
            'pdfViewerEnabled' => !$this->_isWebView($ua),
            'plugins' => $this->_isWebView($ua) ? 0 : ($isChrome ? 5 : 0),
            'connection' => [
                'effectiveType' => $this->get_NET(),
                'rtt' => $this->getRTT(),
                'downlink' => $this->get_Dlink(), 
                'saveData' => false,
            ],
        ];
    }

    protected function _screen($ua) {
        $isMobile = $this->_mobile($ua);
        $isAndroid = stripos($ua, 'Android') !== false;
        $res = $isMobile ? $this->res_mobiles() : $this->res_desktop();

        if ($isMobile) {
            $innerW = $res['availWidth'];
            $innerH = $res['availHeight'] - rand(80, 140);
            $dpr    = $isAndroid ? 2.625 : 3.0;
        } else {
            $innerW = $res['availWidth'] - 17;
            $innerH = $res['availHeight'] - 80;
            $dpr    = 1.0;
        }

        $this->screenFingerprint = [
            'width' => $res['width'],
            'height' => $res['height'],
            'availWidth' => $res['availWidth'],
            'availHeight' => $res['availHeight'],
            'innerWidth' => $innerW,
            'innerHeight' => $innerH,
            'outerWidth' => $res['width'],
            'outerHeight' => $res['height'],
            'devicePixelRatio' => $dpr,
            'colorDepth' => 24,
            'pixelDepth' => 24,
            'orientation' => [
                'type'  => $isMobile ? 'portrait-primary' : 'landscape-primary',
                'angle' => 0,
            ],
        ];
    }

    protected function _tzone() {
        $tz = TIMEZONE();
        $dt = new DateTime('now', new DateTimeZone($tz));
        $this->timezoneFingerprint = [
            'timezone' => $tz,
            'timezoneOffset' => $dt->getOffset() / 60,
            'dstOffset' => $this->get_tzone($tz),
            'timezoneName' => $dt->format('T'),
            'daylightSaving' => (bool) $dt->format('I'),
        ];
    }

    protected function _canvas() {
        $this->canvasFingerprint = [
            'hash' => $this->gen_canvas(),
            'winding' => true,
            'geometry' => ['points' => 30, 'complexity' => 3, 'winding' => true],
        ];
    }

    protected function _webGL($ua) {
        if ($this->_isWebView($ua)) {
            $this->webglFingerprint = [
                'renderer' => '', 'vendor' => '', 'version' => '',
                'shadingLanguageVersion' => '', 'extensions' => [],
            ];
            return;
        }
        $this->webglFingerprint = $this->_mobile($ua)
            ? $this->wGL_mobiles()
            : $this->wGL_desktop();
    }

    protected function _audio() {
        $this->audioFingerprint = [
            'hash'         => $this->gen_Audio(),
            'sampleRate'   => 44100,
            'channelCount' => 2,
            'fftSize'      => 2048,
            'audioContext' => [
                'latencyHint' => 'interactive',
                'sampleRate'  => 44100,
                'state'       => 'running',
            ],
        ];
    }

    protected function _fonts($ua) {
        $this->fontFingerprint = [
            'fonts' => $this->get_Fonts($ua),
            'hash'  => $this->gen_Fonts($ua),
        ];
    }

    protected function _bhvior() {
        $this->behaviorFingerprint = [
            'mouseMovement'  => $this->gen_Mouse(),
            'typingSpeed'    => $this->gen_Type(),
            'scrollBehavior' => $this->gen_Scroll(),
            'clickPattern'   => $this->gen_Click(),
            'keystrokeDelay' => $this->gen_Kstroke(),
        ];
    }

    protected function _basic($ua) {
        $this->browserFingerprint = [
            'navigator'   => $this->navigatorFingerprint,
            'screen'      => $this->screenFingerprint,
            'timezone'    => $this->timezoneFingerprint,
            'canvas'      => $this->canvasFingerprint,
            'webgl'       => $this->webglFingerprint,
            'audio'       => $this->audioFingerprint,
            'fonts'       => $this->fontFingerprint,
            'behavior'    => $this->behaviorFingerprint,
            'device'      => $this->_device($ua),
            'network'     => $this->_ntwork(),
            'permissions' => $this->_permss(),
            'storage'     => $this->_strage(),
            'media'       => $this->_media($ua),
        ];

        $this->headersCF = array_merge($this->headersCF, [
            'X-Fingerprint' => base64_encode(json_encode($this->browserFingerprint)),
            'X-FP-Hash'     => $this->gen_fphash(),
            'X-FP-Data'     => $this->gen_fpdata(),
        ]);
    }

    protected function _device($ua): array {
        $isMobile = $this->_mobile($ua);
        return [
            'deviceType' => $isMobile ? 'mobile' : 'desktop',
            'deviceMemory' => $this->get_Dmem(),
            'hardwareConcurrency' => $this->get_concur(),
            'maxTouchPoints' => $isMobile ? $this->get_Touch($ua) : 0,
            'userAgentData' => [
                'brands' => $this->gen_Browser($ua),
                'mobile' => $isMobile,
                'platform' => $this->ua_ch_platform($ua),
            ],
        ];
    }

    protected function _ntwork(): array {
        $c = $this->navigatorFingerprint['connection'] ?? [];
        return [
            'connectionType' => $c['effectiveType'] ?? '4g',
            'rtt' => $c['rtt']           ?? 100,
            'downlink' => $c['downlink']      ?? 10.0,
            'saveData' => false,
            'effectiveType'  => $c['effectiveType'] ?? '4g',
        ];
    }

    protected function _permss(): array {
        return [
            'geolocation'     => 'prompt',
            'notifications'   => 'prompt',
            'microphone'      => 'prompt',
            'camera'          => 'prompt',
            'clipboard-read'  => 'prompt',
            'clipboard-write' => 'prompt',
        ];
    }

    protected function _strage(): array {
        return [
            'localStorage'   => true,
            'sessionStorage' => true,
            'indexedDB'      => true,
            'cookieEnabled'  => true,
        ];
    }

    protected function _media($ua): array {
        $isMobile = $this->_mobile($ua);
        return [
            'audioinput'  => 1,
            'audiooutput' => 1,
            'videoinput'  => $isMobile ? 2 : 1,
        ];
    }

    protected function _mobile($ua) {
        return (stripos($ua, 'Mobile') !== false
             || stripos($ua, 'Android') !== false
             || stripos($ua, 'iPhone')  !== false
             || stripos($ua, 'iPad')    !== false);
    }

    protected function _isWebView($ua): bool {
        if ($this->webViewProfile) return true;
        return (bool) preg_match('/;\s*wv[;)]/', $ua);
    }

    protected function get_concur() {
        $ua = $this->navigatorFingerprint['userAgent'] ?? '';
        return 8;
    }

    protected function get_tzone($tz) {
        $now    = new DateTime('now', new DateTimeZone($tz));
        $future = clone $now;
        $future->modify('+6 months');
        return ($future->getOffset() - $now->getOffset()) / 60;
    }

    protected function get_Dmem() {
        $ua = $this->navigatorFingerprint['userAgent'] ?? '';
        if (stripos($ua, 'Android') !== false) return 4;
        if (stripos($ua, 'iPhone')  !== false) return 4;
        return 8;
    }

    protected function get_Touch($ua = '') {
        if ($this->_isWebView($ua)) return 2;
        return 5;
    }

    protected function get_NET() {
        $country = COUNTRY_CODE();
        if (in_array($country, ['ID','IN','VN','PH','TH'], true)) return '4g';
        if (in_array($country, ['US','UK','DE','FR','JP'], true)) return '4g';
        return '4g';
    }

    protected function getRTT() {
        $country = COUNTRY_CODE();
        if (in_array($country, ['ID','IN','VN','PH','TH'], true)) return rand(150, 300);
        if (in_array($country, ['US','UK','DE','FR','JP'], true)) return rand(50, 150);
        return rand(100, 200);
    }

    protected function get_DNT() {
        return rand(0, 2) === 0 ? '1' : null;
    }

    protected function get_Dlink() {
        $country = COUNTRY_CODE();
        if (in_array($country, ['ID','IN','VN','PH','TH'], true)) return round(rand(10, 50) / 10.0, 1);
        if (in_array($country, ['US','UK','DE','FR','JP'], true)) return round(rand(50, 100) / 10.0, 1);
        return round(rand(30, 70) / 10.0, 1);
    }

    protected function res_desktop(): array {
        $r = [
            ['width'=>1920,'height'=>1080,'availWidth'=>1920,'availHeight'=>1040],
            ['width'=>1366,'height'=>768, 'availWidth'=>1366,'availHeight'=>728],
            ['width'=>1536,'height'=>864, 'availWidth'=>1536,'availHeight'=>824],
            ['width'=>1440,'height'=>900, 'availWidth'=>1440,'availHeight'=>860],
            ['width'=>2560,'height'=>1440,'availWidth'=>2560,'availHeight'=>1400],
        ];
        return $r[array_rand($r)];
    }

    protected function res_mobiles(): array {
        $r = [
            ['width'=>375,'height'=>667,'availWidth'=>375,'availHeight'=>667],
            ['width'=>390,'height'=>844,'availWidth'=>390,'availHeight'=>844],
            ['width'=>393,'height'=>852,'availWidth'=>393,'availHeight'=>852],
            ['width'=>428,'height'=>926,'availWidth'=>428,'availHeight'=>926],
            ['width'=>360,'height'=>800,'availWidth'=>360,'availHeight'=>800],
        ];
        return $r[array_rand($r)];
    }

    protected function wGL_desktop(): array {
        $g = [
            ['renderer'=>'ANGLE (NVIDIA, NVIDIA GeForce RTX 3060 Direct3D11 vs_5_0 ps_5_0, D3D11)',
             'vendor'=>'Google Inc. (NVIDIA)','version'=>'WebGL 2.0 (OpenGL ES 3.0 Chromium)'],
            ['renderer'=>'ANGLE (Intel, Intel(R) Iris(R) Xe Graphics (0x00009A49) Direct3D11 vs_5_0 ps_5_0, D3D11)',
             'vendor'=>'Google Inc. (Intel)','version'=>'WebGL 2.0 (OpenGL ES 3.0 Chromium)'],
            ['renderer'=>'ANGLE (AMD, AMD Radeon RX 6700 XT (0x000073DF) Direct3D11 vs_5_0 ps_5_0, D3D11)',
             'vendor'=>'Google Inc. (AMD)','version'=>'WebGL 2.0 (OpenGL ES 3.0 Chromium)'],
        ];
        $gpu = $g[array_rand($g)];
        return [
            'renderer'               => $gpu['renderer'],
            'vendor'                 => $gpu['vendor'],
            'version'                => $gpu['version'],
            'shadingLanguageVersion' => 'WebGL GLSL ES 3.00 (OpenGL ES GLSL ES 3.0 Chromium)',
            'extensions'             => $this->get_extGL(false),
        ];
    }

    protected function wGL_mobiles(): array {
        $g = [
            ['renderer'=>'ANGLE (Qualcomm, Adreno (TM) 640, OpenGL ES 3.2)',
             'vendor'=>'Google Inc. (Qualcomm)','version'=>'WebGL 2.0 (OpenGL ES 3.0 Chromium)'],
            ['renderer'=>'Apple A15 GPU','vendor'=>'Apple Inc.','version'=>'WebGL 2.0'],
        ];
        $gpu = $g[array_rand($g)];
        return [
            'renderer'               => $gpu['renderer'],
            'vendor'                 => $gpu['vendor'],
            'version'                => $gpu['version'],
            'shadingLanguageVersion' => stripos($gpu['vendor'], 'Apple') !== false
                ? 'WebGL GLSL ES 3.00'
                : 'WebGL GLSL ES 3.00 (OpenGL ES GLSL ES 3.0 Chromium)',
            'extensions'             => $this->get_extGL(true),
        ];
    }

    protected function get_extGL($isMobile): array {
        $ext = [
            'EXT_texture_filter_anisotropic','WEBGL_compressed_texture_s3tc',
            'WEBGL_compressed_texture_astc','WEBGL_compressed_texture_etc1',
            'WEBGL_debug_renderer_info','WEBGL_debug_shaders',
            'WEBGL_depth_texture','WEBGL_draw_buffers',
            'WEBGL_lose_context','WEBGL_multi_draw',
        ];
        if (!$isMobile) {
            $ext = array_merge($ext, [
                'ANGLE_instanced_arrays','OES_element_index_uint',
                'OES_fbo_render_mipmap','OES_standard_derivatives',
                'OES_texture_float','OES_texture_float_linear',
                'OES_texture_half_float','OES_texture_half_float_linear',
                'OES_vertex_array_object','EXT_float_blend',
            ]);
        }
        return $ext;
    }

    protected function get_Fonts($ua): array {
        if (stripos($ua, 'Android') !== false) {
            return [
                'Arial','Tahoma','Verdana','Courier New',
                'Georgia','Times New Roman','Comic Sans MS','Impact',
            ];
        }
        if (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) {
            return [
                'Arial','Tahoma','Verdana','Helvetica Neue',
                'Courier New','Georgia','Times New Roman',
                'San Francisco','Menlo','Apple Color Emoji',
                'Apple Symbols','Arial Black','Avenir','Helvetica',
                'Impact','Lucida Grande','Symbol','Trebuchet MS',
            ];
        }
        if (stripos($ua, 'CrOS') !== false) {
            return [
                'Arial','Tahoma','Verdana','Liberation Sans',
                'DejaVu Sans','Courier New','Georgia',
                'Times New Roman','Noto Sans','Roboto','Impact',
            ];
        }
        if (stripos($ua, 'Windows') !== false) {
            return [
                'Arial','Calibri','Cambria','Segoe UI','Tahoma','Verdana',
                'Consolas','Courier New','Georgia','Times New Roman',
                'Arial Black','Candara','Comic Sans MS','Constantia',
                'Corbel','Impact','Lucida Console','Lucida Sans',
                'Lucida Sans Unicode','Microsoft Sans Serif',
                'Palatino Linotype','Symbol','Trebuchet MS',
                'Nirmala UI','Mangal',
            ];
        }
        if (stripos($ua, 'Mac') !== false) {
            return [
                'Arial','Tahoma','Verdana','Helvetica Neue',
                'San Francisco','Menlo',
                'Courier New','Georgia','Times New Roman',
                'Apple Color Emoji','Apple Symbols','Arial Black',
                'Avenir','Comic Sans MS','Helvetica','Impact',
                'Lucida Grande','Symbol','Trebuchet MS',
            ];
        }
        if (stripos($ua, 'Linux') !== false) {
            return [
                'Arial','Tahoma','Verdana','Ubuntu','DejaVu Sans',
                'Courier New','Georgia','Times New Roman',
                'DejaVu Serif','Droid Sans','Droid Sans Mono','Impact',
            ];
        }
        return ['Arial','Tahoma','Verdana','Courier New','Georgia','Times New Roman','Comic Sans MS','Impact'];
    }

    protected function rand_pltform($ua) {
        if (stripos($ua, 'Android') !== false) return $this->_isWebView($ua) ? 'Linux armv81' : 'Linux armv8l';
        if (stripos($ua, 'CrOS')    !== false) return 'Linux x86_64';
        if (stripos($ua, 'iPhone')  !== false) return 'iPhone';
        if (stripos($ua, 'iPad')    !== false) return 'iPad';
        if (stripos($ua, 'Windows') !== false) return 'Win32';
        if (stripos($ua, 'Mac')     !== false) return 'MacIntel';
        if (stripos($ua, 'Linux')   !== false) return 'Linux x86_64';
        return 'Win32';
    }

    protected function ua_ch_platform($ua) {
        if (stripos($ua, 'Android') !== false) return 'Android';
        if (stripos($ua, 'CrOS')    !== false) return 'Chrome OS';
        if (stripos($ua, 'iPhone')  !== false) return 'iOS';
        if (stripos($ua, 'iPad')    !== false) return 'iOS';
        if (stripos($ua, 'Windows') !== false) return 'Windows';
        if (stripos($ua, 'Mac')     !== false) return 'macOS';
        if (stripos($ua, 'Linux')   !== false) return 'Linux';
        return 'Windows';
    }

    protected function rand_vendor($ua) {
        if (stripos($ua, 'Chrome')  !== false) return 'Google Inc.';
        if (stripos($ua, 'Firefox') !== false) return '';
        if (stripos($ua, 'Safari')  !== false) return 'Apple Computer, Inc.';
        return 'Google Inc.';
    }

    protected function rand_appver($ua) {
        if (stripos($ua, 'Android') !== false)      $p = 'Linux; Android 10; K';
        elseif (stripos($ua, 'iPhone')  !== false)  $p = 'iPhone; CPU iPhone OS 17_0 like Mac OS X';
        elseif (stripos($ua, 'iPad')    !== false)  $p = 'iPad; CPU OS 17_0 like Mac OS X';
        elseif (stripos($ua, 'Windows') !== false)  $p = 'Windows NT 10.0; Win64; x64';
        elseif (stripos($ua, 'Mac')     !== false)  $p = 'Macintosh; Intel Mac OS X 10_15_7';
        elseif (stripos($ua, 'Linux')   !== false)  $p = 'X11; Linux x86_64';
        else                                        $p = 'Windows NT 10.0; Win64; x64';

        if (preg_match('/(Chrome|Firefox|Version)\/(\d+[\d.]*)/', $ua, $m)) {
            $browser = $m[1] === 'Version' ? 'Safari' : $m[1];
            return "5.0 ($p) AppleWebKit/537.36 (KHTML, like Gecko) {$browser}/{$m[2]}";
        }
        return "5.0 ($p) AppleWebKit/537.36 (KHTML, like Gecko)";
    }

    protected function rand_grphic() {
        $e = ['rect','circle','text','arc','bezier'];
        $d = '';
        for ($i = 0; $i < rand(3, 8); $i++) $d .= $e[array_rand($e)] . rand(1, 100) . ',';
        return substr($d, 0, -1);
    }

    protected function gen_Fonts($ua) {
        $key = 'fonts|' . $ua;
        if (!isset(self::$_cache[$key])) {
            self::$_cache[$key] = md5(implode('|', $this->get_Fonts($ua)));
        }
        return self::$_cache[$key];
    }

    protected function gen_canvas() {
        $ua  = $this->navigatorFingerprint['userAgent'] ?? '';
        $key = 'canvas|' . $ua;
        if (!isset(self::$_cache[$key])) {
            self::$_cache[$key] = md5(
                'canvas|' . $ua
                . '|' . ($this->screenFingerprint['width']  ?? 1920)
                . '|' . ($this->screenFingerprint['height'] ?? 1080)
            );
        }
        return self::$_cache[$key];
    }

    protected function gen_Audio(): string {
        $ua  = $this->navigatorFingerprint['userAgent'] ?? '';
        $key = 'audio|' . $ua;
        if (!isset(self::$_cache[$key])) {
            self::$_cache[$key] = md5('audio|' . $ua . '|' . ($this->screenFingerprint['width'] ?? 1920));
        }
        return self::$_cache[$key];
    }

    protected function gen_Mouse(): array {
        $p = [];
        $x = rand(100, 500);
        $y = rand(100, 300);
        $t = 0;
        $steps = rand(20, 50);
        for ($i = 0; $i < $steps; $i++) {
            $x += rand(-10, 10);
            $y += rand(-5, 5);
            $x = max(0, min(1920, $x));
            $y = max(0, min(1080, $y));
            $t += rand(10, 30);                    // FIX: selalu naik
            $p[] = ['x' => $x, 'y' => $y, 't' => $t];
        }
        return $p;
    }

    protected function gen_Type(): array {
        return [
            'speed'              => rand(100, 300),
            'variation'          => rand(10, 50),
            'backspaceFrequency' => rand(0, 5) / 100,
        ];
    }

    protected function gen_Scroll(): array {
        return ['smoothness' => rand(1, 5), 'speed' => rand(10, 50), 'randomness' => rand(1, 3)];
    }

    protected function gen_Click(): array {
        return [
            'doubleClickSpeed' => rand(200, 500),
            'clickVariation'   => rand(10, 50),
            'dragDuration'     => rand(100, 300),
        ];
    }

    protected function gen_Kstroke(): array {
        return ['min' => rand(30, 80), 'max' => rand(150, 300), 'average' => rand(80, 150)];
    }

    protected function gen_Browser($ua): array {
        if (preg_match('/Chrome\/(\d+)/', $ua, $m)) {
            $v = (int)$m[1];
            $grease = ['24','99','8','1'][array_rand(['24','99','8','1'])];

            if ($this->_isWebView($ua)) {
                return [
                    ['brand' => 'Chromium',      'version' => (string)$v],
                    ['brand' => 'Not/A)Brand',   'version' => $grease],
                ];
            }
            return [
                ['brand' => 'Chromium',      'version' => (string)$v],
                ['brand' => 'Google Chrome', 'version' => (string)$v],
                ['brand' => 'Not=A?Brand',   'version' => $grease],
            ];
        }
        if (preg_match('/Firefox\/(\d+)/', $ua, $m)) {
            return [['brand' => 'Mozilla Firefox', 'version' => (string)$m[1]]];
        }
        if (preg_match('/Version\/(\d+\.\d+)/', $ua, $m)) {
            return [['brand' => 'Apple Safari', 'version' => $m[1]]];
        }
        return [];
    }

    protected function gen_fphash() {
        return hash('sha256', json_encode($this->browserFingerprint));
    }

    protected function gen_fpdata() {
        return base64_encode(json_encode([
            'timestamp' => microtime(true),
            'version'   => '3.0',
            'fp'        => $this->browserFingerprint,
        ]));
    }

    protected function get_PrivateIP(): string {
        $ua = $this->navigatorFingerprint['userAgent'] ?? '';
        if (stripos($ua, 'Android') !== false) {
            return '10.' . rand(0, 255) . '.' . rand(0, 255) . '.' . rand(1, 254);
        }
        return '192.168.' . rand(0, 10) . '.' . rand(1, 254);
    }

    public function getFingerprint() {
        return $this->browserFingerprint; 
    }
    public function getHeaders() {
        return $this->headersCF;
    }
    public function get(string $sect, ?string $key = null, $def = null) {
        $s = $this->browserFingerprint[$sect] ?? null;
        if ($s === null) return $def;
        return $key === null ? $s : ($s[$key] ?? $def);
    }
}