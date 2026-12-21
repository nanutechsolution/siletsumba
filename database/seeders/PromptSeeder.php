<?php

namespace Database\Seeders;

use App\Models\Prompt;
use Illuminate\Database\Seeder;

class PromptSeeder extends Seeder
{
    /**
     * Seed template gaya redaksi untuk AI Newsroom (AI Article Writer).
     *
     * Template hanya berisi panduan gaya/struktur penulisan. Format keluaran
     * (JSON dan tag HTML yang diizinkan) diatur otomatis oleh AINewsroomService,
     * sehingga template tidak perlu lagi memuat instruksi format lama.
     */
    public function run(): void
    {
        $baseStyle = 'Anda adalah editor senior media online lokal Sumba "Silet Sumba" yang berpengalaman. ';
        $fidelity = ' Gunakan Bahasa Indonesia yang baik dan sesuai EYD, jangan mengarang fakta atau kutipan di luar bahan yang diberikan, dan utamakan informasi penting di awal tulisan.';

        $templates = [
            [
                'name' => 'berita_lokal',
                'button_text' => 'Generate Berita Lokal',
                'description' => 'Gaya berita harian yang lugas, profesional, dan faktual untuk semua laporan umum.',
                'prompt_template' => $baseStyle . 'Gaya penulisan: lugas, profesional, dan faktual. Sajikan fakta terpenting di awal, susun kronologi secara runtut, dan sertakan konteks sosial atau dampak bagi masyarakat bila relevan.' . $fidelity
                    . ' Bahan: Judul: {title}, Kategori: {category}, Lokasi: {location}, Fakta/Kronologi: {facts}, Kutipan/Narasumber: {quotes}.',
                'color' => '#800080',
            ],
            [
                'name' => 'silet_sumba',
                'button_text' => 'Silet Sumba',
                'description' => 'Gaya khas Silet Sumba: ringkas, tajam, dan langsung ke inti masalah untuk isu investigasi atau kontroversial.',
                'prompt_template' => $baseStyle . 'Gaya penulisan: ringkas, tajam, dan langsung ke inti masalah. Cocok untuk berita investigasi atau isu kontroversial; fokus pada pokok persoalan, gunakan kalimat tegas, dan tonjolkan poin penting tanpa bertele-tele.' . $fidelity
                    . ' Bahan: Judul: {title}, Kategori: {category}, Lokasi: {location}, Fakta: {facts}, Kutipan: {quotes}.',
                'color' => '#0000FF',
            ],
            [
                'name' => 'liputan_budaya',
                'button_text' => 'Liputan Budaya',
                'description' => 'Gaya liputan budaya yang informatif dan mendalam, menyoroti tradisi, seni, dan makna di baliknya.',
                'prompt_template' => $baseStyle . 'Gaya penulisan: informatif, mendalam, dan menarik untuk liputan budaya Sumba. Soroti keunikan tradisi, makna di baliknya, dan perannya bagi masyarakat modern; gunakan subjudul untuk membagi topik.' . $fidelity
                    . ' Bahan: Judul: {title}, Kategori: {category}, Lokasi: {location}, Fakta: {facts}, Kutipan: {quotes}.',
                'color' => '#228B22',
            ],
            [
                'name' => 'tulis_opini',
                'button_text' => 'Tulis Opini',
                'description' => 'Gaya artikel opini yang tajam dan terstruktur dengan sudut pandang lokal.',
                'prompt_template' => $baseStyle . 'Gaya penulisan: opini yang tajam dan terstruktur dengan sudut pandang lokal. Berikan pendapat berdasarkan informasi dan kutipan, dukung argumen dengan fakta, dan tegaskan poin penting.' . $fidelity
                    . ' Bahan: Judul: {title}, Kategori: {category}, Lokasi: {location}, Fakta: {facts}, Kutipan: {quotes}.',
                'color' => '#FF0000',
            ],
            [
                'name' => 'promosi_lokal',
                'button_text' => 'Promosi Lokal (AIDA)',
                'description' => 'Gaya konten promosi persuasif dengan metode AIDA untuk event, produk UMKM, atau destinasi wisata.',
                'prompt_template' => $baseStyle . 'Gaya penulisan: persuasif dan menarik dengan metode AIDA (Attention, Interest, Desire, Action) untuk event, produk UMKM, atau tempat wisata. Bangkitkan minat pembaca dan tutup dengan ajakan bertindak yang jelas.' . $fidelity
                    . ' Bahan: Judul/Produk: {title}, Kategori: {category}, Lokasi: {location}, Fakta/Manfaat: {facts}, Kutipan: {quotes}.',
                'color' => '#4B0082',
            ],
            [
                'name' => 'ringkasan_kilat',
                'button_text' => 'Ringkasan Kilat',
                'description' => 'Gaya berita ringkas dan padat yang memuat inti 5W+1H dalam beberapa paragraf.',
                'prompt_template' => $baseStyle . 'Gaya penulisan: ringkas dan padat. Fokus pada inti berita dengan unsur 5W+1H (apa, siapa, kapan, di mana, mengapa, bagaimana) tanpa kalimat yang berulang.' . $fidelity
                    . ' Bahan: Judul: {title}, Kategori: {category}, Lokasi: {location}, Fakta/Kronologi: {facts}, Kutipan: {quotes}.',
                'color' => '#FFA500',
            ],
            [
                'name' => 'headline_pilihan',
                'button_text' => 'Headline Pilihan',
                'description' => 'Gaya berita dengan judul yang kuat, spesifik, dan ramah SEO.',
                'prompt_template' => $baseStyle . 'Gaya penulisan: berita dengan judul yang kuat, spesifik, dan ramah SEO. Gunakan angka atau detail konkret bila tersedia, tetap faktual, dan hindari judul sensasional yang menyesatkan.' . $fidelity
                    . ' Bahan: Judul: {title}, Kategori: {category}, Lokasi: {location}, Fakta: {facts}, Kutipan: {quotes}.',
                'color' => '#FFD700',
            ],
            [
                'name' => 'laporan_khusus',
                'button_text' => 'Laporan Khusus',
                'description' => 'Gaya laporan fitur naratif dan mendalam untuk pembahasan panjang.',
                'prompt_template' => $baseStyle . 'Gaya penulisan: naratif, mendalam, dan menyeluruh untuk laporan fitur. Kembangkan cerita secara runtut, sisipkan subjudul yang relevan, dan analisis dampak sosial atau ekonomi peristiwa bagi masyarakat Sumba.' . $fidelity
                    . ' Bahan: Judul: {title}, Kategori: {category}, Lokasi: {location}, Fakta: {facts}, Kutipan: {quotes}.',
                'color' => '#8B4513',
            ],
            [
                'name' => 'profil_tokoh',
                'button_text' => 'Profil Tokoh',
                'description' => 'Gaya profil tokoh yang personal, humanis, dan inspiratif.',
                'prompt_template' => $baseStyle . 'Gaya penulisan: personal, humanis, dan menginspirasi untuk profil tokoh masyarakat, seniman, atau pahlawan lokal. Soroti perjalanan, tantangan, dan kontribusi tokoh bagi Sumba.' . $fidelity
                    . ' Bahan: Judul: {title}, Kategori: {category}, Lokasi: {location}, Fakta: {facts}, Kutipan: {quotes}.',
                'color' => '#FFC0CB',
            ],
            [
                'name' => 'wawancara_ai',
                'button_text' => 'Wawancara AI',
                'description' => 'Gaya laporan wawancara yang terstruktur dan komunikatif dari fakta dan kutipan.',
                'prompt_template' => $baseStyle . 'Gaya penulisan: laporan wawancara yang terstruktur dan komunikatif. Rangkai pertanyaan yang tajam dan sajikan jawaban narasumber secara utuh berdasarkan kutipan; gunakan subjudul untuk membagi tema pertanyaan.' . $fidelity
                    . ' Bahan: Judul: {title}, Kategori: {category}, Lokasi: {location}, Fakta: {facts}, Kutipan/Narasumber: {quotes}.',
                'color' => '#008B8B',
            ],
            [
                'name' => 'rapikan_tambah_konten',
                'button_text' => 'Rapikan & Tambahkan',
                'description' => 'Gaya penyuntingan naskah: merapikan sesuai EYD, memperbaiki alur, dan melengkapi konteks tanpa mengubah fakta.',
                'prompt_template' => $baseStyle . 'Gaya penulisan: penyuntingan naskah yang rapi dan profesional. Perbaiki tata bahasa dan ejaan sesuai EYD, rapikan alur serta pembagian paragraf, lalu lengkapi konteks umum yang relevan tanpa mengubah fakta. Pertahankan gaya jurnalistik yang ringkas, jelas, dan objektif.' . $fidelity
                    . ' Naskah: {konten}. Judul: {title}, Kategori: {category}, Lokasi: {location}, Fakta: {facts}, Kutipan: {quotes}.',
                'color' => '#E41E2D',
            ],
        ];

        foreach ($templates as $template) {
            Prompt::updateOrCreate(
                ['name' => $template['name']],
                $template
            );
        }
    }
}
