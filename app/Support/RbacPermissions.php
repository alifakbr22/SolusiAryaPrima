<?php

namespace App\Support;

final class RbacPermissions
{
    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN_KONTEN = 'admin_konten';
    public const ROLE_EDITOR = 'editor';

    /**
     * Daftar label role bawaan untuk antarmuka admin.
     *
     * @return array<string, string>
     */
    public static function roleLabels(): array
    {
        return [
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_ADMIN_KONTEN => 'Admin Konten',
            self::ROLE_EDITOR => 'Editor',
        ];
    }

    /**
     * Role sistem yang tidak boleh dihapus.
     *
     * @return list<string>
     */
    public static function protectedRoles(): array
    {
        return [
            self::ROLE_SUPER_ADMIN,
        ];
    }

    /**
     * Seluruh permission dikelompokkan berdasarkan modul.
     *
     * @return array<string, array{label: string, permissions: array<string, string>}>
     */
    public static function grouped(): array
    {
        return [
            'panel' => [
                'label' => 'Panel & Dashboard',
                'permissions' => [
                    'access_admin_panel' => 'Mengakses Admin Panel',
                    'view_dashboard' => 'Melihat Dashboard',
                ],
            ],
            'users' => [
                'label' => 'Manajemen Pengguna',
                'permissions' => [
                    'view_users' => 'Melihat Pengguna',
                    'create_users' => 'Menambah Pengguna',
                    'edit_users' => 'Mengubah Pengguna',
                    'delete_users' => 'Menghapus Pengguna',
                ],
            ],
            'roles' => [
                'label' => 'Manajemen Role',
                'permissions' => [
                    'view_roles' => 'Melihat Role',
                    'create_roles' => 'Menambah Role',
                    'edit_roles' => 'Mengubah Role',
                    'delete_roles' => 'Menghapus Role',
                ],
            ],
            'permissions' => [
                'label' => 'Manajemen Permission',
                'permissions' => [
                    'view_permissions' => 'Melihat Permission',
                    'manage_permissions' => 'Mengatur Permission Role',
                ],
            ],
            'activity_logs' => [
                'label' => 'Activity Log',
                'permissions' => [
                    'view_activity_logs' => 'Melihat Activity Log',
                ],
            ],
            'settings' => [
                'label' => 'Profil Perusahaan (Settings)',
                'permissions' => [
                    'view_settings' => 'Melihat Profil Perusahaan',
                    'edit_settings' => 'Mengubah Profil Perusahaan',
                    'manage_hero_banner' => 'Mengubah Banner Hero',
                ],
            ],
            'menus' => [
                'label' => 'Menu Navigasi',
                'permissions' => [
                    'view_menus' => 'Melihat Menu',
                    'create_menus' => 'Menambah Menu',
                    'edit_menus' => 'Mengubah Menu',
                    'delete_menus' => 'Menghapus Menu',
                ],
            ],
            'services' => [
                'label' => 'Layanan & Produk',
                'permissions' => [
                    'view_services' => 'Melihat Layanan',
                    'create_services' => 'Menambah Layanan',
                    'edit_services' => 'Mengubah Layanan',
                    'delete_services' => 'Menghapus Layanan',
                ],
            ],
            'portfolios' => [
                'label' => 'Portofolio',
                'permissions' => [
                    'view_portfolios' => 'Melihat Portofolio',
                    'create_portfolios' => 'Menambah Portofolio',
                    'edit_portfolios' => 'Mengubah Portofolio',
                    'delete_portfolios' => 'Menghapus Portofolio',
                ],
            ],
            'branches' => [
                'label' => 'Cabang Perusahaan',
                'permissions' => [
                    'view_branches' => 'Melihat Cabang',
                    'create_branches' => 'Menambah Cabang',
                    'edit_branches' => 'Mengubah Cabang',
                    'delete_branches' => 'Menghapus Cabang',
                ],
            ],
            'news' => [
                'label' => 'Berita & Artikel',
                'permissions' => [
                    'view_news' => 'Melihat Berita',
                    'create_news' => 'Menambah Berita',
                    'edit_news' => 'Mengubah Berita',
                    'delete_news' => 'Menghapus Berita',
                ],
            ],
            'sliders' => [
                'label' => 'Slider',
                'permissions' => [
                    'view_sliders' => 'Melihat Slider',
                    'create_sliders' => 'Menambah Slider',
                    'edit_sliders' => 'Mengubah Slider',
                    'delete_sliders' => 'Menghapus Slider',
                ],
            ],
            'stats' => [
                'label' => 'Statistik',
                'permissions' => [
                    'view_stats' => 'Melihat Statistik',
                    'create_stats' => 'Menambah Statistik',
                    'edit_stats' => 'Mengubah Statistik',
                    'delete_stats' => 'Menghapus Statistik',
                ],
            ],
            'testimonials' => [
                'label' => 'Testimoni',
                'permissions' => [
                    'view_testimonials' => 'Melihat Testimoni',
                    'create_testimonials' => 'Menambah Testimoni',
                    'edit_testimonials' => 'Mengubah Testimoni',
                    'delete_testimonials' => 'Menghapus Testimoni',
                ],
            ],
            'messages' => [
                'label' => 'Pesan Masuk',
                'permissions' => [
                    'view_messages' => 'Melihat Pesan Masuk',
                    'create_messages' => 'Menambah Pesan Masuk',
                    'edit_messages' => 'Mengubah Pesan Masuk',
                    'delete_messages' => 'Menghapus Pesan Masuk',
                ],
            ],
        ];
    }

