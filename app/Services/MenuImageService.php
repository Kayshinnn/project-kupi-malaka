<?php

namespace App\Services;

class MenuImageService
{
    /**
     * Mengembalikan URL foto menu yang relevan berdasarkan nama menu atau kategori.
     */
    public static function getImage(string $name, string $categoryId = ''): string
    {
        $n = strtolower(trim($name));

        // 1. Nasi Goreng
        if (str_contains($n, 'nasi goreng')) {
            if (str_contains($n, 'kari')) {
                if (str_contains($n, 'merah')) {
                    return '/images/menus/nasi-goreng-kari-ayam-merah-malaysia.jpg';
                }
                return '/images/menus/nasi-goreng-kari-ayam-bawang.jpg';
            }
            if (str_contains($n, 'merah')) {
                return '/images/menus/nasi-goreng-ayam-merah-malaysia.jpg';
            }
            return '/images/menus/nasi-goreng-ayam-bawang.jpg';
        }

        // 2. Mi / Mihun / Kwetiau / Sagu
        if (str_contains($n, 'kwetiau')) {
            if (str_contains($n, 'udang')) {
                return 'https://images.unsplash.com/photo-1555126634-323283e090fa?auto=format&fit=crop&w=600&q=80';
            }
            return 'https://images.unsplash.com/photo-1585032226651-759b368d7246?auto=format&fit=crop&w=600&q=80';
        }
        if (str_contains($n, 'mihun') || str_contains($n, 'mi kuning') || str_contains($n, 'mi sagu')) {
            return 'https://images.unsplash.com/photo-1612929633738-8fe44f7ec841?auto=format&fit=crop&w=600&q=80';
        }

        // 3. Lauk & Nasi Ayam / Katsu
        if (str_contains($n, 'curry katsu')) {
            return 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?auto=format&fit=crop&w=600&q=80';
        }
        if (str_contains($n, 'ayam katsu')) {
            return 'https://images.unsplash.com/photo-1569058242253-92a9c755a0ec?auto=format&fit=crop&w=600&q=80';
        }
        if (str_contains($n, 'nasi ayam')) {
            if (str_contains($n, 'sambal matah')) {
                return '/images/menus/nasi-ayam-sambal-matah.jpg';
            }
            if (str_contains($n, 'sambalado')) {
                return '/images/menus/nasi-ayam-sambalado.jpg';
            }
            if (str_contains($n, 'merah')) {
                return '/images/menus/nasi-ayam-merah-malaysia.jpg';
            }
            return 'https://images.unsplash.com/photo-1598103442097-8b74394b95c6?auto=format&fit=crop&w=600&q=80';
        }

        // 4. Coffee
        if (str_contains($n, 'black coffee')) {
            return '/images/menus/black-coffee.jpg';
        }
        if (str_contains($n, 'kopi susu')) {
            return '/images/menus/kopi-susu-malaka.jpg';
        }
        if (str_contains($n, 'kopi aren')) {
            return 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=600&q=80';
        }
        if (str_contains($n, 'cappuccino')) {
            return 'https://images.unsplash.com/photo-1572442388796-11668a67e53d?auto=format&fit=crop&w=600&q=80';
        }
        if (str_contains($n, 'coffee latte')) {
            return '/images/menus/coffee-latte.jpg';
        }
        if (str_contains($n, 'pistachio')) {
            return '/images/menus/pistachio-latte.jpg';
        }
        if (str_contains($n, 'vanilla')) {
            return '/images/menus/vanilla-latte.jpg';
        }
        if (str_contains($n, 'butterscotch')) {
            return '/images/menus/butterscotch-latte.jpg';
        }
        if (str_contains($n, 'caramel macchiato')) {
            return '/images/menus/caramel-macchiato.jpg';
        }
        if (str_contains($n, 'caramel latte')) {
            return '/images/menus/caramel-latte.jpg';
        }
        if ((str_contains($n, 'latte') && !str_contains($n, 'platter')) || str_contains($n, 'caramel')) {
            return 'https://images.unsplash.com/photo-1534778101976-62847782c213?auto=format&fit=crop&w=600&q=80';
        }

        // 5. Non-Coffee
        if (str_contains($n, 'matcha')) {
            return '/images/menus/matcha.jpg';
        }
        if (str_contains($n, 'red velvet')) {
            return '/images/menus/red-velvet.jxl';
        }
        if (str_contains($n, 'milo')) {
            return '/images/menus/milo-es.jpg';
        }
        if (str_contains($n, 'coklat')) {
            return 'https://images.unsplash.com/photo-1542990253-0d0f5be5f0ed?auto=format&fit=crop&w=600&q=80';
        }

        // 6. Teh & Segar
        if (str_contains($n, 'leci tea') || str_contains($n, 'leci')) {
            return '/images/menus/leci-tea.jpg';
        }
        if (str_contains($n, 'lemon tea') || str_contains($n, 'lemon')) {
            return '/images/menus/lemon-tea.jpg';
        }
        if (str_contains($n, 'thai tea')) {
            return '/images/menus/thai-tea.jpg';
        }
        if (str_contains($n, 'teh')) {
            return 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=600&q=80';
        }
        if (str_contains($n, 'jeruk')) {
            return '/images/menus/jeruk-peras.jpg';
        }

        // 7. Cemilan / Snack
        if (str_contains($n, 'kentang goreng')) {
            return '/images/menus/kentang-goreng.jpg';
        }
        if (str_contains($n, 'mix platter')) {
            return '/images/menus/mix-platter.jpg';
        }
        if (str_contains($n, 'salad')) {
            return '/images/menus/salad-sayur.jpg';
        }
        if (str_contains($n, 'cordon blue') || str_contains($n, 'cordon bleu')) {
            return '/images/menus/chicken-cordon-blue.jpg';
        }
        if (str_contains($n, 'enoki')) {
            return '/images/menus/enoki-krispi.jpg';
        }

        // Fallback berdasarkan kategori
        if (in_array($categoryId, ['kopi'])) {
            return 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=600&q=80';
        }
        if (in_array($categoryId, ['nonkopi', 'teh'])) {
            return 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=600&q=80';
        }
        if ($categoryId === 'cemilan') {
            return 'https://images.unsplash.com/photo-1576107232684-1279f390859f?auto=format&fit=crop&w=600&q=80';
        }

        return 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=600&q=80';
    }
}
