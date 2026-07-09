<?php

namespace App\Support;

final class MiniBudgetTheme
{
    public const DEFAULT = 'recovery_arcade';

    /**
     * @return array<string, array{
     *     label: string,
     *     appearance: 'dark'|'light',
     *     web: array<string, string>,
     *     native: array{
     *         top_bar_background: string,
     *         top_bar_text: string,
     *         top_bar_elevation: int,
     *         bottom_nav_dark: bool,
     *         bottom_nav_active: string,
     *         status_bar_style: 'light'|'dark'
     *     }
     * }>
     */
    public static function all(): array
    {
        return [
            'recovery_arcade' => [
                'label' => 'Recovery arcade',
                'appearance' => 'dark',
                'web' => [
                    'accent' => '#ffffff',
                    'accent_content' => '#ffffff',
                    'accent_foreground' => '#262626',
                    'bg' => '#111827',
                    'surface_deep' => '#1f2937',
                    'surface_card' => '#273449',
                    'surface_elevated' => '#334155',
                    'primary' => '#38bdf8',
                    'primary_soft' => '#7dd3fc',
                    'accent_color' => '#fbbf24',
                    'success' => '#34d399',
                    'warning' => '#f59e0b',
                    'danger' => '#f87171',
                    'text' => '#f9fafb',
                    'text_muted' => '#cbd5e1',
                    'text_subtle' => '#94a3b8',
                    'border' => '#334155',
                ],
                'native' => [
                    'top_bar_background' => '#1f2937',
                    'top_bar_text' => '#f9fafb',
                    'top_bar_elevation' => 0,
                    'bottom_nav_dark' => true,
                    'bottom_nav_active' => '#38bdf8',
                    'status_bar_style' => 'light',
                ],
            ],
            'soft_recovery' => [
                'label' => 'Soft recovery',
                'appearance' => 'light',
                'web' => [
                    'accent' => '#c2410c',
                    'accent_content' => '#9a3412',
                    'accent_foreground' => '#ffffff',
                    'bg' => '#fff7ed',
                    'surface_deep' => '#ffead5',
                    'surface_card' => '#fffbf7',
                    'surface_elevated' => '#fde6cf',
                    'primary' => '#c2410c',
                    'primary_soft' => '#fb923c',
                    'accent_color' => '#0f766e',
                    'success' => '#15803d',
                    'warning' => '#b45309',
                    'danger' => '#b91c1c',
                    'text' => '#3b1d12',
                    'text_muted' => '#7c4a2a',
                    'text_subtle' => '#9a6541',
                    'border' => '#f3c8a2',
                ],
                'native' => [
                    'top_bar_background' => '#ffead5',
                    'top_bar_text' => '#3b1d12',
                    'top_bar_elevation' => 0,
                    'bottom_nav_dark' => false,
                    'bottom_nav_active' => '#c2410c',
                    'status_bar_style' => 'dark',
                ],
            ],
        ];
    }

    /**
     * @return array{
     *     label: string,
     *     appearance: 'dark'|'light',
     *     web: array<string, string>,
     *     native: array{
     *         top_bar_background: string,
     *         top_bar_text: string,
     *         top_bar_elevation: int,
     *         bottom_nav_dark: bool,
     *         bottom_nav_active: string,
     *         status_bar_style: 'light'|'dark'
     *     }
     * }
     */
    public static function resolve(?string $key): array
    {
        return self::all()[$key] ?? self::all()[self::DEFAULT];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::all())
            ->mapWithKeys(fn (array $theme, string $key): array => [$key => $theme['label']])
            ->all();
    }

    /**
     * @param  array<string, string>  $webTheme
     */
    public static function style(array $webTheme): string
    {
        return collect($webTheme)
            ->map(fn (string $value, string $name): string => sprintf(
                '--mb-%s: %s',
                str_replace('_', '-', $name),
                $value,
            ))
            ->implode('; ');
    }
}
