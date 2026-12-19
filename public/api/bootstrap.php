<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');

$basePath = dirname(__DIR__) . '/data/bootstrap.json';
$base = file_exists($basePath) ? json_decode(file_get_contents($basePath), true) : [];
if (!is_array($base)) {
    $base = [];
}

$endpoint = 'https://app.sigiriheavenvilla.com/api/v1/properties/sigiriyas-heaven-villa/bootstrap';
$ch = curl_init($endpoint);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 3,
    CURLOPT_CONNECTTIMEOUT => 2,
    CURLOPT_HTTPHEADER => ['Accept: application/json'],
]);
$raw = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($raw !== false && $code >= 200 && $code < 300) {
    $live = json_decode($raw, true);
    if (is_array($live)) {
        if (!empty($live['property'])) {
            $base['property'] = array_merge($base['property'] ?? [], $live['property']);
        }
        if (!empty($live['page_images'])) {
            $base['page_images'] = $live['page_images'];
        }
        if (!empty($live['gallery']) && is_array($live['gallery'])) {
            $base['gallery'] = array_merge($live['gallery'], $base['gallery'] ?? []);
        }
        if (!empty($live['villas'])) {
            $liveBySlug = [];
            foreach ($live['villas'] as $lv) {
                $liveBySlug[$lv['slug']] = $lv;
            }
            if (!empty($base['villas'])) {
                foreach ($base['villas'] as &$bv) {
                    $slug = $bv['slug'] ?? '';
                    if (isset($liveBySlug[$slug])) {
                        $lv = $liveBySlug[$slug];
                        $bv['nightly_rate'] = $lv['nightly_rate'] ?? ($bv['nightly_rate'] ?? 0);
                        $bv['original_rate'] = $lv['original_rate'] ?? null;
                        $bv['nightly_rate_lkr'] = $lv['nightly_rate_lkr'] ?? null;
                        $bv['original_rate_lkr'] = $lv['original_rate_lkr'] ?? null;
                        $bv['discount_percent'] = $lv['discount_percent'] ?? null;
                        $bv['discount_label'] = $lv['discount_label'] ?? null;
                        if (!empty($lv['image_url'])) {
                            $bv['hero_image'] = $lv['image_url'];
                        }
                    }
                }
                unset($bv);
            } else {
                $base['villas'] = $live['villas'];
            }
        }
    }
}

echo json_encode($base, JSON_UNESCAPED_SLASHES);
