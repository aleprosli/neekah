<?php

namespace Database\Seeders;

use App\Models\Lindung\Category;
use Illuminate\Database\Seeder;

/**
 * The five Neekah Lindung categories. Safe to run again: rows are matched by
 * slug and only filled in, so an edit made later is overwritten only by a
 * deliberate re-run of this seeder.
 *
 * The words here are general education, not product claims. Benefits,
 * exclusions and contributions only ever come from approved products.
 */
class LindungCategorySeeder extends Seeder
{
    /**
     * @return list<array{slug: string, icon: string, name: array<string, string>, summary: array<string, string>, description: array<string, string>}>
     */
    public static function categories(): array
    {
        return [
            [
                'slug' => 'hibah',
                'icon' => 'heart',
                'name' => ['ms' => 'Hibah Takaful', 'en' => 'Hibah Takaful'],
                'summary' => [
                    'ms' => 'Hadiah wang tunai kepada penerima pilihan anda, dirancang sejak awal.',
                    'en' => 'A cash gift to the people you choose, planned ahead.',
                ],
                'description' => [
                    'ms' => 'Hibah ialah pemberian secara sukarela semasa hidup. Dalam takaful, manfaat hibah boleh diatur supaya dibayar terus kepada penerima yang anda namakan, seperti pasangan atau anak-anak. Perunding kami boleh menerangkan cara ia berfungsi, bezanya dengan faraid dan perkara yang perlu dipertimbangkan sebelum membuat keputusan.',
                    'en' => 'Hibah is a voluntary gift made during one\'s lifetime. In takaful, a hibah benefit can be arranged to be paid directly to the people you name, such as your spouse or children. Our consultants can explain how it works, how it differs from faraid and what to consider before deciding.',
                ],
            ],
            [
                'slug' => 'kad-perubatan',
                'icon' => 'medical',
                'name' => ['ms' => 'Kad Perubatan', 'en' => 'Medical Card'],
                'summary' => [
                    'ms' => 'Perlindungan kos rawatan hospital dan pembedahan.',
                    'en' => 'Cover for hospital treatment and surgery costs.',
                ],
                'description' => [
                    'ms' => 'Kad perubatan takaful membantu menampung kos rawatan di hospital mengikut terma pelan. Had tahunan, pengecualian dan tempoh menunggu berbeza antara pelan, jadi perbincangan dengan perunding yang dilantik membantu anda memahami apa yang dilindungi dan apa yang tidak.',
                    'en' => 'A takaful medical card helps cover hospital treatment costs according to the plan\'s terms. Annual limits, exclusions and waiting periods differ between plans, so a talk with an appointed consultant helps you understand what is and is not covered.',
                ],
            ],
            [
                'slug' => 'penyakit-kritikal',
                'icon' => 'pulse',
                'name' => ['ms' => 'Penyakit Kritikal', 'en' => 'Critical Illness'],
                'summary' => [
                    'ms' => 'Bayaran sekali gus apabila didiagnosis dengan penyakit kritikal yang dilindungi.',
                    'en' => 'A lump sum if you are diagnosed with a covered critical illness.',
                ],
                'description' => [
                    'ms' => 'Perlindungan penyakit kritikal biasanya memberikan bayaran sekali gus apabila diagnosis memenuhi definisi dalam pelan. Wang itu boleh membantu semasa tempoh rawatan dan pemulihan. Senarai penyakit dan definisinya berbeza antara pelan.',
                    'en' => 'Critical illness cover usually pays a lump sum when a diagnosis meets the plan\'s definitions. The money can help during treatment and recovery. The list of illnesses and their definitions differ between plans.',
                ],
            ],
            [
                'slug' => 'kemalangan-diri',
                'icon' => 'umbrella',
                'name' => ['ms' => 'Kemalangan Diri', 'en' => 'Personal Accident'],
                'summary' => [
                    'ms' => 'Perlindungan apabila berlaku kecederaan atau kematian akibat kemalangan.',
                    'en' => 'Cover for injury or death caused by an accident.',
                ],
                'description' => [
                    'ms' => 'Takaful kemalangan diri memberi perlindungan apabila kecederaan, hilang upaya atau kematian berpunca daripada kemalangan. Ia sering dipertimbangkan oleh mereka yang banyak berulang-alik atau bekerja di luar.',
                    'en' => 'Personal accident takaful covers injury, disability or death caused by an accident. It is often considered by people who travel a lot or work outdoors.',
                ],
            ],
            [
                'slug' => 'perlindungan-keluarga',
                'icon' => 'users',
                'name' => ['ms' => 'Perlindungan Keluarga', 'en' => 'Family Protection'],
                'summary' => [
                    'ms' => 'Merancang supaya keluarga terus terjaga jika berlaku sesuatu.',
                    'en' => 'Planning so your family stays looked after if something happens.',
                ],
                'description' => [
                    'ms' => 'Perlindungan keluarga ialah perancangan menyeluruh untuk pasangan dan anak-anak, seperti menggantikan pendapatan, melangsaikan hutang atau menyediakan dana pendidikan. Perunding boleh membantu anda melihat keperluan keluarga sebelum memilih apa-apa pelan.',
                    'en' => 'Family protection is planning for your spouse and children as a whole, such as replacing income, settling debts or setting aside an education fund. A consultant can help you look at your family\'s needs before choosing any plan.',
                ],
            ],
        ];
    }

    public function run(): void
    {
        foreach (self::categories() as $order => $category) {
            Category::firstOrCreate(['slug' => $category['slug']], [
                ...$category,
                'sort_order' => $order,
                'is_active' => true,
            ]);
        }
    }
}
