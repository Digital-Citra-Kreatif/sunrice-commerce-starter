<?php

declare(strict_types=1);

return [
    'structure' => [
        'sunrice' => 1,
        'blueprints' => [
            ['handle' => 'sela_editorial', 'title' => 'Halaman Sela', 'fields' => [
                ['handle' => 'intro', 'type' => 'textarea', 'label' => 'Pembuka'],
                ['handle' => 'image', 'type' => 'media', 'label' => 'Foto', 'config' => ['types' => ['image']]],
                ['handle' => 'body', 'type' => 'rich_text', 'label' => 'Isi'],
            ]],
            ['handle' => 'sela_color', 'title' => 'Warna Sela', 'fields' => [
                ['handle' => 'swatch', 'type' => 'text', 'label' => 'Kode warna'],
            ]],
        ],
        'collections' => [
            ['handle' => 'sela_pages', 'title' => 'Sela Rajut', 'blueprint' => 'sela_editorial', 'route' => '/{slug}'],
        ],
        'taxonomies' => [
            ['handle' => 'sela_colors', 'title' => 'Warna', 'blueprint' => 'sela_color'],
            ['handle' => 'sela_sizes', 'title' => 'Ukuran'],
        ],
    ],
    'images' => [
        'hero' => 'Dua pria mengenakan rajut warna gandum dan kopi di studio bercahaya alami.',
        'crew-oat' => 'Rajut leher bulat Sela warna Gandum.',
        'crew-coffee' => 'Rajut leher bulat Sela warna Kopi.',
        'polo-coffee' => 'Polo rajut Sela warna Kopi.',
        'polo-bone' => 'Polo rajut Sela warna Kapur.',
        'cardigan-moss' => 'Kardigan rajut Sela warna Lumut.',
        'cardigan-bone' => 'Kardigan rajut Sela warna Kapur.',
        'worktable' => 'Benang dan detail rajut katun di atas meja kerja kayu.',
        'studio' => 'Rak kayu dan rajut bernuansa bumi di studio Sela.',
    ],
    'categories' => ['sweater' => 'Sweater', 'polo' => 'Polo', 'kardigan' => 'Kardigan'],
    'colors' => [
        'gandum' => ['Gandum', '#bcab92'],
        'kopi' => ['Kopi', '#3c3330'],
        'kapur' => ['Kapur', '#e5dfd1'],
        'lumut' => ['Lumut', '#4f5947'],
    ],
    'products' => [
        'sweater-teduh' => [
            'title' => 'Sweater Teduh', 'category' => 'sweater', 'price' => 389000, 'weight' => 360,
            'colors' => ['gandum' => 'crew-oat', 'kopi' => 'crew-coffee'],
            'stock' => ['gandum' => ['s' => 8, 'm' => 12, 'l' => 7, 'xl' => 2], 'kopi' => ['s' => 0, 'm' => 9, 'l' => 5, 'xl' => 0]],
            'material' => '100% katun',
            'excerpt' => 'Leher bulat dan rusuk halus dengan ruang ekstra di bahu.',
            'body' => '<p>Teduh menggunakan rajut katun beralur lembut. Bahu yang sedikit turun memberi ruang bergerak, sementara manset lentur menjaga bentuk lengan. Kenakan bersama celana lurus atau lapisi dengan jaket tipis.</p>',
        ],
        'polo-lajur' => [
            'title' => 'Polo Lajur', 'category' => 'polo', 'price' => 329000, 'compare' => 379000, 'weight' => 310,
            'colors' => ['kopi' => 'polo-coffee', 'kapur' => 'polo-bone'],
            'stock' => ['kopi' => ['s' => 4, 'm' => 13, 'l' => 8, 'xl' => 3], 'kapur' => ['s' => 3, 'm' => 7, 'l' => 0, 'xl' => 1]],
            'material' => '85% katun, 15% viskosa',
            'excerpt' => 'Kerah terbuka dan rajut bertekstur untuk hari yang panjang.',
            'body' => '<p>Lajur jatuh ringan di badan dengan garis rajut yang tampak dari dekat. Kerahnya tetap rapi saat kancing teratas dibuka. Padukan dengan celana linen saat akhir pekan.</p>',
        ],
        'kardigan-antara' => [
            'title' => 'Kardigan Antara', 'category' => 'kardigan', 'price' => 459000, 'weight' => 420,
            'colors' => ['lumut' => 'cardigan-moss', 'kapur' => 'cardigan-bone'],
            'stock' => ['lumut' => ['s' => 1, 'm' => 8, 'l' => 6, 'xl' => 4], 'kapur' => ['s' => 0, 'm' => 0, 'l' => 0, 'xl' => 0]],
            'material' => '100% katun',
            'excerpt' => 'Lapisan berkancing yang ringan untuk dipakai sepanjang hari.',
            'body' => '<p>Antara berupa kardigan berleher V dengan rusuk di kelim dan pergelangan. Bentuknya cukup lega untuk dilapis di atas kaus tanpa menarik bagian bahu.</p>',
        ],
    ],
    'size_guide' => '<p>Ukur kaus yang terasa pas saat dibentangkan rata. Semua ukuran dalam cm.</p><table><thead><tr><th>Ukuran</th><th>Lebar dada</th><th>Panjang badan</th></tr></thead><tbody><tr><th>S</th><td>49</td><td>64</td></tr><tr><th>M</th><td>52</td><td>66</td></tr><tr><th>L</th><td>55</td><td>68</td></tr><tr><th>XL</th><td>58</td><td>70</td></tr></tbody></table>',
    'pages' => [
        'beranda' => ['Rajut untuk jeda dan perjalanan.', 'Rajut katun ringan yang terasa akrab sejak pertama dipakai. Dari pagi yang sejuk sampai perjalanan pulang.', '<p>Tiga bentuk dasar untuk berbagai ritme hari.</p>', 'hero'],
        'kisah' => ['Berawal dari sehelai benang.', 'Sela Rajut adalah konsep studio rajut ringan dari Bandung.', '<p>Kami mulai dari satu pertanyaan. Bagaimana caranya membuat lapisan yang terasa nyaman sejak berangkat pagi hingga sore yang lembap?</p><h2>Perhatikan rasa di kulit</h2><p>Kami memilih benang katun, menguji jarak antarjerat, dan mengubah bentuk sedikit demi sedikit sampai rajut terasa lentur di bahu.</p><h2>Bentuk yang akrab</h2><p>Leher bulat, polo dan kardigan menjadi dasar koleksi ini. Warna diambil dari benda sehari-hari, dari secangkir kopi pagi sampai lumut setelah hujan.</p>', 'worktable'],
        'jurnal' => ['Jurnal Sela', 'Catatan tentang bahan, kebiasaan, dan cara merawat rajut.', '<h2><a href="/merawat-rajut">Merawat rajut setelah dipakai</a></h2><p>Empat kebiasaan sederhana agar serat katun dan bentuk pakaian tetap terjaga.</p><h2><a href="/kisah">Berawal dari sehelai benang</a></h2><p>Tentang bahan dan bentuk yang kami pilih untuk koleksi pertama.</p>', 'worktable'],
        'merawat-rajut' => ['Merawat rajut setelah dipakai', 'Empat kebiasaan sederhana untuk menjaga bentuk rajutan.', '<ol><li>Angin-anginkan pakaian setelah dipakai.</li><li>Cuci dengan air dingin dan detergen lembut.</li><li>Tekan dengan handuk untuk menyerap air.</li><li>Keringkan mendatar, lalu simpan dalam keadaan terlipat.</li></ol>', 'worktable'],
        'toko' => ['Ruang Sela', 'Sebuah konsep ruang untuk melihat tekstur dan mencoba ukuran.', '<h2>Studio contoh di Bandung</h2><p>Ruang ini bagian dari demo Sela Rajut. Belanja dan pilihan pengiriman tersedia sebagai simulasi di situs ini.</p><p><a href="/products">Jelajahi koleksi rajut</a></p>', 'studio'],
        'panduan' => ['Panduan ukuran', 'Mulai dari pakaian yang paling nyaman di lemari Anda.', '<h2>Cara mengukur</h2><p>Bentangkan pakaian di atas permukaan rata. Ukur lebar dada dari ketiak ke ketiak dan panjang badan dari bahu ke kelim.</p><p>Buka panduan ukuran pada produk untuk mencocokkan angka. Bila berada di antara dua ukuran, pilih ukuran lebih besar untuk siluet lebih longgar.</p>', null],
        'bantuan' => ['Bantuan belanja', 'Informasi tentang pengiriman, pembayaran, dan akses pesanan di demo Sela.', '<h2>Pengiriman dan pembayaran</h2><p>Toko ini menggunakan tarif reguler contoh sebesar Rp20.000 untuk alamat di Indonesia dan opsi bayar di tempat simulasi. Transaksi demo tidak dipungut biaya atau dikirim.</p><h2>Ukuran dan penukaran</h2><p>Lihat <a href="/panduan">panduan ukuran</a> sebelum memilih. Ketentuan penukaran untuk toko aktif harus diisi oleh pengelola.</p><h2>Riwayat pesanan</h2><p>Masuk ke akun dan buka Pesanan untuk melihat status terbaru.</p>', null],
    ],
];
