<?php

/*
 * Employee Profiling Form V1.0 (RayCorp): 30 questions in 8 steps, no right or wrong answers, filled before the test.
 * Types: select (dropdown), radio (pick one), checks (pick several, optional max), short, long, matrix (one column per row).
 * An option named "Lainnya" opens a text field, stored as "<id>_lainnya".
 */

$departments = ['Marketing & Sales', 'Customer Service', 'Research & Development', 'Produksi', 'Packaging', 'Quality Control',
    'Quality Assurance', 'Regulatory', 'Gudang & Logistik', 'Purchasing', 'Finance & Accounting', 'Administrasi',
    'HR & General Affairs', 'IT & Digital', 'Management', 'Lainnya'];

return [
    'version' => 'V1.0',
    'sections' => [
        [
            'title' => 'Posisi Anda saat ini',
            'intro' => 'Mengenal posisi Anda saat ini.',
            'questions' => [
                ['id' => 'q01', 'type' => 'select', 'text' => 'Di bagian mana Anda bekerja saat ini?', 'options' => $departments],
                ['id' => 'q02', 'type' => 'short', 'text' => 'Apa jabatan atau posisi Anda saat ini?'],
                ['id' => 'q03', 'type' => 'radio', 'text' => 'Sudah berapa lama Anda bekerja di perusahaan?',
                    'options' => ['Kurang dari 6 bulan', '6 bulan - 1 tahun', '1-2 tahun', '2-3 tahun', '3-5 tahun', 'Lebih dari 5 tahun']],
            ],
        ],
        [
            'title' => 'Pekerjaan sehari-hari',
            'intro' => 'Memahami pekerjaan dan tanggung jawab Anda.',
            'questions' => [
                ['id' => 'q04', 'type' => 'long', 'text' => 'Apa saja pekerjaan yang Anda lakukan sehari-hari?', 'hint' => 'Boleh ditulis per poin.'],
                ['id' => 'q05', 'type' => 'short', 'text' => 'Selain pekerjaan utama, pekerjaan lain apa yang pernah atau sering Anda bantu?'],
                ['id' => 'q06', 'type' => 'short', 'text' => 'Dari seluruh pekerjaan Anda saat ini, pekerjaan apa yang paling Anda kuasai?'],
            ],
        ],
        [
            'title' => 'Kemampuan Anda',
            'intro' => 'Mengenali kemampuan dan potensi yang Anda miliki.',
            'questions' => [
                ['id' => 'q07', 'type' => 'checks', 'text' => 'Kemampuan apa saja yang Anda miliki?', 'hint' => 'Boleh memilih lebih dari satu.',
                    'options' => ['Mengoperasikan mesin', 'Produksi atau pengolahan produk', 'Pengemasan produk', 'Memeriksa kualitas barang',
                        'Mengelola stok barang', 'Memperbaiki mesin atau peralatan', 'Administrasi', 'Mengolah data dan angka',
                        'Mengatur jadwal pekerjaan', 'Berjualan', 'Melayani pelanggan', 'Berkomunikasi dengan orang lain', 'Bernegosiasi',
                        'Desain grafis', 'Fotografi dan videografi', 'Membuat konten', 'Mengelola media sosial',
                        'Mengajar atau melatih orang lain', 'Memimpin dan mengatur tim', 'Lainnya']],
                ['id' => 'q08', 'type' => 'short', 'text' => 'Dari seluruh kemampuan tersebut, sebutkan maksimal tiga kemampuan yang paling Anda kuasai.'],
                ['id' => 'q09', 'type' => 'long', 'text' => 'Apakah Anda memiliki pengalaman pekerjaan lain sebelum bekerja di perusahaan ini? Jika ada, sebutkan.'],
                ['id' => 'q10', 'type' => 'long', 'text' => 'Apakah Anda memiliki kemampuan, bakat, atau keterampilan yang belum pernah atau jarang digunakan dalam pekerjaan saat ini? Jika ada, jelaskan.'],
            ],
        ],
        [
            'title' => 'Kemampuan digital',
            'intro' => 'Mengetahui kemampuan Anda menggunakan teknologi. Ini pengakuan pribadi, bukan tes.',
            'questions' => [
                ['id' => 'q11', 'type' => 'matrix', 'text' => 'Bagaimana kemampuan Anda menggunakan aplikasi berikut?', 'hint' => 'Pilih satu tingkat untuk setiap aplikasi.',
                    'rows' => ['Microsoft Word', 'Microsoft Excel', 'Microsoft PowerPoint', 'Google Docs', 'Google Sheets', 'Email', 'Canva',
                        'Aplikasi edit foto', 'Aplikasi edit video', 'ChatGPT atau AI lainnya', 'ERP atau aplikasi perusahaan'],
                    'cols' => ['0' => 'Belum pernah', '1' => 'Bisa sedikit, perlu bantuan', '2' => 'Fungsi dasar', '3' => 'Mandiri', '4' => 'Sangat menguasai, bisa mengajari']],
                ['id' => 'q12', 'type' => 'short', 'text' => 'Apakah ada aplikasi, software, atau teknologi lain yang Anda kuasai? Jika ada, sebutkan.', 'optional' => true],
            ],
        ],
        [
            'title' => 'Harapan karier',
            'intro' => 'Memahami bagaimana Anda melihat diri sendiri dan masa depan Anda.',
            'questions' => [
                ['id' => 'q13', 'type' => 'radio', 'text' => 'Seberapa cocok Anda merasa dengan pekerjaan Anda saat ini?',
                    'options' => ['Sangat tidak cocok', 'Kurang cocok', 'Cukup cocok', 'Cocok', 'Sangat cocok']],
                ['id' => 'q14', 'type' => 'long', 'text' => 'Mengapa Anda merasa cocok atau kurang cocok dengan pekerjaan Anda saat ini?'],
                ['id' => 'q15', 'type' => 'checks', 'max' => 3, 'text' => 'Jenis pekerjaan seperti apa yang paling Anda sukai?', 'hint' => 'Pilih paling banyak tiga.',
                    'options' => ['Bekerja dengan mesin dan peralatan', 'Membuat atau menghasilkan produk', 'Memeriksa dan memastikan kualitas',
                        'Mengatur barang dan stok', 'Bekerja dengan data dan angka', 'Administrasi dan dokumentasi', 'Bertemu dan melayani pelanggan',
                        'Berjualan dan menawarkan produk', 'Membuat desain dan konten', 'Mencari ide dan mengembangkan produk',
                        'Menggunakan komputer dan teknologi', 'Mengatur dan mengoordinasikan pekerjaan', 'Mengajar dan membantu orang lain belajar',
                        'Memimpin sebuah tim', 'Lainnya']],
                ['id' => 'q16', 'type' => 'select', 'text' => 'Jika diberikan kesempatan memilih, di bagian mana Anda merasa paling cocok bekerja di perusahaan ini?',
                    'hint' => 'Boleh bagian Anda sekarang.', 'options' => $departments],
                ['id' => 'q17', 'type' => 'long', 'text' => 'Mengapa Anda merasa cocok berada di bagian atau posisi tersebut? Jelaskan kemampuan, pengalaman, atau alasan yang membuat Anda merasa cocok.'],
                ['id' => 'q18', 'type' => 'long', 'text' => 'Tanggung jawab baru apa yang ingin Anda coba apabila diberikan kesempatan?'],
                ['id' => 'q19', 'type' => 'long', 'text' => 'Dalam 2-3 tahun ke depan, Anda ingin berkembang menjadi apa di perusahaan ini?'],
                ['id' => 'q20', 'type' => 'checks', 'max' => 3, 'text' => 'Apa yang paling Anda harapkan dari perusahaan?', 'hint' => 'Pilih paling banyak tiga.',
                    'options' => ['Penghasilan yang lebih baik', 'Kesempatan naik jabatan', 'Kesempatan belajar dan pelatihan',
                        'Pekerjaan yang lebih sesuai dengan kemampuan', 'Kesempatan mencoba pekerjaan baru', 'Lingkungan kerja yang lebih nyaman',
                        'Hubungan kerja yang lebih baik', 'Penghargaan atas hasil pekerjaan', 'Kejelasan tanggung jawab dan pekerjaan',
                        'Kesempatan menyampaikan ide', 'Kestabilan pekerjaan', 'Kesempatan mengembangkan karier', 'Lainnya']],
            ],
        ],
        [
            'title' => 'Kesiapan berpindah',
            'intro' => 'Mengetahui kesiapan Anda menghadapi kesempatan dan perubahan. Kesediaan berpindah bukan ukuran loyalitas.',
            'questions' => [
                ['id' => 'q21', 'type' => 'matrix', 'text' => 'Bagaimana kesediaan Anda terhadap kesempatan berikut?', 'hint' => 'Pilih satu jawaban di setiap baris.',
                    'rows' => ['Membantu pekerjaan bagian lain ketika dibutuhkan', 'Mempelajari pekerjaan di bagian lain',
                        'Dipindahkan ke bagian yang lebih sesuai dengan kemampuan Anda', 'Dipindahkan ke unit perusahaan lain di wilayah yang sama',
                        'Ditempatkan di lokasi kerja di luar kota', 'Menerima tanggung jawab yang lebih besar'],
                    'cols' => ['ya' => 'Bersedia', 'pertimbangan' => 'Dengan pertimbangan', 'belum' => 'Belum bersedia']],
                ['id' => 'q22', 'type' => 'short', 'text' => 'Jika diminta membantu bagian lain, bagian atau pekerjaan apa yang menurut Anda dapat Anda bantu?'],
                ['id' => 'q23', 'type' => 'long', 'optional' => true, 'text' => 'Apakah ada kondisi atau pertimbangan yang perlu diketahui perusahaan apabila Anda ditawarkan perpindahan bagian atau lokasi kerja?',
                    'hint' => 'Tidak wajib. Anda tidak perlu menyampaikan hal pribadi yang tidak ingin disampaikan.'],
            ],
        ],
        [
            'title' => 'Pengalaman dan hambatan kerja',
            'intro' => 'Memahami pengalaman dan hambatan Anda dalam bekerja.',
            'questions' => [
                ['id' => 'q24', 'type' => 'short', 'text' => 'Apa bagian tersulit dari pekerjaan Anda saat ini?'],
                ['id' => 'q25', 'type' => 'checks', 'text' => 'Hal apa yang sering menghambat Anda dalam menyelesaikan pekerjaan?', 'hint' => 'Boleh memilih lebih dari satu.',
                    'options' => ['Instruksi pekerjaan kurang jelas', 'Kurangnya pelatihan', 'Kurangnya peralatan atau fasilitas', 'Kurangnya informasi',
                        'Koordinasi dengan bagian lain', 'Pembagian pekerjaan kurang jelas', 'Waktu pengerjaan terlalu terbatas',
                        'Menunggu keputusan atau persetujuan', 'Pekerjaan yang tidak sesuai kemampuan', 'Kesulitan menggunakan teknologi',
                        'Tidak ada hambatan yang berarti', 'Lainnya']],
                ['id' => 'q26', 'type' => 'long', 'text' => 'Menurut Anda, apa yang perlu diperbaiki agar pekerjaan Anda dapat berjalan lebih baik?'],
                ['id' => 'q27', 'type' => 'long', 'optional' => true, 'text' => 'Apakah ada ide atau saran yang ingin Anda sampaikan untuk kemajuan perusahaan?'],
            ],
        ],
        [
            'title' => 'Pengembangan diri',
            'intro' => 'Memahami keinginan Anda untuk belajar dan berkembang.',
            'questions' => [
                ['id' => 'q28', 'type' => 'checks', 'text' => 'Kemampuan apa yang paling ingin Anda pelajari atau tingkatkan?', 'hint' => 'Boleh memilih lebih dari satu.',
                    'options' => ['Komputer dan aplikasi perkantoran', 'Artificial Intelligence (AI)', 'Komunikasi', 'Kepemimpinan', 'Marketing dan penjualan',
                        'Administrasi', 'Manajemen waktu', 'Produksi dan manufaktur', 'Quality Control', 'Pengelolaan gudang', 'Pengoperasian mesin',
                        'Desain dan kreativitas', 'Pengelolaan keuangan', 'Kemampuan menyelesaikan masalah', 'Bahasa asing', 'Lainnya']],
                ['id' => 'q29', 'type' => 'long', 'text' => 'Pelatihan atau bantuan seperti apa yang Anda butuhkan agar dapat berkembang lebih baik?'],
                ['id' => 'q30', 'type' => 'long', 'optional' => true, 'text' => 'Apakah ada hal lain mengenai diri Anda, kemampuan Anda, atau harapan Anda yang ingin diketahui oleh perusahaan?'],
            ],
        ],
    ],
];
