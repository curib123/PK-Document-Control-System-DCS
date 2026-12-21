<?php
defined('BASEPATH') OR exit('No direct script access allowed');

final class Theme_service
{
    public const DEFAULT_BRAND = '#C9224D';
    public const DEFAULT_PALETTE = [
        950=>'#400014', 900=>'#590018', 800=>'#850025', 700=>'#99062F', 600=>'#B20D3A',
        500=>'#C9224D', 400=>'#DC3E62', 300=>'#E96F88', 200=>'#F1A6B6',
        150=>'#F7C6D0', 100=>'#FCE2E8', 50=>'#FFF0F3'
    ];
    private $db;

    public function __construct()
    {
        $this->db = get_instance()->db;
    }

    public function current(): array
    {
        $row = $this->db->get_where('settings', ['setting_key'=>'appearance'])->row_array();
        if (!$row) throw new RuntimeException('Theme settings are unavailable.');
        $value = json_decode($row['value'], TRUE, 16, JSON_THROW_ON_ERROR);
        $custom = ($value['color_theme'] ?? 'default') === 'custom';
        $color = strtoupper((string) ($value['brand_color'] ?? self::DEFAULT_BRAND));
        if (!preg_match('/^#[A-F0-9]{6}$/D', $color)) $color = self::DEFAULT_BRAND;
        return [
            'version'=>(int) $row['version'],
            'color_theme'=>$custom ? 'custom' : 'default',
            'brand_color'=>$custom ? $color : self::DEFAULT_BRAND
        ];
    }

    private static function mix(string $hex, int $target, float $ratio): string
    {
        $channels = array_map('hexdec', str_split(substr($hex, 1), 2));
        $mixed = array_map(static fn($channel) => (int) round($channel * (1 - $ratio) + $target * $ratio), $channels);
        return sprintf('#%02X%02X%02X', ...$mixed);
    }

    public static function palette(string $color): array
    {
        if (!preg_match('/^#[A-Fa-f0-9]{6}$/D', $color)) $color = self::DEFAULT_BRAND;
        $shades = [
            950=>['dark', .76], 900=>['dark', .60], 800=>['dark', .42], 700=>['dark', .24],
            600=>['dark', .12], 500=>['base', 0], 400=>['light', .20], 300=>['light', .40],
            200=>['light', .62], 150=>['light', .75], 100=>['light', .87], 50=>['light', .95]
        ];
        $palette = [];
        foreach ($shades as $shade=>$mix) {
            $palette[$shade] = $mix[0] === 'dark' ? self::mix($color, 0, $mix[1])
                : ($mix[0] === 'light' ? self::mix($color, 255, $mix[1]) : strtoupper($color));
        }
        return $palette;
    }

    public static function css_variables(array $theme): string
    {
        if (($theme['color_theme'] ?? 'default') !== 'custom') return '';
        $color = strtoupper((string) ($theme['brand_color'] ?? self::DEFAULT_BRAND));
        if (!preg_match('/^#[A-F0-9]{6}$/D', $color)) return '';
        $palette = self::palette($color);
        $variables = [];
        foreach ($palette as $shade=>$value) $variables[] = '--ui-brand-' . $shade . ':' . $value;
        $rgb = array_map('hexdec', str_split(substr($color, 1), 2));
        $dark = self::relative_luminance($rgb) > .179;
        $variables[] = '--ui-document-header-bg:var(--ui-brand-700)';
        $variables[] = '--bs-primary-rgb:' . implode(',', $rgb);
        $variables[] = '--bs-danger-rgb:' . implode(',', array_map('hexdec', str_split(substr($palette[700], 1), 2)));
        $variables[] = '--ui-on-accent:' . ($dark ? '#241B22' : '#FFFFFF');
        $variables[] = '--ui-login-brand-text:' . $palette[200];
        $variables[] = '--ui-login-brand-muted:' . $palette[100];
        return implode(';', $variables);
    }

    private static function relative_luminance(array $rgb): float
    {
        $linear = array_map(static function ($channel) {
            $value = $channel / 255;
            return $value <= .04045 ? $value / 12.92 : (($value + .055) / 1.055) ** 2.4;
        }, $rgb);
        return .2126 * $linear[0] + .7152 * $linear[1] + .0722 * $linear[2];
    }

    public function save(array $post): array
    {
        $reset = ($post['reset_color_theme'] ?? '') === '1';
        $color = strtoupper(trim((string) ($post['brand_color'] ?? '')));
        if (!$reset && !preg_match('/^#[A-F0-9]{6}$/D', $color))
            throw new DomainException('Choose a valid six-digit color.');
        if (!$this->db->trans_begin()) throw new RuntimeException('Could not start the theme update.');
        try {
            $row = $this->db->query('SELECT value, version FROM settings WHERE setting_key=? FOR UPDATE', ['appearance'])->row_array();
            if (!$row || (string) $row['version'] !== ($post['version'] ?? NULL))
                throw new DomainException('The theme settings changed. Refresh and review the latest values.');
            $before = json_decode($row['value'], TRUE, 16, JSON_THROW_ON_ERROR);
            $after = $before;
            if ($reset) {
                $after['color_theme'] = 'default';
                unset($after['brand_color']);
            } else {
                $after['color_theme'] = 'custom';
                $after['brand_color'] = $color;
            }
            $this->db->where('setting_key', 'appearance')->update('settings', [
                'value'=>json_encode((object) $after, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'version'=>(int) $row['version'] + 1
            ]);
            if (!$this->db->trans_status() || !$this->db->trans_commit())
                throw new RuntimeException('Could not save the theme settings.');
            return ['before'=>['appearance'=>array_intersect_key($before, ['color_theme'=>TRUE, 'brand_color'=>TRUE])],
                'after'=>['appearance'=>array_intersect_key($after, ['color_theme'=>TRUE, 'brand_color'=>TRUE])]];
        } catch (Throwable $error) {
            $this->db->trans_rollback();
            throw $error;
        }
    }
}