    /**
     * Daftar datar seluruh nama permission.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        $names = [];
        foreach (self::grouped() as $group) {
            foreach (array_keys($group['permissions']) as $name) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * Mapping label untuk setiap nama permission.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::grouped() as $group) {
            foreach ($group['permissions'] as $name => $label) {
                $labels[$name] = $label;
            }
        }

        return $labels;
    }

    /**
     * Cari grup modul berdasarkan nama permission.
     */
    public static function groupFor(string $permissionName): string
    {
        foreach (self::grouped() as $group) {
            if (array_key_exists($permissionName, $group['permissions'])) {
                return $group['label'];
            }
        }

        return 'Lainnya';
    }

    /**
     * Daftar permission bawaan per role.
     *
     * @return array<string, list<string>>
     */
    public static function defaultRolePermissions(): array
    {
        return [
            self::ROLE_SUPER_ADMIN => self::all(),
            self::ROLE_ADMIN_KONTEN => [
                'access_admin_panel',
                'view_dashboard',
                'view_settings',
                'edit_settings',
                'manage_hero_banner',
                'view_services', 'create_services', 'edit_services', 'delete_services',
                'view_portfolios', 'create_portfolios', 'edit_portfolios', 'delete_portfolios',
                'view_branches', 'create_branches', 'edit_branches', 'delete_branches',
                'view_news', 'create_news', 'edit_news', 'delete_news',
                'view_sliders', 'create_sliders', 'edit_sliders', 'delete_sliders',
                'view_stats', 'create_stats', 'edit_stats', 'delete_stats',
                'view_testimonials', 'create_testimonials', 'edit_testimonials', 'delete_testimonials',
                'view_messages',
            ],
            self::ROLE_EDITOR => [
                'access_admin_panel',
                'view_dashboard',
                'view_services',
                'view_portfolios',
                'view_branches',
                'view_sliders',
                'view_stats',
                'view_testimonials',
                'view_news',
                'create_news',
                'edit_news',
            ],
        ];
    }

    /**
     * Format opsi permission (name => label) untuk satu modul.
     *
     * @return array<string, string>
     */
    public static function optionsForGroup(string $groupKey): array
    {
        return self::grouped()[$groupKey]['permissions'] ?? [];
    }
}
